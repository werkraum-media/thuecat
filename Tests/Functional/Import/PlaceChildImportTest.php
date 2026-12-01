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

final class PlaceChildImportTest extends AbstractImportTestCase
{
    private const string PLACE = 'https://thuecat.org/resources/place-with-children';

    private const string PLACE_TABLE = 'tx_thuecat_place';

    // The place is the job's first root, so its row is the first.
    private const array OWNED_BY_PLACE = ['parenttable' => self::PLACE_TABLE, 'parentid' => 1];

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/ImportsPlaceChildren.csv');
        $this->expectFetch('place-with-children.json', 'contained-elsewhere.json', 'place-charging-station.json');
    }

    #[Test]
    public function storesTheAddress(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [['Burgweg 1', '99999', 'Teststadt']],
            $this->fetchChildColumns('tx_thuecat_address', ['street', 'zip', 'city'], self::OWNED_BY_PLACE)
        );
    }

    #[Test]
    public function storesRegularAndSpecialOpeningHoursOnePerDay(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [['regular', 'Monday'], ['regular', 'Tuesday'], ['special', 'PublicHolidays']],
            $this->fetchChildColumns('tx_thuecat_opening_hours', ['specification_type', 'day_of_week'], self::OWNED_BY_PLACE)
        );
    }

    #[Test]
    public function storesEveryDistanceToPublicTransportWithItsMeans(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [
                ['thuecat:RegionalBus,thuecat:SchoolBus', '100.00', 'thuecat:MTR'],
                ['thuecat:TrainStation', '1.50', 'thuecat:KTM'],
            ],
            $this->fetchChildColumns('tx_thuecat_public_transport_distance', ['means_of_transport', 'distance', 'unit_code'], self::OWNED_BY_PLACE)
        );
    }

    #[Test]
    public function storesInlineOffersWithTheirPriceSpecifications(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [
                [1, 'Eintritt', 'Eintritt in die Burg.', 'thuecat:GuidedTourOffer,thuecat:EntryOffer', 'schema:PreOrder', 'https://example.com/tickets'],
                [2, 'Parken', null, 'thuecat:ParkingFee', '', null],
            ],
            $this->fetchChildColumns('tx_thuecat_offer', ['uid', 'title', 'description', 'offer_type', 'availability', 'url'], self::OWNED_BY_PLACE)
        );
        $this->assertSame(
            [
                [1, 'Erwachsene', '11.50', 'thuecat:EUR', 'thuecat:PerPerson', 'thuecat:NormalPrice', '2026-04-01', '2026-10-31'],
                [1, 'Kinder', '6.00', 'thuecat:EUR', 'thuecat:PerPerson', 'thuecat:ReducedPrice', null, null],
                [2, 'Tagesticket', '3.00', 'thuecat:EUR', '', '', null, null],
            ],
            $this->fetchChildColumns(
                'tx_thuecat_price_specification',
                ['parentid', 'title', 'price', 'currency', 'calculation_rule', 'price_type', 'valid_from', 'valid_through'],
                ['parenttable' => 'tx_thuecat_offer']
            )
        );
    }

    #[Test]
    public function storesAParkingFacilityWithItsOpeningHoursAndParkingSpaces(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [[1, 'Parkplatz an der Burg', 'Unterhalb der Burg.', '2.10']],
            $this->fetchChildColumns('tx_thuecat_parking', ['uid', 'title', 'description', 'entry_height'], self::OWNED_BY_PLACE)
        );

        $parkingFacility = ['parenttable' => 'tx_thuecat_parking', 'parentid' => 1];
        $this->assertSame(
            [['regular', 'Saturday']],
            $this->fetchChildColumns('tx_thuecat_opening_hours', ['specification_type', 'day_of_week'], $parkingFacility)
        );
        $this->assertSame(
            [
                [12, $this->fetchUidByRemoteId('tx_thuecat_vocabulary_term', 'thuecat:Car')],
                [1, $this->fetchUidByRemoteId('tx_thuecat_vocabulary_term', 'thuecat:HandicappedParking')],
            ],
            $this->fetchChildColumns('tx_thuecat_parking_space', ['spaces', 'vehicle_type'], $parkingFacility)
        );
    }

    #[Test]
    public function storesTheParkingSpacesOfThePlacePerVehicleType(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [
                [40, $this->fetchUidByRemoteId('tx_thuecat_vocabulary_term', 'thuecat:Car')],
                [2, $this->fetchUidByRemoteId('tx_thuecat_vocabulary_term', 'thuecat:BusOrCoach')],
            ],
            $this->fetchChildColumns('tx_thuecat_parking_space', ['spaces', 'vehicle_type'], self::OWNED_BY_PLACE)
        );
        $this->assertSame(
            1,
            $this->countRowsMatching('tx_thuecat_vocabulary_term', ['property' => 'schema:unitText', 'remote_id' => 'thuecat:Car', 'sys_language_uid' => 0]),
            'The place and its parking facility share the term.'
        );
    }

    // A referenced contained place is a record of its own and relates back to its container.
    #[Test]
    public function storesInlineContainedPlacesAsAccommodationUnits(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [['Ferienwohnung Turm', 'Im zweiten Obergeschoss.', 2, 1, '50.50', '2. OG', 'true', 'false']],
            $this->fetchChildColumns(
                'tx_thuecat_accommodation_unit',
                ['title', 'description', 'number_of_rooms', 'number_of_bedrooms', 'floor_size', 'floor_level', 'bookable', 'pets_allowed'],
                self::OWNED_BY_PLACE
            )
        );
        $this->assertSame(
            ['thuecat:CookingFacilities', 'thuecat:WCAndShower'],
            $this->fetchMmRelatedRemoteIds('tx_thuecat_accommodation_unit', self::PLACE . '::unit::0', 'amenities')
        );
        $this->assertSame(
            ['thuecat:featureName', 'thuecat:featureName'],
            $this->fetchColumnMatching('tx_thuecat_vocabulary_term', 'property', ['sys_language_uid' => 0, 'property' => 'thuecat:featureName'])
        );
    }

    #[Test]
    public function storesCertifications(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [['Reisen für Alle', '2027-06-30']],
            $this->fetchChildColumns('tx_thuecat_certification', ['title', 'expires'], self::OWNED_BY_PLACE)
        );
    }

    #[Test]
    public function storesAdditionalDescriptionsOfEveryTypeWithTheirType(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [
                ['thuecat:DescriptionCulturePortal', 'Text für das Kulturportal.'],
                ['tourism:SustainabilityText', 'Wir heizen mit Holz.'],
            ],
            $this->fetchChildColumns('tx_thuecat_additional_description', ['description_type', 'text'], self::OWNED_BY_PLACE)
        );
    }

    #[Test]
    public function translatesTheTextsOfChildrenWithThePlace(): void
    {
        $this->importJob(1);

        $translated = [];
        foreach ([
            'tx_thuecat_offer' => 'title',
            'tx_thuecat_price_specification' => 'title',
            'tx_thuecat_parking' => 'title',
            'tx_thuecat_accommodation_unit' => 'title',
            'tx_thuecat_certification' => 'title',
            'tx_thuecat_additional_description' => 'text',
        ] as $table => $field) {
            $translated[$table] = $this->fetchColumnMatching($table, $field, ['sys_language_uid' => 1]);
        }

        $this->assertSame(
            [
                'tx_thuecat_offer' => ['Admission', 'Parking'],
                'tx_thuecat_price_specification' => ['Adults', 'Children', 'Day ticket'],
                'tx_thuecat_parking' => ['Castle car park'],
                'tx_thuecat_accommodation_unit' => ['Tower apartment'],
                'tx_thuecat_certification' => ['Travel for all'],
                'tx_thuecat_additional_description' => ['Text for the culture portal.', 'We heat with wood.'],
            ],
            $translated
        );
    }

    #[Test]
    public function readsNoFactFromAChild(): void
    {
        $this->importJob(1);

        $this->assertSame(0, $this->countRows('tx_thuecat_place_fact'));
    }

    #[Test]
    public function storesAChargingPointPerPlugOfAStation(): void
    {
        $this->importJob(1);

        $this->assertSame(
            [['AC Typ 2 Steckdose'], ['DC Kupplung Combo']],
            $this->fetchChildColumns('tx_thuecat_charging_point', ['plug_type'], [
                'parenttable' => self::PLACE_TABLE,
                'parentid' => $this->fetchUidByRemoteId(self::PLACE_TABLE, 'https://thuecat.org/resources/place-charging-station'),
            ])
        );
    }

    #[Test]
    public function updatesStoredChildrenInPlace(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/ImportsPlaceChildrenStored.csv');

        $this->importJob(1);

        $stored = [];
        foreach ([
            ['tx_thuecat_public_transport_distance', self::PLACE . '::transport::0', 'means_of_transport'],
            ['tx_thuecat_offer', self::PLACE . '::offer::0', 'title'],
            ['tx_thuecat_price_specification', self::PLACE . '::offer::0::price::0', 'title'],
            ['tx_thuecat_parking', self::PLACE . '::parking::0', 'title'],
            ['tx_thuecat_parking_space', self::PLACE . '::parking::0::space::0', 'spaces'],
            ['tx_thuecat_parking_space', self::PLACE . '::space::0', 'spaces'],
            ['tx_thuecat_accommodation_unit', self::PLACE . '::unit::0', 'title'],
            ['tx_thuecat_certification', self::PLACE . '::cert::0', 'title'],
            ['tx_thuecat_additional_description', self::PLACE . '::desc::0', 'text'],
            ['tx_thuecat_charging_point', 'https://thuecat.org/resources/place-charging-station::plug::0', 'plug_type'],
        ] as [$table, $remoteId, $field]) {
            $row = $this->fetchRowByRemoteId($table, $remoteId);
            $stored[$remoteId] = [$row['uid'] ?? null, $row[$field] ?? null, count($this->fetchChildren($table))];
        }

        $this->assertSame(
            [
                self::PLACE . '::transport::0' => [1, 'thuecat:RegionalBus,thuecat:SchoolBus', 2],
                self::PLACE . '::offer::0' => [1, 'Eintritt', 2],
                self::PLACE . '::offer::0::price::0' => [1, 'Erwachsene', 3],
                self::PLACE . '::parking::0' => [1, 'Parkplatz an der Burg', 1],
                self::PLACE . '::parking::0::space::0' => [1, 12, 4],
                self::PLACE . '::space::0' => [2, 40, 4],
                self::PLACE . '::unit::0' => [1, 'Ferienwohnung Turm', 1],
                self::PLACE . '::cert::0' => [1, 'Reisen für Alle', 1],
                self::PLACE . '::desc::0' => [1, 'Text für das Kulturportal.', 2],
                'https://thuecat.org/resources/place-charging-station::plug::0' => [1, 'AC Typ 2 Steckdose', 2],
            ],
            $stored
        );
    }
}
