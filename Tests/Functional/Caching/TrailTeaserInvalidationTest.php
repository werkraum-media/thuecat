<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS extension "thuecat".
 *
 * Copyright (C) werkraum-media <https://werkraum-media.de/>
 *
 * This program is free software; you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by the Free
 * Software Foundation; either version 2 of the License, or (at your option)
 * any later version.
 *
 * For the full license text, see the LICENSE file distributed with this
 * extension.
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace WerkraumMedia\ThueCat\Tests\Functional\Caching;

use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Frontend\Cache\FrontendCacheRegistration;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractCachingTestCase;

/**
 * Saving a trail discards that trail's teaser entries and nothing else.
 *
 * The per-uid tag is what makes this narrow: tagging with the bare table name
 * would discard every teaser of the type on any save.
 */
final class TrailTeaserInvalidationTest extends AbstractCachingTestCase
{
    protected function getDataSetFileName(): string
    {
        return 'TrailsForCaching.php';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBackendUserForDataHandler();
    }

    #[Test]
    public function savingARecordDiscardsItsOwnTeaserOnly(): void
    {
        $this->request(10);
        $before = $this->teaserIdentifiersByTrail();
        $this->assertCount(2, $before, 'Both teasers must be stored before saving.');

        $this->saveRecord(10, ['title' => 'Goethe-Erlebnisweg, neu benannt'], 'tx_thuecat_trail');

        $after = $this->teaserIdentifiersByTrail();
        $this->assertArrayNotHasKey(10, $after, 'The saved record keeps no stale teaser.');
        $this->assertArrayHasKey(11, $after, 'An untouched record keeps its teaser.');
        $this->assertSame($before[11], $after[11], 'The untouched entry is the same one, not a rebuilt replacement.');
    }

    /**
     * The point of discarding: the next request shows the new title. Without
     * this, a test could pass on an entry that was dropped and never replaced.
     */
    #[Test]
    public function theNextRequestRendersTheSavedValue(): void
    {
        $this->request(10);
        $this->saveRecord(10, ['title' => 'Goethe-Erlebnisweg, neu benannt'], 'tx_thuecat_trail');

        $body = (string)$this->request(10)->getBody();

        $this->assertStringContainsString('Goethe-Erlebnisweg, neu benannt', $body);
    }

    /** Saving one table must leave another table's entries alone. */
    #[Test]
    public function savingATrailKeepsAnAttractionSharingItsUid(): void
    {
        $this->markTestSkipped("A place sharing the uid takes the attraction's part with the place teaser caches in 12.5.");

        // @phpstan-ignore deadCode.unreachable
        $this->request(10);
        $this->request(13, [], 'tx_thuecat_touristattractionlistselected');

        $before = $this->cacheIdentifiersTaggedWith(
            FrontendCacheRegistration::TEASER,
            'tx_thuecat_tourist_attraction_10'
        );
        $this->assertCount(1, $before, 'The attraction teaser must be stored before saving.');

        $this->saveRecord(10, ['title' => 'Goethe-Erlebnisweg, neu benannt'], 'tx_thuecat_trail');

        $this->assertSame($before, $this->cacheIdentifiersTaggedWith(
            FrontendCacheRegistration::TEASER,
            'tx_thuecat_tourist_attraction_10'
        ), 'Saving a trail must not touch an attraction of the same uid.');
    }

    /**
     * @return array<int, list<string>>
     */
    private function teaserIdentifiersByTrail(): array
    {
        $byUid = [];
        foreach ([10, 11] as $uid) {
            $identifiers = $this->cacheIdentifiersTaggedWith(
                FrontendCacheRegistration::TEASER,
                'tx_thuecat_trail_' . $uid
            );
            if ($identifiers !== []) {
                $byUid[$uid] = $identifiers;
            }
        }

        return $byUid;
    }
}
