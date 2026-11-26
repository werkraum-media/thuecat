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
use WerkraumMedia\ThueCat\Tests\Functional\AbstractBackendTestCase;

final class PlaceFormTest extends AbstractBackendTestCase
{
    private const int MUSEUM = 4901;

    // Lodging, gastronomy and meeting venue.
    private const int CONFERENCE_HOTEL = 4902;

    private const int CHARGING_STATION = 4903;

    private const int PLAYGROUND = 4904;

    private const int CAMPGROUND = 4905;

    private const array ATTRACTION_FIELDS = ['is_ruin', 'open_air_museum', 'public_access'];

    private const array GASTRONOMY_FIELDS = [
        'seats_inside',
        'seats_outside',
        'has_drive_through_service',
        'beer_garden',
        'catering',
        'delivery_service',
        'hot_cuisine_throughout',
        'late_kitchen',
        'self_service',
        'take_away',
        'accepts_reservations',
    ];

    private const array LODGING_FIELDS = [
        'checkin_time',
        'checkout_time',
        'number_of_rooms',
        'single_rooms',
        'double_rooms',
        'twin_rooms',
        'three_bed_rooms',
        'suites',
        'accommodation_units_inline',
    ];

    private const array CHARGING_FIELDS = [
        'charging_in_operation',
        'number_of_charging_points',
        'charging_rated_power',
        'charging_commissioning_date',
        'third_party_source',
        'third_party_id',
        'charging_points_inline',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Backend/PlaceForm.csv');
    }

    #[Test]
    public function facetsAreReadOnly(): void
    {
        $column = $this->compileEditFormColumns('tx_thuecat_place', self::MUSEUM)['facets'] ?? null;
        $this->assertIsArray($column);
        $config = $column['config'] ?? null;
        $this->assertIsArray($config);

        $this->assertTrue($config['readOnly'] ?? false);
    }

    /**
     * @return iterable<string, array{int, string, bool}>
     */
    public static function facetFields(): iterable
    {
        foreach (self::ATTRACTION_FIELDS as $field) {
            yield 'museum shows ' . $field => [self::MUSEUM, $field, true];
            yield 'conference hotel hides ' . $field => [self::CONFERENCE_HOTEL, $field, false];
        }

        foreach ([...self::GASTRONOMY_FIELDS, ...self::LODGING_FIELDS] as $field) {
            yield 'museum hides ' . $field => [self::MUSEUM, $field, false];
            yield 'conference hotel shows ' . $field => [self::CONFERENCE_HOTEL, $field, true];
        }
    }

    /**
     * @return iterable<string, array{int, string, bool}>
     */
    public static function chargingFields(): iterable
    {
        foreach (self::CHARGING_FIELDS as $field) {
            yield 'charging station shows ' . $field => [self::CHARGING_STATION, $field, true];
            yield 'playground hides ' . $field => [self::PLAYGROUND, $field, false];
        }
    }

    /**
     * @return iterable<string, array{int, string, bool}>
     */
    public static function pitchFields(): iterable
    {
        yield 'filled pitch count' => [self::CAMPGROUND, 'pitches_tents', true];
        yield 'empty pitch count of a campground' => [self::CAMPGROUND, 'pitches_motorhomes', false];
        yield 'pitch count of a playground' => [self::PLAYGROUND, 'pitches_tents', false];
    }

    #[Test]
    #[DataProvider('facetFields')]
    #[DataProvider('chargingFields')]
    #[DataProvider('pitchFields')]
    public function fieldIsShownByItsDisplayRule(int $uid, string $field, bool $shown): void
    {
        $this->assertSame($shown, array_key_exists($field, $this->compileEditFormColumns('tx_thuecat_place', $uid)));
    }
}
