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

use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractImportTestCase;

final class PlaceReconciliationImportTest extends AbstractImportTestCase
{
    private const string TABLE = 'tx_thuecat_place';

    private const string PLAYGROUND = 'https://thuecat.org/resources/place-playground';

    private const string TOURIST_TYPES = 'https://thuecat.org/resources/place-with-tourist-types';

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/ImportsPlaceReconciliation.csv');
    }

    #[Test]
    public function droppedColumnsAreReset(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredPlaceDroppedUpstream.csv');
        $this->expectFetch('place-playground.json');

        $this->importJob(1);

        $this->assertSame(
            ['url' => '', 'smoking_allowed' => '', 'seats_inside' => 0, 'distance_airport' => 0],
            $this->fetchColumnsByRemoteId(self::TABLE, self::PLAYGROUND, ['url', 'smoking_allowed', 'seats_inside', 'distance_airport'])
        );
    }

    #[Test]
    public function droppedChildrenAreDeleted(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredPlaceDroppedUpstream.csv');
        $this->expectFetch('place-playground.json');

        $this->importJob(1);

        $remaining = [];
        foreach (['tx_thuecat_address', 'tx_thuecat_parking', 'tx_thuecat_parking_space', 'tx_thuecat_place_fact'] as $table) {
            $remaining[$table] = $this->countRowsMatching($table, ['deleted' => 0]);
        }

        $this->assertSame(
            ['tx_thuecat_address' => 0, 'tx_thuecat_parking' => 0, 'tx_thuecat_parking_space' => 0, 'tx_thuecat_place_fact' => 0],
            $remaining
        );
    }

    #[Test]
    public function allDroppedTermsAreUnrelatedLoggedAndKept(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredPlaceDroppedUpstream.csv');
        $this->expectFetch('place-playground.json');

        $this->importJob(1);

        $this->assertSame([], $this->fetchMmRelatedUidsByRemoteId(self::TABLE, self::PLAYGROUND, 'terms'));
        $this->assertSame(2, $this->countRowsMatching('tx_thuecat_vocabulary_term', ['deleted' => 0]));
        $removed = $this->removedUpstreamContexts();
        $this->assertContains('{"field":"terms","value":"test:StoredTermOne"}', $removed);
        $this->assertContains('{"field":"terms","value":"test:StoredTermTwo"}', $removed);
    }

    #[Test]
    public function aTermOfAnEditorStaysWhenAllImportedOnesAreDropped(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredPlaceTermOfAnEditor.csv');
        $this->expectFetch('place-playground.json');

        $this->importJob(1);

        $this->assertSame([2], $this->fetchMmRelatedUidsByRemoteId(self::TABLE, self::PLAYGROUND, 'terms'));
        $this->assertSame(['{"field":"terms","value":"test:HiddenTerm"}'], $this->removedUpstreamContexts());
    }

    #[Test]
    public function droppedImageReferenceIsRemoved(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredPlaceDroppedUpstream.csv');
        $this->expectFetch('place-playground.json');

        $this->importJob(1);

        $this->assertSame(0, $this->countRowsMatching('sys_file_reference', ['deleted' => 0]));
    }

    #[Test]
    public function termNoLongerSuppliedIsUnrelated(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredPlaceTermsWithTouristTypes.csv');
        $this->expectFetch('place-with-tourist-types.json', 'tourist-type-families.json');
        $this->expectNotFound('tourist-type-gone');

        $this->importJob(2);

        $this->assertNotContains('test:DroppedTerm', $this->fetchMmRelatedRemoteIds(self::TABLE, self::TOURIST_TYPES, 'terms'));
    }

    #[Test]
    public function termWhoseResourceCannotBeFetchedStaysRelated(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredPlaceTermsWithTouristTypes.csv');
        $this->expectFetch('place-with-tourist-types.json', 'tourist-type-families.json');
        $this->expectNotFound('tourist-type-gone');

        $this->importJob(2);

        $this->assertContains(
            'https://thuecat.org/resources/tourist-type-gone',
            $this->fetchMmRelatedRemoteIds(self::TABLE, self::TOURIST_TYPES, 'terms')
        );
    }

    #[Test]
    public function everyTermRelatesItsOwnRowNotALookalike(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredPlaceTermWithLookalikes.csv');
        $this->expectFetch('place-with-tourist-types.json', 'tourist-type-families.json');
        $this->expectNotFound('tourist-type-gone');

        $this->importJob(2);

        $this->assertSame([6, 5], $this->fetchMmRelatedUidsByRemoteId(self::TABLE, self::TOURIST_TYPES, 'terms'));
    }

    #[Test]
    public function factsOfPersonsThatCannotBeFetchedAreKept(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredPlaceNameFacts.csv');
        $this->expectFetch('place-naming-a-gone-person-twice.json');
        $this->expectNotFound('person-gone');

        $this->importJob(3);

        $this->assertSame(['Gast', 'Baumeister'], $this->fetchColumnMatching('tx_thuecat_place_fact', 'value', ['deleted' => 0]));
    }
}
