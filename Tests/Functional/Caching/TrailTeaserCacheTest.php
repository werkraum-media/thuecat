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
 * Trails take part in the teaser cache on the same terms as any other record
 * type, and their entries stay distinct from another table's.
 *
 * Assertions are on the cache, not the body: a body looks correct whenever the
 * cache is cold, so it cannot tell a reused entry from a fresh one.
 */
final class TrailTeaserCacheTest extends AbstractCachingTestCase
{
    protected function getDataSetFileName(): string
    {
        return 'TrailsForCaching.php';
    }

    #[Test]
    public function aRenderedTeaserIsStored(): void
    {
        $cold = $this->trailTeaserIdentifiers();

        $this->request(10);

        $this->assertSame([], $cold, 'Cache starts cold.');
        $this->assertCount(2, $this->trailTeaserIdentifiers(), 'Both trails of the list must leave a teaser entry.');
        $this->assertCachedEntriesHaveContent(FrontendCacheRegistration::TEASER, 'tx_thuecat_trail_10');
    }

    #[Test]
    public function aStoredTeaserHoldsItsRecordsMarkup(): void
    {
        $this->request(10);

        $identifiers = $this->cacheIdentifiersTaggedWith(FrontendCacheRegistration::TEASER, 'tx_thuecat_trail_10');
        $this->assertCount(1, $identifiers, 'Trail 10 must leave exactly one entry.');

        $this->assertStringContainsString('Goethe-Erlebnisweg', $this->cachedContent(FrontendCacheRegistration::TEASER, $identifiers[0]));
    }

    #[Test]
    public function aSecondRequestReusesTheStoredTeasers(): void
    {
        $this->request(10);
        $stored = $this->storedContent(FrontendCacheRegistration::TEASER, $this->trailTeaserIdentifiers());

        $this->request(10);

        $this->assertSame($stored, $this->storedContent(FrontendCacheRegistration::TEASER, $this->trailTeaserIdentifiers()), 'A second request must serve the stored entries rather than replace them.');
    }

    /**
     * Uids are unique only within a table, so the table has to be part of the
     * teaser identity. Both lists link the same detail page, which removes the
     * other component that would otherwise tell the two entries apart.
     */
    #[Test]
    public function aTrailAndAnAttractionSharingAUidGetSeparateEntries(): void
    {
        $this->markTestSkipped("A place sharing the uid takes the attraction's part with the place teaser caches in 12.5.");

        // @phpstan-ignore deadCode.unreachable
        $this->request(10);
        $this->request(13, [], 'tx_thuecat_touristattractionlistselected');

        $trail = $this->cacheIdentifiersTaggedWith(FrontendCacheRegistration::TEASER, 'tx_thuecat_trail_10');
        $attraction = $this->cacheIdentifiersTaggedWith(
            FrontendCacheRegistration::TEASER,
            'tx_thuecat_tourist_attraction_10'
        );

        $this->assertCount(1, $trail);
        $this->assertCount(1, $attraction);
        $this->assertNotSame($trail[0], $attraction[0], 'One uid, two tables, two entries.');

        $this->assertStringContainsString('Goethe-Erlebnisweg', $this->cachedContent(FrontendCacheRegistration::TEASER, $trail[0]));
        $this->assertStringContainsString('Stadtmuseum Erfurt', $this->cachedContent(FrontendCacheRegistration::TEASER, $attraction[0]));
    }

    /**
     * @return list<string>
     */
    private function trailTeaserIdentifiers(): array
    {
        return $this->identifiersForRecords(
            FrontendCacheRegistration::TEASER,
            [10, 11],
            'tx_thuecat_trail'
        );
    }
}
