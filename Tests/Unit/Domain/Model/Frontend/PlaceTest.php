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

namespace WerkraumMedia\ThueCat\Tests\Unit\Domain\Model\Frontend;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\MeetingRoom;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Place;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\VocabularyTerm;
use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;

final class PlaceTest extends TestCase
{
    #[Test]
    public function groupsTermsByPropertyInStoredOrder(): void
    {
        $terms = new ObjectStorage();
        foreach ([
            ['schema:paymentAccepted', 'EC-Karte'],
            ['schema:servesCuisine', 'Thüringer Küche'],
            ['schema:paymentAccepted', 'Barzahlung'],
        ] as [$property, $title]) {
            $term = new VocabularyTerm();
            $term->_setProperty('property', $property);
            $term->_setProperty('title', $title);
            $terms->attach($term);
        }

        $subject = new Place();
        $subject->_setProperty('terms', $terms);

        $titles = array_map(
            static fn (array $group): array => array_map(
                static fn (VocabularyTerm $term): string => $term->getTitle(),
                $group
            ),
            $subject->getTermGroups()
        );

        $this->assertSame([
            'schema:paymentAccepted' => ['EC-Karte', 'Barzahlung'],
            'schema:servesCuisine' => ['Thüringer Küche'],
        ], $titles);
    }

    #[Test]
    public function returnsNoTermGroupsWithoutTerms(): void
    {
        $subject = new Place();
        $subject->initializeObject();

        $this->assertSame([], $subject->getTermGroups());
    }

    /**
     * @return iterable<string, array{PlaceFacet, string}>
     */
    public static function facetHelpers(): iterable
    {
        yield 'tourist attraction' => [PlaceFacet::TouristAttraction, 'isTouristAttraction'];
        yield 'gastronomy' => [PlaceFacet::Gastronomy, 'isGastronomy'];
        yield 'lodging' => [PlaceFacet::Lodging, 'isLodging'];
        yield 'shopping' => [PlaceFacet::Shopping, 'isShopping'];
        yield 'meeting venue' => [PlaceFacet::MeetingVenue, 'isMeetingVenue'];
    }

    #[Test]
    #[DataProvider('facetHelpers')]
    public function answersEveryFacetHelperByItsOwnBitOnly(PlaceFacet $facet, string $helper): void
    {
        $subject = new Place();
        $subject->_setProperty('facets', $facet->bit());

        $answers = [];
        foreach (self::facetHelpers() as [, $otherHelper]) {
            $answers[$otherHelper] = $subject->{$otherHelper}();
        }

        $this->assertSame([$helper], array_keys(array_filter($answers)));
    }

    #[Test]
    public function returnsEveryFacetItCarries(): void
    {
        $subject = new Place();
        $subject->_setProperty(
            'facets',
            PlaceFacet::Gastronomy->bit() | PlaceFacet::Lodging->bit() | PlaceFacet::MeetingVenue->bit()
        );

        $this->assertSame(
            [PlaceFacet::Gastronomy, PlaceFacet::Lodging, PlaceFacet::MeetingVenue],
            $subject->getFacetMembers()
        );
    }

    #[Test]
    public function returnsNoFacetForAPlainPlace(): void
    {
        $this->assertSame([], new Place()->getFacetMembers());
    }

    #[Test]
    public function returnsParkingFacilitiesNearBySorted(): void
    {
        /** @var ObjectStorage<Place> $facilities */
        $facilities = new ObjectStorage();
        foreach ([
            'P+R Anlage Zoopark',
            'Parkhaus Domplatz',
            '007 Parking',
            'Parkplatz Forum 4',
            'Parkplatz Forum 2/3',
            'Parkplatz Forum 1',
            'Parkplatz Forum 2',
        ] as $title) {
            $facility = new Place();
            $facility->_setProperty('title', $title);
            $facilities->attach($facility);
        }

        $subject = new Place();
        $subject->_setProperty('parkingFacilityNearBy', $facilities);

        $this->assertSame(
            [
                '007 Parking',
                'P+R Anlage Zoopark',
                'Parkhaus Domplatz',
                'Parkplatz Forum 1',
                'Parkplatz Forum 2',
                'Parkplatz Forum 2/3',
                'Parkplatz Forum 4',
            ],
            array_map(
                static fn (Place $facility): string => $facility->getTitle(),
                $subject->getParkingFacilitiesNearBySortedByAlphabet()
            )
        );
        $this->assertSame($facilities, $subject->getParkingFacilitiesNearBy());
    }

    #[Test]
    public function returnsDeliveredDistancesInKilometresFromOneKilometreOn(): void
    {
        $subject = new Place();
        $subject->_setProperty('distanceAirport', 12500);
        $subject->_setProperty('distanceCityCenter', 800);
        $subject->_setProperty('distanceFair', 1000);
        $subject->_setProperty('distanceFreeway', 0);
        $subject->_setProperty('distanceIceStation', 999);

        $this->assertSame([
            'airport' => ['value' => 12.5, 'unit' => 'km'],
            'cityCenter' => ['value' => 800, 'unit' => 'm'],
            'fair' => ['value' => 1.0, 'unit' => 'km'],
            'iceStation' => ['value' => 999, 'unit' => 'm'],
        ], $subject->getDistances());
    }

    /**
     * @return iterable<string, array{list<int>, array<int, list<int>>, list<int>}>
     */
    public static function meetingRoomTables(): iterable
    {
        yield 'venue without rooms' => [[], [], []];
        yield 'venue order' => [[3, 1, 2], [], [3, 1, 2]];
        yield 'combined room named by the venue too keeps the venue order' => [[1, 3, 2], [1 => [2]], [1, 3, 2]];
        yield 'room reached only through another room follows it' => [[1, 3], [1 => [2]], [1, 2, 3]];
        yield 'depth first' => [[1, 4], [1 => [2], 2 => [3]], [1, 2, 3, 4]];
        yield 'room reached through two rooms is listed after the first' => [[1, 2], [1 => [3], 2 => [3]], [1, 3, 2]];
        yield 'rooms naming each other' => [[1], [1 => [2], 2 => [1]], [1, 2]];
        yield 'a room seen before does not end the walk' => [[1, 2], [1 => [2, 3]], [1, 3, 2]];
    }

    /**
     * @param list<int> $venueRoomUids
     * @param array<int, list<int>> $containedRoomUids
     * @param list<int> $expectedUids
     */
    #[Test]
    #[DataProvider('meetingRoomTables')]
    public function listsEveryMeetingRoomOnce(array $venueRoomUids, array $containedRoomUids, array $expectedUids): void
    {
        $roomUids = array_unique([...$venueRoomUids, ...array_keys($containedRoomUids), ...array_merge([], ...$containedRoomUids)]);
        $rooms = [];
        foreach ($roomUids as $uid) {
            $rooms[$uid] = new MeetingRoom();
            $rooms[$uid]->_setProperty('uid', $uid);
            $rooms[$uid]->_setProperty('containedRooms', new ObjectStorage());
        }

        foreach ($containedRoomUids as $uid => $containedUids) {
            foreach ($containedUids as $containedUid) {
                $rooms[$uid]->getContainedRooms()->attach($rooms[$containedUid]);
            }
        }

        $venueRooms = new ObjectStorage();
        foreach ($venueRoomUids as $uid) {
            $venueRooms->attach($rooms[$uid]);
        }

        $subject = new Place();
        $subject->_setProperty('meetingRooms', $venueRooms);

        $this->assertSame($expectedUids, array_map(static fn (MeetingRoom $room): ?int => $room->getUid(), $subject->getMeetingRoomTable()));
    }
}
