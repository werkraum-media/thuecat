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

namespace WerkraumMedia\ThueCat\Import\Parser\Entity;

use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Places\Support\PlaceCategoryMapper;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\PropertyValueReader;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;
use WerkraumMedia\ThueCat\Import\Reconciliation\FieldMechanism;

/**
 * Every place kind: points of interest, lodging and gastronomy, infrastructure,
 * and any schema:Place no other entity claims. What a place is used as is
 * written as facets from its @type, never as a table or record type.
 */
class PlaceEntity extends AbstractEntity implements TopLevelEntityInterface, DecliningEntityInterface
{
    public const TABLE = 'tx_thuecat_place';

    // hosts_events is left out: an event matched to the place earlier stays matched.
    public const RECONCILED_FIELDS = [
        'title' => FieldMechanism::Scalar,
        'description' => FieldMechanism::Scalar,
        'facets' => FieldMechanism::Scalar,
        'latitude' => FieldMechanism::Scalar,
        'longitude' => FieldMechanism::Scalar,
        'elevation' => FieldMechanism::Scalar,
        'url' => FieldMechanism::Scalar,
        'has_map' => FieldMechanism::Scalar,
        'tour_booking_page' => FieldMechanism::Scalar,
        'smoking_allowed' => FieldMechanism::Scalar,
        'pets_allowed' => FieldMechanism::Scalar,
        'is_accessible_for_free' => FieldMechanism::Scalar,
        'public_access' => FieldMechanism::Scalar,
        'is_ruin' => FieldMechanism::Scalar,
        'open_air_museum' => FieldMechanism::Scalar,
        'bookable' => FieldMechanism::Scalar,
        'has_drive_through_service' => FieldMechanism::Scalar,
        'beer_garden' => FieldMechanism::Scalar,
        'catering' => FieldMechanism::Scalar,
        'delivery_service' => FieldMechanism::Scalar,
        'hot_cuisine_throughout' => FieldMechanism::Scalar,
        'late_kitchen' => FieldMechanism::Scalar,
        'self_service' => FieldMechanism::Scalar,
        'take_away' => FieldMechanism::Scalar,
        'accepts_reservations' => FieldMechanism::Scalar,
        'maximum_attendee_capacity' => FieldMechanism::Scalar,
        'number_of_rooms' => FieldMechanism::Scalar,
        'single_rooms' => FieldMechanism::Scalar,
        'double_rooms' => FieldMechanism::Scalar,
        'twin_rooms' => FieldMechanism::Scalar,
        'three_bed_rooms' => FieldMechanism::Scalar,
        'suites' => FieldMechanism::Scalar,
        'seats_inside' => FieldMechanism::Scalar,
        'seats_outside' => FieldMechanism::Scalar,
        'pitches_tents' => FieldMechanism::Scalar,
        'pitches_motorhomes' => FieldMechanism::Scalar,
        'pitches_caravans_or_motorhomes' => FieldMechanism::Scalar,
        'checkin_time' => FieldMechanism::Scalar,
        'checkout_time' => FieldMechanism::Scalar,
        'distance_city_center' => FieldMechanism::Scalar,
        'distance_freeway' => FieldMechanism::Scalar,
        'distance_ice_station' => FieldMechanism::Scalar,
        'distance_airport' => FieldMechanism::Scalar,
        'distance_fair' => FieldMechanism::Scalar,
        'charging_in_operation' => FieldMechanism::Scalar,
        'number_of_charging_points' => FieldMechanism::Scalar,
        'charging_rated_power' => FieldMechanism::Scalar,
        'charging_commissioning_date' => FieldMechanism::Scalar,
        'third_party_source' => FieldMechanism::Scalar,
        'third_party_id' => FieldMechanism::Scalar,
        'town' => FieldMechanism::ReferenceWrite,
        'contained_in_organisation' => FieldMechanism::ReferenceWrite,
        'contained_in_place' => FieldMechanism::ReferenceWrite,
        'contained_in_trail' => FieldMechanism::ReferenceWrite,
        'managed_by' => FieldMechanism::ReferenceWrite,
        'managed_by_place' => FieldMechanism::ReferenceWrite,
        'operated_by' => FieldMechanism::ReferenceWrite,
        'operated_by_place' => FieldMechanism::ReferenceWrite,
        'parking_facility_near_by' => FieldMechanism::ReferenceWrite,
        'objects_near_by' => FieldMechanism::ReferenceWrite,
        'managed_objects' => FieldMechanism::ReferenceWrite,
        'departments' => FieldMechanism::ReferenceWrite,
        'geo_touches_trail' => FieldMechanism::ReferenceWrite,
        'geo_touches_place' => FieldMechanism::ReferenceWrite,
        'meeting_rooms' => FieldMechanism::ReferenceWrite,
        'terms' => FieldMechanism::RelationReplace,
        'categories' => FieldMechanism::RelationReplace,
        'keywords' => FieldMechanism::RelationReplace,
        'address_inline' => FieldMechanism::ExplicitDelete,
        'opening_hours_inline' => FieldMechanism::ExplicitDelete,
        'special_opening_hours_inline' => FieldMechanism::ExplicitDelete,
        'public_transport_distances_inline' => FieldMechanism::ExplicitDelete,
        'offers_inline' => FieldMechanism::ExplicitDelete,
        'parking_inline' => FieldMechanism::ExplicitDelete,
        'parking_spaces_inline' => FieldMechanism::ExplicitDelete,
        'accommodation_units_inline' => FieldMechanism::ExplicitDelete,
        'charging_points_inline' => FieldMechanism::ExplicitDelete,
        'certifications_inline' => FieldMechanism::ExplicitDelete,
        'additional_descriptions_inline' => FieldMechanism::ExplicitDelete,
        'facts_inline' => FieldMechanism::ExplicitDelete,
        'main_image' => FieldMechanism::ExplicitDelete,
        'media_files' => FieldMechanism::ExplicitDelete,
    ];

