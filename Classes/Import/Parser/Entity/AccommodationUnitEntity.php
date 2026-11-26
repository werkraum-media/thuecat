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

/**
 * A unit described inline under schema:containsPlace. Its amenities are vocabulary terms.
 */
class AccommodationUnitEntity extends AbstractPlaceChildEntity
{
    public const TABLE = 'tx_thuecat_accommodation_unit';

    public const string SEPARATOR = '::unit::';

    protected const array LOCALISED = [
        'title' => 'schema:name',
        'description' => 'schema:description',
        'floor_level' => 'schema:floorLevel',
    ];

    protected string $title = '';

    protected string $description = '';

    protected string $floor_level = '';

    protected int $number_of_rooms = 0;

    protected int $number_of_bedrooms = 0;

    protected string $floor_size = '';

    // Tri-state: "true", "false", or empty when upstream says nothing.
    protected string $bookable = '';

    protected string $pets_allowed = '';

    protected function configureColumns(array $node, string $language, array $translationLanguages): void
    {
        $this->number_of_rooms = (int)$this->extractValue($node['schema:numberOfRooms'] ?? null, $language);
        $this->number_of_bedrooms = (int)$this->extractValue($node['schema:numberOfBedrooms'] ?? null, $language);
        $floorSize = $this->nodesOf($node['schema:floorSize'] ?? null)[0] ?? [];
        $this->floor_size = $this->extractValue($floorSize['schema:value'] ?? null, $language);
        $this->bookable = $this->extractValue($node['thuecat:bookable'] ?? null, $language);
        $this->pets_allowed = $this->extractValue($node['schema:petsAllowed'] ?? null, $language);
        foreach ($this->nodesOf($node['schema:amenityFeature'] ?? null) as $feature) {
            $this->recordChildTerms($feature, 'thuecat:featureName', 'amenities');
        }
    }
}
