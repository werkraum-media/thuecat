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
 * Saving a record discards what displayed it, through DataHandler's own tags
 * and the `pages` cache group. No invalidation code of ours is involved.
 */
final class TeaserInvalidationTest extends AbstractCachingTestCase
{
    protected function getDataSetFileName(): string
    {
        $this->markTestSkipped('Place lists, teasers and their caches arrive with 12.5.');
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
        $before = $this->teaserIdentifiersByAttraction();
        $this->assertCount(2, $before, 'Both teasers must be stored before saving.');

        $this->saveRecord(10, ['title' => 'Stadtmuseum Erfurt, neu benannt']);

        $after = $this->teaserIdentifiersByAttraction();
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
        $this->saveRecord(10, ['title' => 'Stadtmuseum Erfurt, neu benannt']);

        $body = (string)$this->request(10)->getBody();

        $this->assertStringContainsString('Stadtmuseum Erfurt, neu benannt', $body);
        $this->assertStringNotContainsString('>Stadtmuseum Erfurt<', $body, 'The superseded title must not survive in a cached teaser.');
    }

    /**
     * Teasers of one record differing only by detail page are separate entries,
     * and a save must take all of them — otherwise one list updates and another
     * keeps the old markup.
     */
    #[Test]
    public function savingARecordDiscardsEveryTeaserOfThatRecord(): void
    {
        $this->request(10);
        $this->request(13);
        $this->assertCount(4, $this->teaserIdentifiers(), 'Two lists, two detail pages.');

        $this->saveRecord(10, ['title' => 'Stadtmuseum Erfurt, neu benannt']);

        $remaining = $this->teaserIdentifiersByAttraction();
        $this->assertArrayNotHasKey(10, $remaining, 'No teaser of the saved record survives.');
        $this->assertCount(2, $remaining[11], 'Both teasers of the untouched record survive.');
    }

    /**
     * Stored teaser identifiers per attraction. Grouping is what makes "the
     * right one was discarded" assertable; a count alone would not.
     *
     * @return array<int, list<string>>
     */
    private function teaserIdentifiersByAttraction(): array
    {
        $grouped = [];
        foreach ([10, 11, 12] as $uid) {
            $identifiers = $this->teaserIdentifiersFor($uid);
            if ($identifiers !== []) {
                $grouped[$uid] = $identifiers;
            }
        }

        return $grouped;
    }

    /**
     * @return list<string>
     */
    private function teaserIdentifiersFor(int $attractionUid): array
    {
        return $this->identifiersForRecords(FrontendCacheRegistration::TEASER, [$attractionUid]);
    }

    /**
     * @return list<string>
     */
    private function teaserIdentifiers(): array
    {
        $grouped = $this->teaserIdentifiersByAttraction();

        return $grouped === [] ? [] : array_merge(...array_values($grouped));
    }
}
