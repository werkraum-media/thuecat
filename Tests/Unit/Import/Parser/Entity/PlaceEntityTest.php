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

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\Parser\Entity;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;
use WerkraumMedia\ThueCat\Import\Parser\Entity\AccommodationUnitEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\AddressEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\ChargingPointEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\OpeningHourSpecificationEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PlaceEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PlaceFactEntity;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;

final class PlaceEntityTest extends AbstractImportTestCase
{
    private const array POINT_OF_INTEREST = ['@id' => 'test:place', '@type' => ['schema:Place', 'ttgds:PointOfInterest']];

    private const array LODGING = ['@id' => 'test:place', '@type' => ['schema:Place', 'ttgds:FoodEstablishmentLodgingBusiness']];

    private const array CHARGING_STATION = [
        '@id' => 'test:place-station',
        '@type' => ['schema:Place', 'thuecat:ElectricCarChargingStation', 'ttgds:OtherInfraStructure'],
        'schema:additionalProperty' => [
            [
                'schema:name' => ['@language' => 'de', '@value' => 'In Betrieb'],
                'schema:value' => ['@type' => 'schema:Boolean', '@value' => 'true'],
            ],
            [
                'schema:name' => ['@language' => 'de', '@value' => 'Anzahl Ladepunkte'],
                'schema:value' => ['@type' => 'schema:Integer', '@value' => '2'],
            ],
            [
                'schema:name' => ['@language' => 'de', '@value' => 'Nennleistung Ladeeinrichtung [kW]'],
                'schema:unitCode' => ['@type' => 'xsd:string', '@value' => 'KWT'],
                'schema:value' => ['@type' => 'schema:Float', '@value' => '22.5'],
            ],
            [
                'schema:name' => ['@language' => 'de', '@value' => 'Inbetriebnahmedatum'],
                'schema:value' => ['@type' => 'schema:Date', '@value' => '2020-08-10'],
            ],
            [
                'schema:name' => ['@language' => 'de', '@value' => 'Stecker'],
                'schema:value' => [
                    [
                        'schema:additionalProperty' => [
                            [
                                'schema:name' => ['@language' => 'de', '@value' => 'Steckertyp'],
                                'schema:value' => ['@language' => 'de', '@value' => 'AC Typ 2 Steckdose'],
                            ],
                            [
                                'schema:name' => ['@language' => 'de', '@value' => 'Nennleistung Stecker'],
                                'schema:unitCode' => ['@type' => 'xsd:string', '@value' => 'KWT'],
                                'schema:value' => ['@type' => 'schema:Float', '@value' => '11'],
                            ],
                            [
                                'schema:name' => ['@language' => 'de', '@value' => 'EVSE-ID'],
                                'schema:value' => ['@language' => 'de', '@value' => 'DE*TST*E0001'],
                            ],
                            [
                                'schema:name' => ['@language' => 'de', '@value' => 'Public Key'],
                                'schema:value' => ['@language' => 'de', '@value' => 'test-public-key'],
                            ],
                        ],
                    ],
                    [
                        'schema:additionalProperty' => [
                            [
                                'schema:name' => ['@language' => 'de', '@value' => 'Steckertyp'],
                                'schema:value' => ['@language' => 'de', '@value' => 'DC Kupplung Combo'],
                            ],
                            [
                                'schema:name' => ['@language' => 'de', '@value' => 'Nennleistung Stecker'],
                                'schema:unitCode' => ['@type' => 'xsd:string', '@value' => 'KWT'],
                                'schema:value' => ['@type' => 'schema:Float', '@value' => '50'],
                            ],
                        ],
                    ],
                ],
            ],
        ],
        'schema:identifier' => [
            [
                'schema:name' => ['@type' => 'xsd:string', '@value' => 'thirdparty_source'],
                'schema:value' => ['@type' => 'xsd:string', '@value' => 'Test Source'],
            ],
            [
                'schema:name' => ['@type' => 'xsd:string', '@value' => 'thirdparty_reference_id'],
                'schema:value' => ['@type' => 'xsd:string', '@value' => 'test-reference-1'],
            ],
        ],
    ];

    // A node without schema:Place is still claimed by its top-level class.
    #[Test]
    public function claimsEveryPlaceTopLevelClassAndThePlaceFallback(): void
    {
        $this->assertSame([
            'ttgds:PointOfInterest',
            'ttgds:OtherInfraStructure',
            'ttgds:FoodEstablishmentLodgingBusiness',
            'schema:Place',
        ], new PlaceEntity()->handlesTypes());
    }

