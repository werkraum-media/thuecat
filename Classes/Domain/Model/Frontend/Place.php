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

namespace WerkraumMedia\ThueCat\Domain\Model\Frontend;

use DateTime;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;
use WerkraumMedia\Events\Domain\Model\Event;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\OpeningHours\MergedByWeekday;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\OpeningHours\PerDayTable;
use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;
use WerkraumMedia\ThueCat\Service\OpeningHoursFormatter;

/**
 * Every ThueCat place, whatever its kind. Facets decide which sections a
 * template renders; terms and facts carry what has no column.
 */
class Place extends Base
{
    public const TEMPLATE_VARIABLE_NAME = 'place';

    protected int $facets = 0;

    protected string $latitude = '';

    protected string $longitude = '';

    protected string $elevation = '';

    protected string $url = '';

    protected string $hasMap = '';

    protected string $tourBookingPage = '';

    protected string $checkinTime = '';

    protected string $checkoutTime = '';

    protected string $thirdPartySource = '';

    protected string $thirdPartyId = '';

    protected string $smokingAllowed = '';

    protected string $petsAllowed = '';

    protected string $isAccessibleForFree = '';

    protected string $publicAccess = '';

    protected string $isRuin = '';

    protected string $openAirMuseum = '';

    protected string $bookable = '';

    protected string $hasDriveThroughService = '';

    protected string $beerGarden = '';

    protected string $catering = '';

    protected string $deliveryService = '';

    protected string $hotCuisineThroughout = '';

    protected string $lateKitchen = '';

    protected string $selfService = '';

    protected string $takeAway = '';

    protected string $acceptsReservations = '';

    protected string $chargingInOperation = '';

    protected int $maximumAttendeeCapacity = 0;

    protected int $numberOfRooms = 0;

    protected int $singleRooms = 0;

    protected int $doubleRooms = 0;

    protected int $twinRooms = 0;

    protected int $threeBedRooms = 0;

    protected int $suites = 0;

    protected int $seatsInside = 0;

    protected int $seatsOutside = 0;

    protected int $pitchesTents = 0;

    protected int $pitchesMotorhomes = 0;

    protected int $pitchesCaravansOrMotorhomes = 0;

    protected int $numberOfChargingPoints = 0;

    protected int $distanceCityCenter = 0;

    protected int $distanceFreeway = 0;

    protected int $distanceIceStation = 0;

    protected int $distanceAirport = 0;

    protected int $distanceFair = 0;

    protected float $chargingRatedPower = 0.0;

    protected ?DateTime $chargingCommissioningDate = null;

    protected ?Organisation $managedBy = null;

    protected ?Place $managedByPlace = null;

    /**
     * @var ObjectStorage<VocabularyTerm>
     */
    protected ObjectStorage $terms;

    /**
     * @var ObjectStorage<Event>
     */
    protected ObjectStorage $hostsEvents;

    /**
     * @var ObjectStorage<Town>
     */
    protected ObjectStorage $towns;

    /**
     * @var ObjectStorage<Organisation>
     */
    protected ObjectStorage $containedInOrganisation;

    /**
     * @var ObjectStorage<Place>
     */
    protected ObjectStorage $containedInPlace;

    /**
     * @var ObjectStorage<Trail>
     */
    protected ObjectStorage $containedInTrail;

    /**
     * @var ObjectStorage<Organisation>
     */
    protected ObjectStorage $operatedBy;

    /**
     * @var ObjectStorage<Place>
     */
    protected ObjectStorage $operatedByPlace;

    /**
     * @var ObjectStorage<Place>
     */
    protected ObjectStorage $parkingFacilityNearBy;

    /**
     * @var ObjectStorage<Place>
     */
    protected ObjectStorage $objectsNearBy;

    /**
     * @var ObjectStorage<Place>
     */
    protected ObjectStorage $managedObjects;

    /**
     * @var ObjectStorage<Place>
     */
    protected ObjectStorage $departments;

    /**
     * @var ObjectStorage<Trail>
     */
    protected ObjectStorage $geoTouchesTrail;

    /**
     * @var ObjectStorage<Place>
     */
    protected ObjectStorage $geoTouchesPlace;

    /**
     * @var ObjectStorage<MeetingRoom>
     */
    protected ObjectStorage $meetingRooms;

    /**
     * @var ObjectStorage<FileReference>
     */
    protected ObjectStorage $editorialImages;