    public const MEDIA_FIELDS = [
        'photo' => 'main_image',
        'image' => 'media_files',
    ];

    public const HOSTED_EVENTS_BUCKET = 'hostedEvents';

    public const ROOMS_BUCKET = 'meetingRooms';

    public const MANAGED_BY_BUCKET = 'placeManagedBy';

    public const OPERATED_BY_BUCKET = 'operatedBy';

    // Upstream property => transient bucket.
    protected const REFERENCES = [
        'schema:containedInPlace' => 'containedInPlace',
        'thuecat:contentResponsible' => self::MANAGED_BY_BUCKET,
        'thuecat:managedBy' => self::OPERATED_BY_BUCKET,
        'thuecat:parkingFacilityNearBy' => 'parkingFacilityNearBy',
        'thuecat:objectsNearBy' => 'objectsNearBy',
        'thuecat:managedObjects' => 'managedObjects',
        'schema:department' => 'department',
        'schema:geoTouches' => 'geoTouches',
        'schema:event' => self::HOSTED_EVENTS_BUCKET,
    ];

    protected const URLS = [
        'url' => 'schema:url',
        'has_map' => 'schema:hasMap',
        'tour_booking_page' => 'schema:tourBookingPage',
    ];

    // Tri-state: "true", "false", or empty when upstream says nothing.
    protected const BOOLEANS = [
        'smoking_allowed' => 'schema:smokingAllowed',
        'pets_allowed' => 'schema:petsAllowed',
        'is_accessible_for_free' => 'schema:isAccessibleForFree',
        'public_access' => 'schema:publicAccess',
        'is_ruin' => 'thuecat:isRuin',
        'open_air_museum' => 'thuecat:openAirMuseum',
        'bookable' => 'thuecat:bookable',
        'has_drive_through_service' => 'schema:hasDriveThroughService',
        'beer_garden' => 'thuecat:beerGarden',
        'catering' => 'thuecat:catering',
        'delivery_service' => 'thuecat:deliveryService',
        'hot_cuisine_throughout' => 'thuecat:hotCuisineThroughout',
        'late_kitchen' => 'thuecat:lateKitchen',
        'self_service' => 'thuecat:selfService',
        'take_away' => 'thuecat:takeAway',
        'accepts_reservations' => 'schema:acceptsReservations',
    ];

    protected const CAPACITIES = [
        'maximum_attendee_capacity' => 'schema:maximumAttendeeCapacity',
        'number_of_rooms' => 'schema:numberOfRooms',
        'single_rooms' => 'thuecat:singleRoomsInHouse',
        'double_rooms' => 'thuecat:doubleRoomsInHouse',
        'twin_rooms' => 'thuecat:twinRoomsInHouse',
        'three_bed_rooms' => 'thuecat:threeRoomsInHouse',
        'suites' => 'thuecat:suitenInHouse',
        'seats_inside' => 'thuecat:seatsInside',
        'seats_outside' => 'thuecat:seatsOutside',
        'pitches_tents' => 'thuecat:numberOfPitchesTents',
        'pitches_motorhomes' => 'thuecat:numberOfPitchesMotorhomes',
        'pitches_caravans_or_motorhomes' => 'thuecat:numberOfPitchesCaravansOrMotorhomes',
    ];

