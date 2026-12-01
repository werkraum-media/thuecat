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
    public function relatesEveryReferenceOnTheFieldOfItsTarget(): void
    {
        $this->expectFetch(
            'place-with-relations.json',
            'relation-town.json',
            'relation-container-place.json',
            'relation-organisation.json',
            'relation-trail.json',
            'relation-operator.json',
            'relation-operating-place.json',
            'relation-parking.json',
            'relation-charging-station.json',
            'relation-managed-place.json',
            'relation-department.json',
            'relation-touched-place.json',
            'relation-meeting-room.json',
            'relation-contained-place.json',
        );

        $this->importJob(4);

        foreach ([
            'town' => ['tx_thuecat_town', 'relation-town'],
            'contained_in_place' => ['tx_thuecat_place', 'relation-container-place'],
            'contained_in_organisation' => ['tx_thuecat_organisation', 'relation-organisation'],
            'contained_in_trail' => ['tx_thuecat_trail', 'relation-trail'],
            'managed_by' => ['tx_thuecat_organisation', 'relation-organisation'],
            'operated_by' => ['tx_thuecat_organisation', 'relation-operator'],
            'operated_by_place' => ['tx_thuecat_place', 'relation-operating-place'],
            'parking_facility_near_by' => ['tx_thuecat_place', 'relation-parking'],
            'objects_near_by' => ['tx_thuecat_place', 'relation-charging-station'],
            'managed_objects' => ['tx_thuecat_place', 'relation-managed-place'],
            'departments' => ['tx_thuecat_place', 'relation-department'],
            'geo_touches_trail' => ['tx_thuecat_trail', 'relation-trail'],
            'geo_touches_place' => ['tx_thuecat_place', 'relation-touched-place'],
        ] as $field => [$table, $resource]) {
            $this->assertRelates('tx_thuecat_place', self::RESOURCES . 'place-with-relations', $field, $table, self::RESOURCES . $resource);
        }

        $this->assertSame(
            [self::RESOURCES . 'relation-meeting-room'],
            $this->fetchMmRelatedRemoteIds('tx_thuecat_place', self::RESOURCES . 'place-with-relations', 'meeting_rooms')
        );
        $this->assertSame(0, $this->fetchUidByRemoteId('tx_thuecat_place', self::RESOURCES . 'relation-contained-place'));
    }

    #[Test]
    public function relatesNoDestinationButTheTown(): void
    {
        $this->expectFetch('place-in-destinations.json', 'relation-town.json', 'relation-region.json', 'relation-ski-resort.json');

        $this->importJob(11);

        $this->assertRelates('tx_thuecat_place', self::RESOURCES . 'place-in-destinations', 'town', 'tx_thuecat_town', self::RESOURCES . 'relation-town');
        foreach (['relation-region', 'relation-ski-resort'] as $resource) {
            foreach (['tx_thuecat_place', 'tx_thuecat_town', 'tx_thuecat_organisation'] as $table) {
                $this->assertSame(0, $this->fetchUidByRemoteId($table, self::RESOURCES . $resource), $resource . ' in ' . $table);
            }
        }

        $this->assertSame([], $this->getLogEntriesOfType('referenceUnrelatable'));
    }

    #[Test]
    public function relatesThePlaceResponsibleForIt(): void
    {
        $this->expectFetch('place-managed-by-place.json', 'relation-managing-place.json');

        $this->importJob(12);

        $this->assertRelates('tx_thuecat_place', self::RESOURCES . 'place-managed-by-place', 'managed_by_place', 'tx_thuecat_place', self::RESOURCES . 'relation-managing-place');
    }

    #[Test]
    public function logsAnUnknownPropertyOnceAndDropsTheKnownSkipsSilently(): void
    {
        $this->expectFetch('place-with-unmapped-properties.json');

        $this->importJob(13);

        $entries = $this->getLogEntriesOfType('unmappedProperty');
        $this->assertCount(1, $entries);
        $this->assertSame('warning', $entries[0]['severity']);
        $this->assertSame(self::RESOURCES . 'place-with-unmapped-properties', $entries[0]['remote_id']);
        $this->assertSame('tx_thuecat_place', $entries[0]['table_name']);
        $this->assertSame(['property' => 'test:newThing', 'shape' => 'blank node'], $this->logEntryContext('unmappedProperty'));
        $this->assertSame(1, $this->countRowsMatching('tx_thuecat_import_log_entry', ['severity' => 'warning']));
        $this->assertNotContains('error', $this->logSeverities());
        $this->assertSame(0, $this->countRows('tx_thuecat_vocabulary_term'));
        $this->assertSame(0, $this->countRows('tx_thuecat_place_fact'));
    }
}
