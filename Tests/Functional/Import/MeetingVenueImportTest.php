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

namespace WerkraumMedia\ThueCat\Tests\Functional\Import;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractImportTestCase;

final class MeetingVenueImportTest extends AbstractImportTestCase
{
    private const string HOTEL = 'https://thuecat.org/resources/669150457039-gamn';

    private const string CONVENTION_CENTER = 'https://thuecat.org/resources/766768028887-ohje';

    private const string TABLE = 'tx_thuecat_place';

    /**
     * @return iterable<string, array{int, string, string, string}>
     */
    public static function venuesWithTheirMeetingCategory(): iterable
    {
        yield 'conference hotel' => [1, '669150457039-gamn.json', self::HOTEL, 'type:thuecat:MeetingCongressHotel'];
        yield 'convention center' => [2, '766768028887-ohje.json', self::CONVENTION_CENTER, 'type:thuecat:MeetingCongress'];
    }

    #[Test]
    #[DataProvider('venuesWithTheirMeetingCategory')]
    public function venueKeepsItsMeetingCategory(int $configuration, string $fixture, string $remoteId, string $categoryRemoteId): void
    {
        $this->importPHPDataSet(__DIR__ . '/../Fixtures/Import/ImportsMeetingVenues.php');
        $this->expectFetch($fixture);

        $this->importJob($configuration);

        $categoryUid = $this->fetchUidByRemoteId('sys_category', $categoryRemoteId);
        $this->assertGreaterThan(0, $categoryUid);

        $this->assertContains($categoryUid, $this->fetchMmRelatedCategoryUids(self::TABLE, $this->fetchUidByRemoteId(self::TABLE, $remoteId), 'categories'));
    }
}