    protected const TIMES = [
        'checkin_time' => 'schema:checkinTime',
        'checkout_time' => 'schema:checkoutTime',
    ];

    protected const DISTANCES = [
        'distance_city_center' => 'thuecat:distanceCityCenter',
        'distance_freeway' => 'thuecat:distanceFreeway',
        'distance_ice_station' => 'thuecat:distanceICECStation',
        'distance_airport' => 'thuecat:distanceAirport',
        'distance_fair' => 'thuecat:distanceFair',
    ];

    // schema:additionalProperty is read on these types only; their names are known.
    protected const CHARGING_STATION_TYPES = [
        'thuecat:ElectricCarChargingStation',
        'thuecat:EbikeChargingStation',
    ];

    // Transient bucket => property. Their targets are persons, kept by name only.
    public const NAME_FACT_BUCKETS = [
        'whoWasHere' => 'thuecat:whoWasHere',
        'architect' => 'thuecat:architect',
    ];

    // Each inline node becomes a child row; bare references are records of their own.
    protected const CHILD_CLASSES = [
        'thuecat:distanceToPublicTransport' => PublicTransportDistanceEntity::class,
        'schema:makesOffer' => PlaceOfferEntity::class,
        'thuecat:parkingFacility' => ParkingEntity::class,
        'thuecat:numberOfParkingSpace' => ParkingSpaceEntity::class,
        'schema:containsPlace' => AccommodationUnitEntity::class,
        'schema:hasCertification' => CertificationEntity::class,
        'thuecat:additionalDescriptions' => AdditionalDescriptionEntity::class,
    ];

    // Their targets are vocabulary, published as resources rather than as ontology classes.
    protected const TERM_REFERENCE_PROPERTIES = ['schema:touristType'];

    // Dropped silently, each with the reason it is.
    public const KNOWN_SKIPPED = [
        'rdfs:label' => 'mirrors schema:name',
        'dcterms:title' => 'mirrors schema:name',
        'dcterms:description' => 'mirrors schema:description',
        'dcterms:identifier' => 'mirrors schema:identifier',
        'tourism:channel' => 'publication channel of the ThueCat system',
        'schema:availableLanguage' => 'languages of the ThueCat record, not of the place',
        'thuecat:accessibilitySpecification' => 'accessibility specifications are not imported',
        'thuecat:winterActivityCondition' => 'live condition',
        'thuecat:operatingCondition' => 'live condition',
        'thuecat:webcam' => 'live condition',
        'schema:subjectOf' => 'reference not followed',
        'schema:availableService' => 'reference not followed',
        'schema:audience' => 'reference not followed',
        'schema:logo' => 'reference not followed',
        'thuecat:containedInSkiResort' => 'ski resorts are no relation target',
        'schema:aggregateRating' => 'third-party review score, stale between imports',
        'schema:owns' => 'reference not followed',
        'schema:parentOrganization' => 'reference not followed',
        'schema:areaServed' => 'reference not followed',
        'schema:author' => 'publisher of the ThueCat record, not of the place',
        'schema:copyrightHolder' => 'publisher of the ThueCat record, not of the place',
        'schema:sourceOrganization' => 'publisher of the ThueCat record, not of the place',
    ];

    // A value may come wrapped in a node naming what it is; the wrapper's property names the term or fact.
    protected const VALUE_WRAPPERS = ['schema:value', 'thuecat:featureName', 'schema:ratingValue'];

    // Read outside the column, child and reference maps.
    protected const OTHER_MAPPED_PROPERTIES = [
        'schema:geo',
        'schema:photo',
        'schema:image',
        'schema:keywords',
    ];

    // Read by a column or a child, so their literals are no facts.
    protected const COLUMN_PROPERTIES = [
        'schema:name',
        'schema:description',
        'schema:additionalProperty',
        'schema:identifier',
        'schema:address',
        'schema:openingHoursSpecification',
        'schema:specialOpeningHoursSpecification',
    ];