    /**
     * @var ObjectStorage<Category>
     */
    protected ObjectStorage $categories;

    /**
     * @var ObjectStorage<Address>
     */
    protected ObjectStorage $addressInline;

    /**
     * @var ObjectStorage<OpeningHourSpecification>
     */
    protected ObjectStorage $openingHoursInline;

    /**
     * @var ObjectStorage<OpeningHourSpecification>
     */
    protected ObjectStorage $specialOpeningHoursInline;

    /**
     * @var ObjectStorage<PublicTransportDistance>
     */
    protected ObjectStorage $publicTransportDistancesInline;

    /**
     * @var ObjectStorage<Offer>
     */
    protected ObjectStorage $offersInline;

    /**
     * @var ObjectStorage<Parking>
     */
    protected ObjectStorage $parkingInline;

    /**
     * @var ObjectStorage<ParkingSpace>
     */
    protected ObjectStorage $parkingSpacesInline;

    /**
     * @var ObjectStorage<AccommodationUnit>
     */
    protected ObjectStorage $accommodationUnitsInline;

    /**
     * @var ObjectStorage<ChargingPoint>
     */
    protected ObjectStorage $chargingPointsInline;

    /**
     * @var ObjectStorage<Certification>
     */
    protected ObjectStorage $certificationsInline;

    /**
     * @var ObjectStorage<AdditionalDescription>
     */
    protected ObjectStorage $additionalDescriptionsInline;

    /**
     * @var ObjectStorage<PlaceFact>
     */
    protected ObjectStorage $factsInline;

    public function initializeObject(): void
    {
        parent::initializeObject();
        $this->terms = new ObjectStorage();
        $this->hostsEvents = new ObjectStorage();
        $this->towns = new ObjectStorage();
        $this->containedInOrganisation = new ObjectStorage();
        $this->containedInPlace = new ObjectStorage();
        $this->containedInTrail = new ObjectStorage();
        $this->operatedBy = new ObjectStorage();
        $this->operatedByPlace = new ObjectStorage();
        $this->parkingFacilityNearBy = new ObjectStorage();
        $this->objectsNearBy = new ObjectStorage();
        $this->managedObjects = new ObjectStorage();
        $this->departments = new ObjectStorage();
        $this->geoTouchesTrail = new ObjectStorage();
        $this->geoTouchesPlace = new ObjectStorage();
        $this->meetingRooms = new ObjectStorage();
        $this->editorialImages = new ObjectStorage();
        $this->categories = new ObjectStorage();
        $this->addressInline = new ObjectStorage();
        $this->openingHoursInline = new ObjectStorage();
        $this->specialOpeningHoursInline = new ObjectStorage();
        $this->publicTransportDistancesInline = new ObjectStorage();
        $this->offersInline = new ObjectStorage();
        $this->parkingInline = new ObjectStorage();
        $this->parkingSpacesInline = new ObjectStorage();
        $this->accommodationUnitsInline = new ObjectStorage();
        $this->chargingPointsInline = new ObjectStorage();
        $this->certificationsInline = new ObjectStorage();
        $this->additionalDescriptionsInline = new ObjectStorage();
        $this->factsInline = new ObjectStorage();
    }

    public function getLatitude(): string
    {
        return $this->latitude;
    }

    public function getLongitude(): string
    {
        return $this->longitude;
    }

