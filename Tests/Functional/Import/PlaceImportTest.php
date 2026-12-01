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
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractImportTestCase;

/**
 * Every place kind is stored in the one place table, its kind told by facets.
 */
final class PlaceImportTest extends AbstractImportTestCase
{
    private const string RESOURCES = 'https://thuecat.org/resources/';

    protected function setUp(): void
    {
        parent::setUp();

        $this->importPHPDataSet(__DIR__ . '/../Fixtures/Import/ImportsPlaces.php');
    }

    #[Test]
    public function storeIsImportedAsPlaceWithAddressAndTranslation(): void
    {
        $this->expectFetch('place-store.json');

        $this->importJob(1);

        $place = $this->fetchRowByRemoteId('tx_thuecat_place', self::RESOURCES . 'place-store');
        $this->assertSame('Glaskunstladen', $place['title']);
        $this->assertSame('Mundgeblasenes Glas', $place['description']);
        $this->assertIsInt($place['uid']);
        $translation = $this->fetchTranslationsByParent('tx_thuecat_place', $place['uid'])[1] ?? [];
        $this->assertSame('Glass art shop', $translation['title'] ?? null);
        $this->assertSame('Hand-blown glass', $translation['description'] ?? null);

        $addresses = $this->fetchChildren('tx_thuecat_address');
        $this->assertCount(1, $addresses);
        $this->assertSame('tx_thuecat_place', $addresses[0]['parenttable']);
        $this->assertSame($place['uid'], $addresses[0]['parentid']);
        $this->assertSame('99084', $addresses[0]['zip']);

        $this->assertSame(0, $this->fetchUidByRemoteId('tx_thuecat_organisation', self::RESOURCES . 'place-store'));
        $this->assertSame(0, $this->fetchUidByRemoteId('tx_thuecat_tourist_attraction', self::RESOURCES . 'place-store'));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function placeKinds(): iterable
    {
        yield 'point of interest' => [5, 'place-point-of-interest'];
        yield 'conference hotel typed organisation' => [6, 'place-conference-hotel'];
        yield 'parking facility' => [7, 'claiming-parking'];
        yield 'unknown top-level class' => [2, 'place-manufacturer'];
    }

    #[DataProvider('placeKinds')]
    #[Test]
    public function storesEveryPlaceKindInThePlaceTable(int $configuration, string $resource): void
    {
        $this->expectFetch($resource . '.json');

        $this->importJob($configuration);

        $this->assertGreaterThan(0, $this->fetchUidByRemoteId('tx_thuecat_place', self::RESOURCES . $resource));
        foreach (['tx_thuecat_tourist_attraction', 'tx_thuecat_parking_facility', 'tx_thuecat_tourist_information', 'tx_thuecat_organisation'] as $table) {
            $this->assertSame(0, $this->fetchUidByRemoteId($table, self::RESOURCES . $resource), $table);
        }
    }

    /**
     * @return iterable<string, array{int, string, int}>
     */
    public static function facetsByTypes(): iterable
    {
        yield 'point of interest' => [5, 'place-point-of-interest', PlaceFacet::TouristAttraction->bit()];
        yield 'conference hotel' => [
            6,
            'place-conference-hotel',
            PlaceFacet::Gastronomy->bit() | PlaceFacet::Lodging->bit() | PlaceFacet::MeetingVenue->bit(),
        ];
        yield 'restaurant typed tourist attraction' => [8, 'place-restaurant', PlaceFacet::Gastronomy->bit()];
        yield 'playground' => [9, 'place-playground', 0];
    }

    #[DataProvider('facetsByTypes')]
    #[Test]
    public function writesTheFacetsThePlaceTypesSignal(int $configuration, string $resource, int $facets): void
    {
        $this->expectFetch($resource . '.json');

        $this->importJob($configuration);

        $this->assertSame($facets, $this->fetchRowByRemoteId('tx_thuecat_place', self::RESOURCES . $resource)['facets']);
    }

    #[Test]
    public function reimportWithoutTheMeetingTypeClearsTheMeetingVenueFacet(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/ExistingPlaceWithMeetingVenueFacet.csv');
        $this->expectFetch('place-former-venue.json');

        $this->importJob(10);

        $this->assertSame(
            PlaceFacet::Lodging->bit(),
            $this->fetchRowByRemoteId('tx_thuecat_place', self::RESOURCES . 'place-former-venue')['facets']
        );
    }

    #[Test]
    #[DoesNotPerformAssertions]
    public function placeRelatesTheSquareItIsContainedIn(): void
    {
        $this->markTestSkipped('A place relates the place it is contained in from 7.1 on; 7.1 writes this test.');
    }
}