    // A prefix and a local name: no slashes, so URLs and times stay literals.
    protected const CURIE_PATTERN = '/^[a-z]+:[A-Za-z][A-Za-z0-9_-]*$/';

    // schema:Place sits on nearly every node, so every other entity must outrank this one.
    protected int $priority = 0;

    protected string $remote_id = '';

    protected string $title = '';

    protected string $description = '';

    // Written on every run, so a place that loses a facet's type loses the facet.
    protected int $facets = 0;

    // Coordinates keep the source's full precision.
    protected string $latitude = '';

    protected string $longitude = '';

    protected string $elevation = '';

    protected string $url = '';

    protected string $has_map = '';

    protected string $tour_booking_page = '';

    protected string $smoking_allowed = '';

    protected string $pets_allowed = '';

    protected string $is_accessible_for_free = '';

    protected string $public_access = '';

    protected string $is_ruin = '';

    protected string $open_air_museum = '';

    protected string $bookable = '';

    protected string $has_drive_through_service = '';

    protected string $beer_garden = '';

    protected string $catering = '';

    protected string $delivery_service = '';

    protected string $hot_cuisine_throughout = '';

    protected string $late_kitchen = '';

    protected string $self_service = '';

    protected string $take_away = '';

    protected string $accepts_reservations = '';

    protected int $maximum_attendee_capacity = 0;

    protected int $number_of_rooms = 0;

    protected int $single_rooms = 0;

    protected int $double_rooms = 0;

    protected int $twin_rooms = 0;

    protected int $three_bed_rooms = 0;

    protected int $suites = 0;

    protected int $seats_inside = 0;

    protected int $seats_outside = 0;

    protected int $pitches_tents = 0;

    protected int $pitches_motorhomes = 0;

    protected int $pitches_caravans_or_motorhomes = 0;

    protected string $checkin_time = '';

    protected string $checkout_time = '';

    protected int $distance_city_center = 0;

    protected int $distance_freeway = 0;

    protected int $distance_ice_station = 0;

    protected int $distance_airport = 0;

    protected int $distance_fair = 0;

    protected string $charging_in_operation = '';

    protected int $number_of_charging_points = 0;

    protected string $charging_rated_power = '';

    protected string $charging_commissioning_date = '';

    protected string $third_party_source = '';

    protected string $third_party_id = '';

    /**
     * @param array<string, mixed> $node
     * @param array<string, int> $translationLanguages
     */
    public function parse(array $node, string $language, ParserContext $parserContext, array $translationLanguages = []): void
    {
        $this->remote_id = $this->getRemoteId($node);
        $types = array_values(array_filter((array)($node['@type'] ?? []), is_string(...)));
        $this->facets = PlaceFacet::maskForTypes($types);
        $this->reportUnmappedProperties($node, $types, $parserContext);
        $this->extractGeo($node['schema:geo'] ?? null, $language);
        $this->recordMediaTransient($node['schema:photo'] ?? null, $node['schema:image'] ?? null, null);

        foreach (self::URLS as $field => $property) {
            $this->$field = implode("\n", $this->extractUrls($node[$property] ?? null, $language));
        }

        foreach ([...self::BOOLEANS, ...self::TIMES] as $field => $property) {
            $this->$field = $this->extractValue($node[$property] ?? null, $language);
        }

        foreach (self::CAPACITIES as $field => $property) {
            $this->$field = $this->extractCapacity($node[$property] ?? null, $language);
        }

        foreach (self::DISTANCES as $field => $property) {
            $this->$field = $this->normalisedQuantity($node, $this->remote_id, $property, $parserContext);
        }

        if (array_intersect(self::CHARGING_STATION_TYPES, $types) !== []) {
            $this->extractChargingStation($node, $language);
        }

        $localisedFields = [
            'title' => 'schema:name',
            'description' => 'schema:description',
        ];
        foreach ($localisedFields as $field => $jsonldName) {
            $this->$field = $this->extractValue($node[$jsonldName] ?? null, $language);
        }

        foreach ($translationLanguages as $code => $sysLanguageUid) {
            foreach ($localisedFields as $field => $jsonldName) {
                $value = $this->extractValue($node[$jsonldName] ?? null, $code);
                $this->recordTranslation($field, $value, $sysLanguageUid);
            }
        }

        $this->buildAddress($node, $this->remote_id, $language, $translationLanguages);
        $this->buildOpeningHourSpecifications($node, $this->remote_id);
        $this->buildInlineChildren($node, $this->remote_id, self::CHILD_CLASSES, $language, $translationLanguages);
        $this->recordTerms($node);
        $this->buildFacts($node, $language, $translationLanguages);
        foreach (self::NAME_FACT_BUCKETS as $bucket => $property) {
            $this->recordTransient($bucket, $node[$property] ?? null);
        }

        foreach (self::REFERENCES as $property => $bucket) {
            $this->recordTransient($bucket, $node[$property] ?? null);
        }

        // Inline nodes are accommodation units; references relate meeting rooms only.
        $this->recordTransient(self::ROOMS_BUCKET, $this->bareReferencesOnly($node['schema:containsPlace'] ?? null));

        $this->applyCategoryMapper(new PlaceCategoryMapper(), $node);
        $this->recordKeywords($node);
    }