    public function getElevation(): string
    {
        return $this->elevation;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getHasMap(): string
    {
        return $this->hasMap;
    }

    public function getTourBookingPage(): string
    {
        return $this->tourBookingPage;
    }

    public function getCheckinTime(): string
    {
        return $this->checkinTime;
    }

    public function getCheckoutTime(): string
    {
        return $this->checkoutTime;
    }

    public function getThirdPartySource(): string
    {
        return $this->thirdPartySource;
    }

    public function getThirdPartyId(): string
    {
        return $this->thirdPartyId;
    }

    public function getSmokingAllowed(): string
    {
        return $this->smokingAllowed;
    }

    public function getPetsAllowed(): string
    {
        return $this->petsAllowed;
    }

    public function getIsAccessibleForFree(): string
    {
        return $this->isAccessibleForFree;
    }

    public function getPublicAccess(): string
    {
        return $this->publicAccess;
    }

    public function getIsRuin(): string
    {
        return $this->isRuin;
    }

    public function getOpenAirMuseum(): string
    {
        return $this->openAirMuseum;
    }

    public function getBookable(): string
    {
        return $this->bookable;
    }

    public function getHasDriveThroughService(): string
    {
        return $this->hasDriveThroughService;
    }

    public function getBeerGarden(): string
    {
        return $this->beerGarden;
    }

    public function getCatering(): string
    {
        return $this->catering;
    }

    public function getDeliveryService(): string
    {
        return $this->deliveryService;
    }

    public function getHotCuisineThroughout(): string
    {
        return $this->hotCuisineThroughout;
    }

    public function getLateKitchen(): string
    {
        return $this->lateKitchen;
    }

    public function getSelfService(): string
    {
        return $this->selfService;
    }

    public function getTakeAway(): string
    {
        return $this->takeAway;
    }

    public function getAcceptsReservations(): string
    {
        return $this->acceptsReservations;
    }

    public function getChargingInOperation(): string
    {
        return $this->chargingInOperation;
    }

    public function getMaximumAttendeeCapacity(): int
    {
        return $this->maximumAttendeeCapacity;
    }

    public function getNumberOfRooms(): int
    {
        return $this->numberOfRooms;
    }

    public function getSingleRooms(): int
    {
        return $this->singleRooms;
    }

    public function getDoubleRooms(): int
    {
        return $this->doubleRooms;
    }

    public function getTwinRooms(): int
    {
        return $this->twinRooms;
    }

    public function getThreeBedRooms(): int
    {
        return $this->threeBedRooms;
    }

    public function getSuites(): int
    {
        return $this->suites;
    }

    public function getSeatsInside(): int
    {
        return $this->seatsInside;
    }

    public function getSeatsOutside(): int
    {
        return $this->seatsOutside;
    }

    public function getPitchesTents(): int
    {
        return $this->pitchesTents;
    }

    public function getPitchesMotorhomes(): int
    {
        return $this->pitchesMotorhomes;
    }

    public function getPitchesCaravansOrMotorhomes(): int
    {
        return $this->pitchesCaravansOrMotorhomes;
    }

    public function getNumberOfChargingPoints(): int
    {
        return $this->numberOfChargingPoints;
    }

    public function getDistanceCityCenter(): int
    {
        return $this->distanceCityCenter;
    }

    public function getDistanceFreeway(): int
    {
        return $this->distanceFreeway;
    }

    public function getDistanceIceStation(): int
    {
        return $this->distanceIceStation;
    }

    public function getDistanceAirport(): int
    {
        return $this->distanceAirport;
    }

    public function getDistanceFair(): int
    {
        return $this->distanceFair;
    }

    public function getChargingRatedPower(): float
    {
        return $this->chargingRatedPower;
    }

    public function getChargingCommissioningDate(): ?DateTime
    {
        return $this->chargingCommissioningDate;
    }

    public function getManagedBy(): ?Organisation
    {
        return $this->managedBy;
    }

    public function getManagedByPlace(): ?Place
    {
        return $this->managedByPlace;
    }

    /**
     * @return ObjectStorage<VocabularyTerm>
     */
    public function getTerms(): ObjectStorage
    {
        return $this->terms;
    }

    /**
     * @return ObjectStorage<Event>
     */
    public function getHostsEvents(): ObjectStorage
    {
        return $this->hostsEvents;
    }

    /**
     * @return ObjectStorage<Town>
     */
    public function getTowns(): ObjectStorage
    {
        return $this->towns;
    }

    /**
     * @return ObjectStorage<Organisation>
     */
    public function getContainedInOrganisation(): ObjectStorage
    {
        return $this->containedInOrganisation;
    }

    /**
     * @return ObjectStorage<Place>
     */
    public function getContainedInPlace(): ObjectStorage
    {
        return $this->containedInPlace;
    }

    /**
     * @return ObjectStorage<Trail>
     */
    public function getContainedInTrail(): ObjectStorage
    {
        return $this->containedInTrail;
    }

    /**
     * @return ObjectStorage<Organisation>
     */
    public function getOperatedBy(): ObjectStorage
    {
        return $this->operatedBy;
    }

    /**
     * @return ObjectStorage<Place>
     */
    public function getOperatedByPlace(): ObjectStorage
    {
        return $this->operatedByPlace;
    }

    /**
     * @return ObjectStorage<Place>
     */
    public function getParkingFacilityNearBy(): ObjectStorage
    {
        return $this->parkingFacilityNearBy;
    }

    /**
     * @return ObjectStorage<Place>
     */
    public function getObjectsNearBy(): ObjectStorage
    {
        return $this->objectsNearBy;
    }

    /**
     * @return ObjectStorage<Place>
     */
    public function getManagedObjects(): ObjectStorage
    {
        return $this->managedObjects;
    }

    /**
     * @return ObjectStorage<Place>
     */
    public function getDepartments(): ObjectStorage
    {
        return $this->departments;
    }

    /**
     * @return ObjectStorage<Trail>
     */
    public function getGeoTouchesTrail(): ObjectStorage
    {
        return $this->geoTouchesTrail;
    }

    /**
     * @return ObjectStorage<Place>
     */
    public function getGeoTouchesPlace(): ObjectStorage
    {
        return $this->geoTouchesPlace;
    }

    /**
     * @return ObjectStorage<MeetingRoom>
     */
    public function getMeetingRooms(): ObjectStorage
    {
        return $this->meetingRooms;
    }

    /**
     * @return ObjectStorage<FileReference>
     */
    public function getEditorialImages(): ObjectStorage
    {
        return $this->editorialImages;
    }

    /**
     * @return ObjectStorage<Category>
     */
    public function getCategories(): ObjectStorage
    {
        return $this->categories;
    }

    /**
     * @return ObjectStorage<Address>
     */
    public function getAddressInline(): ObjectStorage
    {
        return $this->addressInline;
    }

    /**
     * @return ObjectStorage<OpeningHourSpecification>
     */
    public function getOpeningHoursInline(): ObjectStorage
    {
        return $this->openingHoursInline;
    }

    /**
     * @return ObjectStorage<OpeningHourSpecification>
     */
    public function getSpecialOpeningHoursInline(): ObjectStorage
    {
        return $this->specialOpeningHoursInline;
    }

    /**
     * @return ObjectStorage<PublicTransportDistance>
     */
    public function getPublicTransportDistancesInline(): ObjectStorage
    {
        return $this->publicTransportDistancesInline;
    }

    /**
     * @return ObjectStorage<Offer>
     */
    public function getOffersInline(): ObjectStorage
    {
        return $this->offersInline;
    }

    /**
     * @return ObjectStorage<Parking>
     */
    public function getParkingInline(): ObjectStorage
    {
        return $this->parkingInline;
    }

    /**
     * @return ObjectStorage<ParkingSpace>
     */
    public function getParkingSpacesInline(): ObjectStorage
    {
        return $this->parkingSpacesInline;
    }

    /**
     * @return ObjectStorage<AccommodationUnit>
     */
    public function getAccommodationUnitsInline(): ObjectStorage
    {
        return $this->accommodationUnitsInline;
    }

    /**
     * @return ObjectStorage<ChargingPoint>
     */
    public function getChargingPointsInline(): ObjectStorage
    {
        return $this->chargingPointsInline;
    }

    /**
     * @return ObjectStorage<Certification>
     */
    public function getCertificationsInline(): ObjectStorage
    {
        return $this->certificationsInline;
    }

    /**
     * @return ObjectStorage<AdditionalDescription>
     */
    public function getAdditionalDescriptionsInline(): ObjectStorage
    {
        return $this->additionalDescriptionsInline;
    }

    /**
     * @return ObjectStorage<PlaceFact>
     */
    public function getFactsInline(): ObjectStorage
    {
        return $this->factsInline;
    }

    /**
     * Terms keyed by the property they were delivered under, each group in upstream order.
     *
     * @return array<string, list<VocabularyTerm>>
     */
    public function getTermGroups(): array
    {
        $groups = [];
        foreach ($this->terms as $term) {
            $groups[$term->getProperty()][] = $term;
        }

        return $groups;
    }

    /**
     * Not `getFacets()`: Extbase types the `facets` property by its getter, and an array getter leaves the bitmask 0.
     *
     * @return list<PlaceFacet>
     */
    public function getFacetMembers(): array
    {
        return array_values(array_filter(
            PlaceFacet::cases(),
            $this->hasFacet(...)
        ));
    }

    public function isTouristAttraction(): bool
    {
        return $this->hasFacet(PlaceFacet::TouristAttraction);
    }

    public function isGastronomy(): bool
    {
        return $this->hasFacet(PlaceFacet::Gastronomy);
    }

    public function isLodging(): bool
    {
        return $this->hasFacet(PlaceFacet::Lodging);
    }

    public function isShopping(): bool
    {
        return $this->hasFacet(PlaceFacet::Shopping);
    }

    public function isMeetingVenue(): bool
    {
        return $this->hasFacet(PlaceFacet::MeetingVenue);
    }

    protected function hasFacet(PlaceFacet $facet): bool
    {
        return ($this->facets & $facet->bit()) !== 0;
    }

    /** The first address, for the common single-address case. */
    public function getFirstAddress(): ?Address
    {
        foreach ($this->addressInline as $address) {
            return $address;
        }

        return null;
    }

    /**
     * Regular opening hours grouped into periods, weekdays Monday-first, each
     * day carrying all its time periods, open-now resolved.
     */
    public function getPerDayTable(): PerDayTable
    {
        return GeneralUtility::makeInstance(OpeningHoursFormatter::class)
            ->buildPerDayTable($this->openingHoursInline)
        ;
    }

    public function getSpecialPerDayTable(): PerDayTable
    {
        return GeneralUtility::makeInstance(OpeningHoursFormatter::class)
            ->buildPerDayTable($this->specialOpeningHoursInline)
        ;
    }

    /**
     * Regular opening hours with weekdays of identical hours collapsed into one
     * group, public holidays kept separate.
     */
    public function getMergedByWeekday(): MergedByWeekday
    {
        return GeneralUtility::makeInstance(OpeningHoursFormatter::class)
            ->buildMergedByWeekday($this->openingHoursInline)
        ;
    }

    public function getSpecialMergedByWeekday(): MergedByWeekday
    {
        return GeneralUtility::makeInstance(OpeningHoursFormatter::class)
            ->buildMergedByWeekday($this->specialOpeningHoursInline)
        ;
    }

    /**
     * The plural reads naturally in templates; the singular getter must exist
     * as well, or Extbase types the property after a list getter.
     *
     * @return ObjectStorage<Place>
     */
    public function getParkingFacilitiesNearBy(): ObjectStorage
    {
        return $this->parkingFacilityNearBy;
    }

    /**
     * @return list<Place>
     */
    public function getParkingFacilitiesNearBySortedByAlphabet(): array
    {
        $facilities = $this->parkingFacilityNearBy->toArray();
        usort($facilities, static fn (Place $a, Place $b): int => $a->getTitle() <=> $b->getTitle());

        return $facilities;
    }

    /**
     * Delivered distances only, keyed by destination.
     *
     * @return array<string, array{value: float|int, unit: 'km'|'m'}>
     */
    public function getDistances(): array
    {
        $distances = [];
        foreach ([
            'airport' => $this->distanceAirport,
            'cityCenter' => $this->distanceCityCenter,
            'fair' => $this->distanceFair,
            'freeway' => $this->distanceFreeway,
            'iceStation' => $this->distanceIceStation,
        ] as $destination => $metres) {
            if ($metres === 0) {
                continue;
            }

            $distances[$destination] = $metres >= 1000
                ? ['value' => $metres / 1000.0, 'unit' => 'km']
                : ['value' => $metres, 'unit' => 'm'];
        }

        return $distances;
    }

    /**
     * @return list<MeetingRoom>
     */
    public function getMeetingRoomTable(): array
    {
        // Rooms the venue names keep their venue position, so they count as seen before the walk starts.
        $seen = [];
        foreach ($this->meetingRooms as $room) {
            $seen[(int)$room->getUid()] = true;
        }

        $table = [];
        foreach ($this->meetingRooms as $room) {
            $table[] = $room;
            $this->appendRoomsReachedOnlyThrough($room, $table, $seen);
        }

        return $table;
    }

    /**
     * @param list<MeetingRoom> $table
     * @param array<int, true> $seen
     */
    protected function appendRoomsReachedOnlyThrough(MeetingRoom $room, array &$table, array &$seen): void
    {
        foreach ($room->getContainedRooms() as $containedRoom) {
            $uid = (int)$containedRoom->getUid();
            if (isset($seen[$uid])) {
                continue;
            }

            $seen[$uid] = true;
            $table[] = $containedRoom;
            $this->appendRoomsReachedOnlyThrough($containedRoom, $table, $seen);
        }
    }
}