    #[Test]
    public function writesIdentityTitleAndDescription(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            '@id' => 'test:place-museum',
            '@type' => ['schema:Place', 'schema:Museum', 'ttgds:PointOfInterest'],
            'schema:name' => ['@language' => 'de', '@value' => 'Museum'],
            'schema:description' => ['@language' => 'de', '@value' => 'Ein Museum.'],
        ]);

        $this->assertSame('test:place-museum', $row['remote_id']);
        $this->assertSame('Museum', $row['title']);
        $this->assertSame('Ein Museum.', $row['description']);
    }

    // Upstream sends an area's outline as a second geo node without coordinates.
    #[Test]
    public function writesGeoFromTheCoordinatesNodeAndIgnoresTheShape(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            '@id' => 'test:place-castle',
            '@type' => ['schema:Place', 'ttgds:PointOfInterest'],
            'schema:geo' => [
                [
                    '@type' => ['schema:GeoShape'],
                    'schema:polygon' => ['@type' => 'xsd:string', '@value' => '50.6415, 11.9237;\n50.6416, 11.9230'],
                ],
                [
                    '@type' => ['schema:GeoCoordinates'],
                    'schema:latitude' => ['@type' => 'schema:Number', '@value' => '50.64156958353935'],
                    'schema:longitude' => ['@type' => 'schema:Number', '@value' => '11.92372560797794'],
                    'schema:elevation' => ['@type' => 'schema:Number', '@value' => '312'],
                ],
            ],
        ]);

        $this->assertSame('50.64156958353935', $row['latitude']);
        $this->assertSame('11.92372560797794', $row['longitude']);
        $this->assertSame('312', $row['elevation']);
    }

    #[Test]
    public function writesGeoFromASingleCoordinatesNode(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            '@id' => 'test:place-square',
            '@type' => ['schema:Place', 'ttgds:OtherInfraStructure'],
            'schema:geo' => [
                '@type' => ['schema:GeoCoordinates'],
                'schema:latitude' => ['@type' => 'schema:Number', '@value' => '50.978'],
                'schema:longitude' => ['@type' => 'schema:Number', '@value' => '11.029'],
            ],
        ]);

        $this->assertSame('50.978', $row['latitude']);
        $this->assertSame('11.029', $row['longitude']);
        $this->assertArrayNotHasKey('elevation', $row);
    }

    // Restaurants also carry schema:TouristAttraction, which signals no facet.
    #[Test]
    public function writesTheFacetsOfItsTypes(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            '@id' => 'test:place-restaurant',
            '@type' => [
                'schema:Thing',
                'schema:Place',
                'schema:TouristAttraction',
                'schema:FoodEstablishment',
                'schema:Restaurant',
                'ttgds:FoodEstablishmentLodgingBusiness',
            ],
        ]);

        $this->assertSame(2, $row['facets']);
    }

    // Reconciliation resets a column no longer written, so a place without facets writes none.
    #[Test]
    public function writesNoFacetsForAPlaceWithoutSignal(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            '@id' => 'test:place-playground',
            '@type' => ['schema:Thing', 'schema:Place', 'schema:Playground', 'ttgds:OtherInfraStructure'],
        ]);

        $this->assertArrayNotHasKey('facets', $row);
    }

    #[Test]
    public function relatesTypedCurieLiteralsAndTouristTypesAsTerms(): void
    {
        $entity = new PlaceEntity();
        $this->parsedRow($entity, self::POINT_OF_INTEREST + [
            'schema:paymentAccepted' => [
                ['@language' => 'de', '@value' => 'Gutschein'],
                ['@type' => 'schema:Text', '@value' => 'Rechnung'],
                ['@type' => 'thuecat:PaymentAcceptedEnum', '@value' => 'thuecat:CashPayment'],
                ['@type' => 'thuecat:PaymentAcceptedEnum', '@value' => 'thuecat:EC'],
            ],
            'schema:medicalSpecialty' => ['@type' => 'schema:MedicalSpecialty', '@value' => 'schema:Pulmonary'],
            'schema:url' => ['@type' => 'schema:URL', '@value' => 'https://example.com/'],
            'schema:checkinTime' => ['@type' => 'schema:Time', '@value' => '14:00:00'],
            'schema:slogan' => ['@language' => 'de', '@value' => 'thuecat:Highlight'],
            'schema:alternateName' => ['@type' => 'schema:Text', '@value' => 'thuecat: Highlight'],
            'schema:touristType' => [['@id' => 'test:tourist-type'], ['@id' => 'test:other-tourist-type']],
            'schema:containedInPlace' => [['@id' => 'test:town']],
        ]);

        $this->assertSame([
            ['property' => 'schema:paymentAccepted', 'value' => 'thuecat:CashPayment', 'reference' => false],
            ['property' => 'schema:paymentAccepted', 'value' => 'thuecat:EC', 'reference' => false],
            ['property' => 'schema:medicalSpecialty', 'value' => 'schema:Pulmonary', 'reference' => false],
            ['property' => 'schema:touristType', 'value' => 'test:tourist-type', 'reference' => true],
            ['property' => 'schema:touristType', 'value' => 'test:other-tourist-type', 'reference' => true],
        ], $entity->getTerms());
    }

    #[Test]
    public function writesEveryDeliveredUrlOfAProperty(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            '@id' => 'test:place-cinema',
            '@type' => ['schema:Place', 'ttgds:PointOfInterest'],
            'schema:url' => [
                ['@type' => 'schema:URL', '@value' => 'https://example.com/cinema'],
                ['@type' => 'schema:URL', '@value' => 'https://example.com/events'],
            ],
            'schema:hasMap' => ['@type' => 'schema:URL', '@value' => 'https://example.com/map'],
            'schema:tourBookingPage' => ['@type' => 'schema:URL', '@value' => 'https://example.com/booking'],
        ]);

        $this->assertSame("https://example.com/cinema\nhttps://example.com/events", $row['url']);
        $this->assertSame('https://example.com/map', $row['has_map']);
        $this->assertSame('https://example.com/booking', $row['tour_booking_page']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function booleans(): iterable
    {
        yield 'smoking' => ['smoking_allowed', 'schema:smokingAllowed'];
        yield 'pets' => ['pets_allowed', 'schema:petsAllowed'];
        yield 'free entry' => ['is_accessible_for_free', 'schema:isAccessibleForFree'];
        yield 'public access' => ['public_access', 'schema:publicAccess'];
        yield 'ruin' => ['is_ruin', 'thuecat:isRuin'];
        yield 'open-air museum' => ['open_air_museum', 'thuecat:openAirMuseum'];
        yield 'bookable' => ['bookable', 'thuecat:bookable'];
        yield 'drive-through' => ['has_drive_through_service', 'schema:hasDriveThroughService'];
        yield 'beer garden' => ['beer_garden', 'thuecat:beerGarden'];
        yield 'catering' => ['catering', 'thuecat:catering'];
        yield 'delivery' => ['delivery_service', 'thuecat:deliveryService'];
        yield 'hot cuisine' => ['hot_cuisine_throughout', 'thuecat:hotCuisineThroughout'];
        yield 'late kitchen' => ['late_kitchen', 'thuecat:lateKitchen'];
        yield 'self service' => ['self_service', 'thuecat:selfService'];
        yield 'take away' => ['take_away', 'thuecat:takeAway'];
        yield 'reservations' => ['accepts_reservations', 'schema:acceptsReservations'];
    }

    // The column is tri-state: "false" is a statement, an empty value means upstream said nothing.
    #[Test]
    #[DataProvider('booleans')]
    public function keepsFalseAndAbsentApart(string $field, string $property): void
    {
        $this->assertSame('true', $this->parsedRow(new PlaceEntity(), [
            ...self::POINT_OF_INTEREST,
            $property => ['@type' => 'schema:Boolean', '@value' => 'true'],
        ])[$field]);
        $this->assertSame('false', $this->parsedRow(new PlaceEntity(), [
            ...self::POINT_OF_INTEREST,
            $property => ['@type' => 'schema:Boolean', '@value' => 'false'],
        ])[$field]);
        $this->assertArrayNotHasKey($field, $this->parsedRow(new PlaceEntity(), self::POINT_OF_INTEREST));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function capacities(): iterable
    {
        yield 'attendees' => ['maximum_attendee_capacity', 'schema:maximumAttendeeCapacity'];
        yield 'rooms' => ['number_of_rooms', 'schema:numberOfRooms'];
        yield 'single rooms' => ['single_rooms', 'thuecat:singleRoomsInHouse'];
        yield 'double rooms' => ['double_rooms', 'thuecat:doubleRoomsInHouse'];
        yield 'twin rooms' => ['twin_rooms', 'thuecat:twinRoomsInHouse'];
        yield 'three-bed rooms' => ['three_bed_rooms', 'thuecat:threeRoomsInHouse'];
        yield 'suites' => ['suites', 'thuecat:suitenInHouse'];
        yield 'seats inside' => ['seats_inside', 'thuecat:seatsInside'];
        yield 'seats outside' => ['seats_outside', 'thuecat:seatsOutside'];
        yield 'pitches for tents' => ['pitches_tents', 'thuecat:numberOfPitchesTents'];
        yield 'pitches for motorhomes' => ['pitches_motorhomes', 'thuecat:numberOfPitchesMotorhomes'];
        yield 'pitches for caravans or motorhomes' => [
            'pitches_caravans_or_motorhomes',
            'thuecat:numberOfPitchesCaravansOrMotorhomes',
        ];
    }

    #[Test]
    #[DataProvider('capacities')]
    public function writesACapacity(string $field, string $property): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            ...self::LODGING,
            $property => ['@type' => 'schema:Number', '@value' => '31'],
        ]);

        $this->assertSame(31, $row[$field]);
    }

    // The column holds one number; the first of several delivered counts is kept.
    #[Test]
    public function writesTheFirstOfSeveralCapacities(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            ...self::LODGING,
            'thuecat:seatsInside' => [
                ['@type' => 'schema:Number', '@value' => '60'],
                ['@type' => 'schema:Number', '@value' => '150'],
            ],
        ]);

        $this->assertSame(60, $row['seats_inside']);
    }

    #[Test]
    public function writesACapacityDeliveredAsQuantitativeValue(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            ...self::LODGING,
            'schema:numberOfRooms' => [
                '@type' => ['schema:QuantitativeValue'],
                'schema:value' => ['@type' => 'schema:Number', '@value' => '31'],
            ],
        ]);

        $this->assertSame(31, $row['number_of_rooms']);
    }

    #[Test]
    public function writesCheckInAndCheckOutTime(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), [
            ...self::LODGING,
            'schema:checkinTime' => ['@type' => 'schema:Time', '@value' => '15:00:00'],
            'schema:checkoutTime' => ['@type' => 'schema:Time', '@value' => '11:00:00'],
        ]);

        $this->assertSame('15:00:00', $row['checkin_time']);
        $this->assertSame('11:00:00', $row['checkout_time']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function distances(): iterable
    {
        yield 'city centre' => ['distance_city_center', 'thuecat:distanceCityCenter'];
        yield 'freeway' => ['distance_freeway', 'thuecat:distanceFreeway'];
        yield 'ICE station' => ['distance_ice_station', 'thuecat:distanceICECStation'];
        yield 'airport' => ['distance_airport', 'thuecat:distanceAirport'];
        yield 'fair' => ['distance_fair', 'thuecat:distanceFair'];
    }

    #[Test]
    #[DataProvider('distances')]
    public function writesADistanceInMetres(string $field, string $property): void
    {
        $this->assertSame(4500, $this->parsedRow(new PlaceEntity(), [
            ...self::POINT_OF_INTEREST,
            $property => $this->quantity('4.5', 'thuecat:KTM'),
        ])[$field]);
        $this->assertSame(100, $this->parsedRow(new PlaceEntity(), [
            ...self::POINT_OF_INTEREST,
            $property => $this->quantity('100', 'thuecat:MTR'),
        ])[$field]);
        $this->assertSame(2, $this->parsedRow(new PlaceEntity(), [
            ...self::POINT_OF_INTEREST,
            $property => $this->quantity('1.6', 'thuecat:MTR'),
        ])[$field]);
        $this->assertSame(1, $this->parsedRow(new PlaceEntity(), [
            ...self::POINT_OF_INTEREST,
            $property => $this->quantity('1.4', 'thuecat:MTR'),
        ])[$field]);
    }

    #[Test]
    public function reportsADistanceInAnUnknownUnitAndStoresNothing(): void
    {
        $parserContext = new ParserContext(0);
        $row = $this->parsedRow(new PlaceEntity(), [
            ...self::POINT_OF_INTEREST,
            'thuecat:distanceAirport' => $this->quantity('3', 'test:Mile'),
        ], $parserContext);

        $this->assertArrayNotHasKey('distance_airport', $row);
        $this->assertSame([[
            'table' => 'tx_thuecat_place',
            'remoteId' => 'test:place',
            'property' => 'thuecat:distanceAirport',
            'value' => 'test:Mile',
        ]], $parserContext->unmatchedValues);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function chargingStationTypes(): iterable
    {
        yield 'electric car' => ['thuecat:ElectricCarChargingStation'];
        yield 'e-bike' => ['thuecat:EbikeChargingStation'];
    }

    #[Test]
    #[DataProvider('chargingStationTypes')]
    public function chargingStationWritesItsAdditionalPropertiesAndThirdPartyIdentifier(string $type): void
    {
        $node = self::CHARGING_STATION;
        $node['@type'] = ['schema:Place', $type, 'ttgds:OtherInfraStructure'];

        $row = $this->parsedRow(new PlaceEntity(), $node);

        $this->assertSame('true', $row['charging_in_operation']);
        $this->assertSame(2, $row['number_of_charging_points']);
        $this->assertSame('22.5', $row['charging_rated_power']);
        $this->assertSame('2020-08-10', $row['charging_commissioning_date']);
        $this->assertSame('Test Source', $row['third_party_source']);
        $this->assertSame('test-reference-1', $row['third_party_id']);
    }

    #[Test]
    public function chargingStationWritesAChargingPointPerPlug(): void
    {
        $entity = new PlaceEntity();
        $this->parsedRow($entity, self::CHARGING_STATION);

        $this->assertSame([
            [
                'remote_id' => 'test:place-station::plug::0',
                'plug_type' => 'AC Typ 2 Steckdose',
                'power' => '11',
                'evse_id' => 'DE*TST*E0001',
                'public_key' => 'test-public-key',
            ],
            [
                'remote_id' => 'test:place-station::plug::1',
                'plug_type' => 'DC Kupplung Combo',
                'power' => '50',
            ],
        ], $this->childRowsOf($entity, ChargingPointEntity::TABLE));
    }

    #[Test]
    public function chargingStationWritesASinglePlug(): void
    {
        $node = self::CHARGING_STATION;
        $node['schema:additionalProperty'][4]['schema:value'] = $node['schema:additionalProperty'][4]['schema:value'][1];

        $entity = new PlaceEntity();
        $this->parsedRow($entity, $node);

        $this->assertSame(
            ['test:place-station::plug::0'],
            array_column($this->childRowsOf($entity, ChargingPointEntity::TABLE), 'remote_id')
        );
    }

    #[Test]
    public function chargingStationSkipsAnAdditionalPropertyThatIsNoNode(): void
    {
        $node = self::CHARGING_STATION;
        $node['schema:additionalProperty'] = ['broken', ...$node['schema:additionalProperty']];

        $this->assertSame(2, $this->parsedRow(new PlaceEntity(), $node)['number_of_charging_points']);
    }

    #[Test]
    public function numbersOnlyTheAddressNodesItStores(): void
    {
        $entity = new PlaceEntity();
        $this->parsedRow($entity, [
            ...self::POINT_OF_INTEREST,
            'schema:address' => [
                'broken',
                [],
                ['schema:streetAddress' => ['@language' => 'de', '@value' => 'Markt 1']],
                ['schema:streetAddress' => ['@language' => 'de', '@value' => 'Markt 2']],
            ],
        ]);

        $this->assertSame(
            ['test:place::addr::0', 'test:place::addr::1'],
            array_column($this->childRowsOf($entity, AddressEntity::TABLE), 'remote_id')
        );
    }

    #[Test]
    public function skipsOpeningHoursThatNameNoDay(): void
    {
        $entity = new PlaceEntity();
        $this->parsedRow($entity, [
            ...self::POINT_OF_INTEREST,
            'schema:openingHoursSpecification' => [
                'broken',
                ['schema:dayOfWeek' => 'Monday'],
                ['schema:dayOfWeek' => [['@type' => 'schema:DayOfWeek'], ['@type' => 'schema:DayOfWeek', '@value' => 'schema:Tuesday']]],
            ],
        ]);

        $this->assertSame(
            ['test:place::oh::regular::::::::', 'test:place::oh::regular::Tuesday::::::'],
            array_column($this->childRowsOf($entity, OpeningHourSpecificationEntity::TABLE), 'remote_id')
        );
    }

    #[Test]
    public function additionalPropertyOfAnotherPlaceIsNotStored(): void
    {
        $node = self::CHARGING_STATION;
        $node['@type'] = ['schema:Place', 'schema:ParkingFacility', 'ttgds:OtherInfraStructure'];

        $entity = new PlaceEntity();
        $row = $this->parsedRow($entity, $node);

        foreach (['charging_in_operation', 'number_of_charging_points', 'charging_rated_power', 'charging_commissioning_date', 'third_party_source', 'third_party_id'] as $field) {
            $this->assertArrayNotHasKey($field, $row);
        }

        $this->assertSame([], $this->childRowsOf($entity, ChargingPointEntity::TABLE));
    }

    #[Test]
    public function additionalPropertyOfAnotherPlaceIsReportedAsUnmapped(): void
    {
        $node = self::CHARGING_STATION;
        $node['@type'] = ['schema:Place', 'schema:ParkingFacility', 'ttgds:OtherInfraStructure'];
        $parserContext = new ParserContext(0);

        $this->parsedRow(new PlaceEntity(), $node, $parserContext);

        $this->assertSame(['schema:additionalProperty' => [
            'table' => 'tx_thuecat_place',
            'remoteId' => 'test:place-station',
            'property' => 'schema:additionalProperty',
            'shape' => 'blank node',
        ]], $parserContext->unmappedProperties);
    }

    #[Test]
    public function additionalPropertyOfAChargingStationIsNotReported(): void
    {
        $parserContext = new ParserContext(0);

        $this->parsedRow(new PlaceEntity(), self::CHARGING_STATION, $parserContext);

        $this->assertSame([], $parserContext->unmappedProperties);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function knownSkips(): iterable
    {
        yield 'accessibility specification' => ['thuecat:accessibilitySpecification', ['@id' => 'test:accessibility']];
        yield 'webcam' => ['thuecat:webcam', ['@id' => 'test:webcam']];
        yield 'available language' => ['schema:availableLanguage', [
            ['@type' => 'thuecat:Language', '@value' => 'thuecat:German'],
            ['@type' => 'thuecat:Language', '@value' => 'thuecat:English'],
        ]];
        yield 'channel' => ['tourism:channel', [['@id' => 'test:channel-1'], ['@id' => 'test:channel-2']]];
        yield 'aggregate rating' => ['schema:aggregateRating', [
            '@type' => ['schema:AggregateRating', 'schema:Rating'],
            'schema:ratingValue' => ['@type' => 'schema:Number', '@value' => '4.5'],
            'schema:worstRating' => ['@type' => 'schema:Number', '@value' => '1'],
            'schema:ratingCount' => ['@type' => 'schema:Integer', '@value' => '100'],
            'schema:bestRating' => ['@type' => 'schema:Number', '@value' => '5.0'],
        ]];
        yield 'owns' => ['schema:owns', ['@id' => 'test:owned']];
        yield 'parent organization' => ['schema:parentOrganization', ['@id' => 'test:parent']];
        yield 'area served' => ['schema:areaServed', ['@id' => 'test:area']];
        $organisation = [
            '@type' => ['schema:Place', 'schema:Organization'],
            'schema:name' => ['@language' => 'de', '@value' => 'Eine Organisation'],
        ];
        yield 'author' => ['schema:author', $organisation];
        yield 'copyright holder' => ['schema:copyrightHolder', $organisation];
        yield 'source organization' => ['schema:sourceOrganization', $organisation];
    }

    #[DataProvider('knownSkips')]
    #[Test]
    public function knownSkipIsNeitherFetchedNorStoredNorReported(string $property, mixed $value): void
    {
        $bare = new PlaceEntity();
        $bareRow = $this->parsedRow($bare, self::POINT_OF_INTEREST);
        $entity = new PlaceEntity();
        $parserContext = new ParserContext(0);

        $row = $this->parsedRow($entity, [...self::POINT_OF_INTEREST, $property => $value], $parserContext);

        $this->assertSame($bareRow, $row);
        $this->assertSame($bare->getTransients(), $entity->getTransients());
        $this->assertSame([], $entity->getTerms());
        $this->assertSame([], $this->childRowsOf($entity, PlaceFactEntity::TABLE));
        $this->assertSame([], $parserContext->unmappedProperties);
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function unmappedValues(): iterable
    {
        $blankNode = ['schema:name' => ['@language' => 'de', '@value' => 'Etwas Neues']];
        yield 'blank node, repeated' => [[$blankNode, $blankNode, $blankNode], 'blank node'];
        yield 'reference, repeated' => [[['@id' => 'test:target-1'], ['@id' => 'test:target-2']], 'reference'];
        yield 'reference before a blank node' => [[['@id' => 'test:target'], $blankNode], 'reference'];
        yield 'enum value before a blank node' => [[['@type' => 'test:Enumeration', '@value' => 'test:EnumValue'], $blankNode], 'blank node'];
        yield 'empty blank node before a blank node' => [[['@id' => 'genid-test-b1', '@type' => ['test:Thing']], $blankNode], 'blank node'];
    }

    // ThueCat sends a Rating or LocationFeatureSpecification without its value beside the filled ones.
    #[Test]
    public function blankNodeCarryingOnlyItsTypeIsNeverUnmapped(): void
    {
        $entity = new PlaceEntity();
        $parserContext = new ParserContext(0);

        $row = $this->parsedRow($entity, [
            ...self::POINT_OF_INTEREST,
            'test:newThing' => ['@id' => 'genid-test-b1', '@type' => ['test:Thing']],
        ], $parserContext);

        $this->assertSame([], $parserContext->unmappedProperties);
        $this->assertSame($this->parsedRow(new PlaceEntity(), self::POINT_OF_INTEREST), $row);
    }

    #[DataProvider('unmappedValues')]
    #[Test]
    public function unknownPropertyIsReportedOnceWithTheShapeOfItsValueAndNotStored(mixed $value, string $shape): void
    {
        $entity = new PlaceEntity();
        $parserContext = new ParserContext(0);

        $row = $this->parsedRow($entity, [...self::POINT_OF_INTEREST, 'test:newThing' => $value], $parserContext);

        $this->assertSame(['test:newThing' => [
            'table' => 'tx_thuecat_place',
            'remoteId' => 'test:place',
            'property' => 'test:newThing',
            'shape' => $shape,
        ]], $parserContext->unmappedProperties);
        $this->assertSame($this->parsedRow(new PlaceEntity(), self::POINT_OF_INTEREST), $row);
        $this->assertSame([], $this->childRowsOf($entity, PlaceFactEntity::TABLE));
    }

    #[Test]
    public function unknownPropertyOfSeveralPlacesOfOneRootIsReportedOnce(): void
    {
        $parserContext = new ParserContext(0);
        $value = ['@id' => 'test:target'];

        $this->parsedRow(new PlaceEntity(), [...self::POINT_OF_INTEREST, 'test:newThing' => $value], $parserContext);
        $this->parsedRow(new PlaceEntity(), [...self::LODGING, '@id' => 'test:other-place', 'test:newThing' => $value], $parserContext);

        $this->assertSame(['test:newThing'], array_keys($parserContext->unmappedProperties));
        $this->assertSame('test:place', $parserContext->unmappedProperties['test:newThing']['remoteId']);
    }

    #[Test]
    public function amenityFeaturesAndAStarRatingEnumBecomeTermsOfTheirProperty(): void
    {
        $feature = static fn (string $name): array => [
            '@type' => ['schema:PropertyValue', 'schema:LocationFeatureSpecification'],
            'thuecat:featureName' => ['@type' => 'thuecat:LodgingBusinessFeatures', '@value' => $name],
        ];
        $entity = new PlaceEntity();
        $parserContext = new ParserContext(0);

        $this->parsedRow($entity, [
            ...self::LODGING,
            'schema:amenityFeature' => [
                $feature('thuecat:WLAN'),
                [...$feature('thuecat:Restaurant'), 'schema:hoursAvailable' => ['@type' => 'schema:OpeningHoursSpecification']],
            ],
            'schema:starRating' => [
                '@type' => ['schema:Rating'],
                'schema:ratingValue' => ['@type' => 'thuecat:StarRatingValue', '@value' => 'thuecat:FourStar'],
            ],
        ], $parserContext);

        $this->assertSame([
            ['property' => 'schema:amenityFeature', 'value' => 'thuecat:WLAN', 'reference' => false],
            ['property' => 'schema:amenityFeature', 'value' => 'thuecat:Restaurant', 'reference' => false],
            ['property' => 'schema:starRating', 'value' => 'thuecat:FourStar', 'reference' => false],
        ], $entity->getTerms());
        $this->assertSame([], $this->childRowsOf($entity, PlaceFactEntity::TABLE));
        $this->assertSame([], $parserContext->unmappedProperties);
    }

    #[Test]
    public function aNumericStarRatingBecomesAFact(): void
    {
        $entity = new PlaceEntity();
        $parserContext = new ParserContext(0);

        $this->parsedRow($entity, [
            ...self::LODGING,
            'schema:starRating' => [
                '@type' => ['schema:Rating'],
                'schema:ratingValue' => ['@type' => 'schema:Number', '@value' => '3'],
            ],
        ], $parserContext);

        $facts = $this->childRowsOf($entity, PlaceFactEntity::TABLE);
        $this->assertSame(
            [['schema:starRating', '3']],
            array_map(static fn (array $fact): array => [$fact['property'], $fact['value']], $facts)
        );
        $this->assertSame([], $entity->getTerms());
        $this->assertSame([], $parserContext->unmappedProperties);
    }

    #[Test]
    public function enumValuesAndLiteralsAreNeverUnmapped(): void
    {
        $parserContext = new ParserContext(0);

        $this->parsedRow(new PlaceEntity(), [
            ...self::POINT_OF_INTEREST,
            'test:enumProperty' => ['@type' => 'test:Enumeration', '@value' => 'test:EnumValue'],
            'test:text' => ['@language' => 'de', '@value' => 'Ein Text'],
            'test:typedLiteral' => ['@type' => 'schema:Integer', '@value' => '3'],
            'test:quantity' => $this->quantity('3', 'test:Unit'),
        ], $parserContext);

        $this->assertSame([], $parserContext->unmappedProperties);
    }

    #[Test]
    public function numbersTheInlineNodesOfAPropertyPastABareReference(): void
    {
        $entity = new PlaceEntity();
        $unit = ['@type' => ['schema:Accommodation'], 'schema:name' => ['@language' => 'de', '@value' => 'Zimmer']];

        $this->parsedRow($entity, [
            ...self::LODGING,
            'schema:containsPlace' => [$unit, ['@id' => 'test:meeting-room'], $unit, $unit],
        ]);

        $remoteIds = array_column($this->childRowsOf($entity, AccommodationUnitEntity::TABLE), 'remote_id');
        $this->assertSame(
            array_map(static fn (int $ordinal): string => 'test:place' . AccommodationUnitEntity::SEPARATOR . $ordinal, [0, 1, 2]),
            $remoteIds
        );
    }

    #[Test]
    public function numbersItsFactsPastAValueOfAnotherLanguage(): void
    {
        $entity = new PlaceEntity();

        $this->parsedRow($entity, [
            ...self::POINT_OF_INTEREST,
            'schema:slogan' => [
                ['@id' => 'test:slogan'],
                ['@language' => 'en', '@value' => 'Since 1890'],
                ['@language' => 'de', '@value' => 'Seit 1890'],
            ],
            'schema:award' => [
                ['@language' => 'de', '@value' => 'Burg des Jahres'],
                ['@language' => 'de', '@value' => 'Wanderziel'],
            ],
        ]);

        $facts = $this->childRowsOf($entity, PlaceFactEntity::TABLE);
        $this->assertSame(
            [
                'test:place' . PlaceFactEntity::SEPARATOR . '0' => 'Seit 1890',
                'test:place' . PlaceFactEntity::SEPARATOR . '1' => 'Burg des Jahres',
                'test:place' . PlaceFactEntity::SEPARATOR . '2' => 'Wanderziel',
            ],
            array_column($facts, 'value', 'remote_id')
        );
    }

    #[Test]
    public function aLiteralStoredInAColumnIsNoFact(): void
    {
        $entity = new PlaceEntity();

        $this->parsedRow($entity, [
            ...self::LODGING,
            'schema:hasMap' => ['@type' => 'schema:URL', '@value' => 'https://example.com/map'],
            'schema:petsAllowed' => ['@type' => 'schema:Boolean', '@value' => 'true'],
            'thuecat:seatsInside' => ['@type' => 'schema:Integer', '@value' => '40'],
            'schema:checkinTime' => ['@type' => 'schema:Time', '@value' => '14:00:00'],
            'thuecat:distanceFair' => $this->quantity('3', 'thuecat:KMT'),
        ]);

        $this->assertSame([], $this->childRowsOf($entity, PlaceFactEntity::TABLE));
    }

    #[Test]
    public function aNodeReadElsewhereIsNeverUnmapped(): void
    {
        $parserContext = new ParserContext(0);

        $this->parsedRow(new PlaceEntity(), [
            ...self::LODGING,
            'schema:geo' => ['schema:latitude' => ['@value' => '50.9'], 'schema:longitude' => ['@value' => '11.0']],
            'schema:photo' => ['@id' => 'test:photo'],
            'schema:touristType' => ['@id' => 'test:tourist-type'],
            'schema:containsPlace' => ['schema:name' => ['@language' => 'de', '@value' => 'Zimmer']],
            'thuecat:additionalDescriptions' => [
                '@type' => ['schema:TextObject'],
                'schema:text' => ['@language' => 'de', '@value' => 'Text'],
            ],
        ], $parserContext);

        $this->assertSame([], $parserContext->unmappedProperties);
    }

    // DEFENSIVE: not observed upstream.
    #[Test]
    public function writesTheFacetOfASingleTypeThatIsNoList(): void
    {
        $row = $this->parsedRow(new PlaceEntity(), ['@id' => 'test:place', '@type' => 'schema:FoodEstablishment']);

        $this->assertSame(PlaceFacet::Gastronomy->bit(), $row['facets']);
    }
}