    /**
     * A language-tagged value pairs with the value at the same position in each translation language. A value
     * without a default-language counterpart has nothing to translate and is dropped.
     *
     * @param array<string, mixed> $node
     * @param array<string, int> $translationLanguages
     */
    protected function buildFacts(array $node, string $language, array $translationLanguages): void
    {
        $consumed = [
            ...self::COLUMN_PROPERTIES,
            ...array_keys(self::CHILD_CLASSES),
            ...array_keys(self::KNOWN_SKIPPED),
            ...self::URLS,
            ...self::BOOLEANS,
            ...self::CAPACITIES,
            ...self::TIMES,
            ...self::DISTANCES,
        ];
        $ordinal = 0;
        foreach ($node as $property => $values) {
            if (in_array($property, $consumed, true)) {
                continue;
            }

            $taggedByLanguage = [];
            $translatable = [];
            foreach ($this->nodesOf($values) as $value) {
                $literal = $this->unwrapped($value);
                if (!is_array($literal) || !is_string($literal['@value'] ?? null)) {
                    continue;
                }

                $tag = $literal['@language'] ?? null;
                if (is_string($tag)) {
                    $taggedByLanguage[$tag][] = $literal['@value'];
                    if ($tag !== $language) {
                        continue;
                    }
                } elseif (isset($literal['@type']) && preg_match(self::CURIE_PATTERN, $literal['@value']) === 1) {
                    continue;
                }

                $fact = new PlaceFactEntity();
                $fact->configure(
                    $this->remote_id,
                    $ordinal++,
                    $property,
                    $literal['@value'],
                    $this->extractValue($value['schema:unitCode'] ?? null, $language),
                    is_string($literal['@type'] ?? null) ? $literal['@type'] : ''
                );
                if (is_string($tag)) {
                    $translatable[count($taggedByLanguage[$tag]) - 1] = $fact;
                }

                $this->children[] = $fact;
            }

            foreach ($translatable as $position => $fact) {
                foreach ($translationLanguages as $code => $sysLanguageUid) {
                    $fact->translate($taggedByLanguage[$code][$position] ?? '', $sysLanguageUid);
                }
            }
        }
    }

    /**
     * Enum values and literals become terms and facts, so only nodes and references can be unmapped.
     *
     * @param array<string, mixed> $node
     * @param list<string> $types
     */
    protected function reportUnmappedProperties(array $node, array $types, ParserContext $parserContext): void
    {
        $mapped = [
            ...self::COLUMN_PROPERTIES,
            ...array_keys(self::CHILD_CLASSES),
            ...array_keys(self::KNOWN_SKIPPED),
            ...array_keys(self::REFERENCES),
            ...self::NAME_FACT_BUCKETS,
            ...self::TERM_REFERENCE_PROPERTIES,
            ...self::OTHER_MAPPED_PROPERTIES,
            ...self::URLS,
            ...self::BOOLEANS,
            ...self::CAPACITIES,
            ...self::TIMES,
            ...self::DISTANCES,
        ];
        if (array_intersect(self::CHARGING_STATION_TYPES, $types) === []) {
            $mapped = array_diff($mapped, ['schema:additionalProperty']);
        }

        foreach ($node as $property => $values) {
            if (in_array($property, $mapped, true) || isset($parserContext->unmappedProperties[$property])) {
                continue;
            }

            foreach ($this->nodesOf($values) as $value) {
                $literal = $this->unwrapped($value);
                if (is_array($literal) && is_string($literal['@value'] ?? null)) {
                    continue;
                }

                if (isset($value['@type']) && array_diff(array_keys($value), ['@id', '@type']) === []) {
                    continue;
                }

                $parserContext->unmappedProperties[$property] = [
                    'table' => self::TABLE,
                    'remoteId' => $this->remote_id,
                    'property' => $property,
                    'shape' => array_keys($value) === ['@id'] ? 'reference' : 'blank node',
                ];
                break;
            }
        }
    }

