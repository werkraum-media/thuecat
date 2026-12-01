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

namespace WerkraumMedia\ThueCat\Tests\Functional\Backend;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFunctionalTestCase;

final class PlaceTcaTest extends AbstractFunctionalTestCase
{
    private const array INPUT = ['type' => 'input'];

    private const array TEXT = ['type' => 'text'];

    private const array NUMBER = ['type' => 'number'];

    private const array DECIMAL = ['type' => 'number', 'format' => 'decimal'];

    private const array DATE = ['type' => 'datetime', 'format' => 'date'];

    private const array TRI_STATE = ['type' => 'select'];

    private const array FILE = ['type' => 'file'];

    private const array CATEGORY = ['type' => 'category'];

    private const array RELATION_LIST = ['type' => 'select', 'renderType' => 'selectMultipleSideBySide'];

    private const array RELATION_SINGLE = ['type' => 'select', 'renderType' => 'selectSingle'];

    /**
     * @var array<string, array<string, array<string, mixed>>>
     */
    private const array COLUMNS = [
        'tx_thuecat_place' => [
            'remote_id' => self::INPUT,
            'title' => self::INPUT,
            'description' => self::TEXT,
            'slug' => ['type' => 'slug'],
            'facets' => ['type' => 'check'],
            'latitude' => self::INPUT,
            'longitude' => self::INPUT,
            'elevation' => self::INPUT,
            'url' => self::INPUT,
            'has_map' => self::INPUT,
            'tour_booking_page' => self::INPUT,
            'smoking_allowed' => self::TRI_STATE,
            'pets_allowed' => self::TRI_STATE,
            'is_accessible_for_free' => self::TRI_STATE,
            'public_access' => self::TRI_STATE,
            'is_ruin' => self::TRI_STATE,
            'open_air_museum' => self::TRI_STATE,
            'bookable' => self::TRI_STATE,
            'has_drive_through_service' => self::TRI_STATE,
            'beer_garden' => self::TRI_STATE,
            'catering' => self::TRI_STATE,
            'delivery_service' => self::TRI_STATE,
            'hot_cuisine_throughout' => self::TRI_STATE,
            'late_kitchen' => self::TRI_STATE,
            'self_service' => self::TRI_STATE,
            'take_away' => self::TRI_STATE,
            'accepts_reservations' => self::TRI_STATE,
            'maximum_attendee_capacity' => self::NUMBER,
            'number_of_rooms' => self::NUMBER,
            'single_rooms' => self::NUMBER,
            'double_rooms' => self::NUMBER,
            'twin_rooms' => self::NUMBER,
            'three_bed_rooms' => self::NUMBER,
            'suites' => self::NUMBER,
            'seats_inside' => self::NUMBER,
            'seats_outside' => self::NUMBER,
            'pitches_tents' => self::NUMBER,
            'pitches_motorhomes' => self::NUMBER,
            'pitches_caravans_or_motorhomes' => self::NUMBER,
            'checkin_time' => self::INPUT,
            'checkout_time' => self::INPUT,
            'distance_city_center' => self::NUMBER,
            'distance_freeway' => self::NUMBER,
            'distance_ice_station' => self::NUMBER,
            'distance_airport' => self::NUMBER,
            'distance_fair' => self::NUMBER,
            'charging_in_operation' => self::TRI_STATE,
            'number_of_charging_points' => self::NUMBER,
            'charging_rated_power' => self::DECIMAL,
            'charging_commissioning_date' => self::DATE,
            'third_party_source' => self::INPUT,
            'third_party_id' => self::INPUT,
            'terms' => [
                'type' => 'select',
                'foreign_table' => 'tx_thuecat_vocabulary_term',
                'MM' => 'tx_thuecat_place_term_mm',
            ],
            'hosts_events' => [
                'type' => 'select',
                'foreign_table' => 'tx_events_domain_model_event',
                'MM' => 'tx_thuecat_place_hosts_events_mm',
            ],
            'town' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_town'],
            'contained_in_organisation' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_organisation'],
            'contained_in_place' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_place'],
            'contained_in_trail' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_trail'],
            'managed_by' => self::RELATION_SINGLE + ['foreign_table' => 'tx_thuecat_organisation'],
            'managed_by_place' => self::RELATION_SINGLE + ['foreign_table' => 'tx_thuecat_place'],
            'operated_by' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_organisation'],
            'operated_by_place' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_place'],
            'parking_facility_near_by' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_place'],
            'objects_near_by' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_place'],
            'managed_objects' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_place'],
            'departments' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_place'],
            'geo_touches_trail' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_trail'],
            'geo_touches_place' => self::RELATION_LIST + ['foreign_table' => 'tx_thuecat_place'],
            'meeting_rooms' => [
                'type' => 'select',
                'foreign_table' => 'tx_thuecat_meeting_room',
                'MM' => 'tx_thuecat_place_meeting_rooms_mm',
            ],
            'main_image' => self::FILE,
            'media_files' => self::FILE,
            'editorial_images' => self::FILE,
            'categories' => self::CATEGORY,
            'keywords' => self::CATEGORY,
            'address_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_address'],
            'opening_hours_inline' => self::CHILD_OF_ANY + [
                'foreign_table' => 'tx_thuecat_opening_hours',
                'foreign_match_fields' => ['specification_type' => 'regular'],
            ],
            'special_opening_hours_inline' => self::CHILD_OF_ANY + [
                'foreign_table' => 'tx_thuecat_opening_hours',
                'foreign_match_fields' => ['specification_type' => 'special'],
            ],
            'public_transport_distances_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_public_transport_distance'],
            'offers_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_offer'],
            'parking_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_parking'],
            'parking_spaces_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_parking_space'],
            'accommodation_units_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_accommodation_unit'],
            'charging_points_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_charging_point'],
            'certifications_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_certification'],
            'additional_descriptions_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_additional_description'],
            'facts_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_place_fact'],
        ],
        'tx_thuecat_vocabulary_term' => [
            'remote_id' => self::INPUT,
            'property' => self::INPUT,
            'title' => self::INPUT,
        ],
        'tx_thuecat_place_fact' => [
            'remote_id' => self::INPUT,
            'property' => self::INPUT,
            'value' => self::TEXT,
            'value_number' => self::DECIMAL,
            'unit' => self::INPUT,
            'datatype' => self::INPUT,
        ],
        'tx_thuecat_public_transport_distance' => [
            'remote_id' => self::INPUT,
            'means_of_transport' => self::INPUT,
            'distance' => self::DECIMAL,
            'unit_code' => self::INPUT,
        ],
        'tx_thuecat_offer' => [
            'remote_id' => self::INPUT,
            'title' => self::INPUT,
            'description' => self::TEXT,
            'offer_type' => self::INPUT,
            'availability' => self::INPUT,
            'url' => self::INPUT,
            'price_specifications_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_price_specification'],
        ],
        'tx_thuecat_price_specification' => [
            'remote_id' => self::INPUT,
            'title' => self::INPUT,
            'description' => self::TEXT,
            'price' => self::DECIMAL,
            'currency' => self::INPUT,
            'calculation_rule' => self::INPUT,
            'price_type' => self::INPUT,
            'valid_from' => self::DATE,
            'valid_through' => self::DATE,
        ],
        'tx_thuecat_parking' => [
            'remote_id' => self::INPUT,
            'title' => self::INPUT,
            'description' => self::TEXT,
            'entry_height' => self::DECIMAL,
            'opening_hours_inline' => self::CHILD_OF_ANY + [
                'foreign_table' => 'tx_thuecat_opening_hours',
                'foreign_match_fields' => ['specification_type' => 'regular'],
            ],
            'special_opening_hours_inline' => self::CHILD_OF_ANY + [
                'foreign_table' => 'tx_thuecat_opening_hours',
                'foreign_match_fields' => ['specification_type' => 'special'],
            ],
            'parking_spaces_inline' => self::CHILD_OF_ANY + ['foreign_table' => 'tx_thuecat_parking_space'],
        ],
        'tx_thuecat_parking_space' => [
            'remote_id' => self::INPUT,
            'spaces' => self::NUMBER,
            'vehicle_type' => ['type' => 'select', 'foreign_table' => 'tx_thuecat_vocabulary_term'],
        ],
        'tx_thuecat_charging_point' => [
            'remote_id' => self::INPUT,
            'plug_type' => self::INPUT,
            'power' => self::DECIMAL,
            'evse_id' => self::INPUT,
            'public_key' => self::TEXT,
        ],
        'tx_thuecat_accommodation_unit' => [
            'remote_id' => self::INPUT,
            'title' => self::INPUT,
            'description' => self::TEXT,
            'number_of_rooms' => self::NUMBER,
            'number_of_bedrooms' => self::NUMBER,
            'floor_size' => self::DECIMAL,
            'floor_level' => self::INPUT,
            'bookable' => self::TRI_STATE,
            'pets_allowed' => self::TRI_STATE,
            'amenities' => [
                'type' => 'select',
                'foreign_table' => 'tx_thuecat_vocabulary_term',
                'MM' => 'tx_thuecat_accommodation_unit_term_mm',
            ],
        ],
        'tx_thuecat_certification' => [
            'remote_id' => self::INPUT,
            'title' => self::INPUT,
            'description' => self::TEXT,
            'url' => self::INPUT,
            'identifier' => self::INPUT,
            'valid_from' => self::DATE,
            'expires' => self::DATE,
            'audit_date' => self::DATE,
        ],
        'tx_thuecat_additional_description' => [
            'remote_id' => self::INPUT,
            'description_type' => self::INPUT,
            'text' => self::TEXT,
        ],
    ];

    // Generic children may hang below any record, so the parent's table is stored beside its uid.
    private const array CHILD_OF_ANY = [
        'type' => 'inline',
        'foreign_field' => 'parentid',
        'foreign_table_field' => 'parenttable',
    ];

    /**
     * @return iterable<string, array{string, string, array<string, mixed>}>
     */
    public static function columns(): iterable
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $field => $expectedConfig) {
                yield $table . '.' . $field => [$table, $field, $expectedConfig];
            }
        }
    }

    /**
     * @param array<string, mixed> $expectedConfig
     */
    #[Test]
    #[DataProvider('columns')]
    public function columnIsConfigured(string $table, string $field, array $expectedConfig): void
    {
        $column = $this->getTcaOfColumn($table, $field);
        $config = $column['config'] ?? null;
        $this->assertIsArray($config, $table . '.' . $field);

        $actualConfig = array_intersect_key($config, $expectedConfig);
        ksort($expectedConfig);
        ksort($actualConfig);
        $this->assertSame($expectedConfig, $actualConfig, $table . '.' . $field);
        $this->assertStringStartsWith('LLL:EXT:thuecat/', is_string($column['label'] ?? null) ? $column['label'] : '', $table . '.' . $field);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function triStateColumns(): iterable
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $field => $expectedConfig) {
                if ($expectedConfig === self::TRI_STATE) {
                    yield $table . '.' . $field => [$table, $field];
                }
            }
        }
    }

    #[Test]
    #[DataProvider('triStateColumns')]
    public function booleanKeepsNotDeliveredApartFromNo(string $table, string $field): void
    {
        $config = $this->getTcaOfColumn($table, $field)['config'] ?? null;
        $this->assertIsArray($config);
        $items = $config['items'] ?? null;
        $this->assertIsArray($items);

        $this->assertSame(
            ['', 'true', 'false'],
            array_map(static fn (mixed $item): mixed => is_array($item) ? $item['value'] ?? null : null, $items)
        );
    }

    #[Test]
    public function termRelationLeavesThePropertyToTheTerm(): void
    {
        $columns = $this->getConnectionPool()
            ->getConnectionForTable('tx_thuecat_place_term_mm')
            ->createSchemaManager()
            ->listTableColumns('tx_thuecat_place_term_mm')
        ;

        $this->assertArrayNotHasKey('fieldname', $columns);
    }
}