    /**
     * @param array<string, mixed> $value
     */
    protected function unwrapped(array $value): mixed
    {
        foreach (self::VALUE_WRAPPERS as $wrapper) {
            if (isset($value[$wrapper])) {
                return $value[$wrapper];
            }
        }

        return $value;
    }

    /**
     * Any property may carry enum values, known or not, so none is named: a typed literal whose value is a CURIE is
     * an enum value wherever it appears.
     *
     * @param array<string, mixed> $node
     */
    protected function recordTerms(array $node): void
    {
        foreach ($node as $property => $values) {
            if (isset(self::KNOWN_SKIPPED[$property])) {
                continue;
            }

            foreach ($this->nodesOf($values) as $value) {
                $reference = $value['@id'] ?? null;
                if (in_array($property, self::TERM_REFERENCE_PROPERTIES, true) && is_string($reference)) {
                    $this->_terms[] = ['property' => $property, 'value' => $reference, 'reference' => true];
                    continue;
                }

                $literal = $this->unwrapped($value);
                if (!is_array($literal) || !isset($literal['@type'])) {
                    continue;
                }

                $curie = $literal['@value'] ?? null;
                if (!is_string($curie) || preg_match(self::CURIE_PATTERN, $curie) !== 1) {
                    continue;
                }

                $this->_terms[] = ['property' => $property, 'value' => $curie, 'reference' => false];
            }
        }
    }

    /**
     * @param array<string, mixed> $node
     */
    protected function extractChargingStation(array $node, string $language): void
    {
        $reader = new PropertyValueReader();
        $properties = $reader->byName($node['schema:additionalProperty'] ?? null);
        $value = fn (string $name): string => $this->extractValue($properties[$name]['schema:value'] ?? null, $language);

        $this->charging_in_operation = $value('In Betrieb');
        $this->number_of_charging_points = (int)$value('Anzahl Ladepunkte');
        $this->charging_rated_power = $value('Nennleistung Ladeeinrichtung [kW]');
        $this->charging_commissioning_date = $value('Inbetriebnahmedatum');

        foreach ($this->nodesOf($properties['Stecker']['schema:value'] ?? null) as $ordinal => $plug) {
            $child = new ChargingPointEntity();
            $child->configure($plug, $language, $this->remote_id, $ordinal);
            $this->children[] = $child;
        }

        $identifiers = $reader->byName($node['schema:identifier'] ?? null);
        $this->third_party_source = $this->extractValue($identifiers['thirdparty_source']['schema:value'] ?? null, $language);
        $this->third_party_id = $this->extractValue($identifiers['thirdparty_reference_id']['schema:value'] ?? null, $language);
    }

    /**
     * A column holds one count, so the first of several wins. A count may come
     * wrapped in a QuantitativeValue without unit.
     */
    protected function extractCapacity(mixed $value, string $language): int
    {
        $first = $this->nodesOf($value)[0] ?? [];

        return (int)$this->extractValue($first['schema:value'] ?? $first, $language);
    }

    /**
     * An area sends its outline as a geo node of its own, without coordinates.
     */
    protected function extractGeo(mixed $value, string $language): void
    {
        foreach ($this->nodesOf($value) as $geoNode) {
            if (!isset($geoNode['schema:latitude'], $geoNode['schema:longitude'])) {
                continue;
            }

            $this->latitude = $this->extractValue($geoNode['schema:latitude'], $language);
            $this->longitude = $this->extractValue($geoNode['schema:longitude'], $language);
            $this->elevation = $this->extractValue($geoNode['schema:elevation'] ?? null, $language);

            return;
        }
    }

    public function handlesTypes(): array
    {
        return [
            'ttgds:PointOfInterest',
            'ttgds:OtherInfraStructure',
            'ttgds:FoodEstablishmentLodgingBusiness',
            'schema:Place',
        ];
    }

    // Towns are the only destinations related; regions, ski resorts and waters are no places.
    public function declinesTypes(): array
    {
        return ['ttgds:Destination'];
    }

    public static function anchorScope(): string
    {
        return 'thuecat';
    }
}
