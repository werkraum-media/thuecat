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

class ParkingEntity extends AbstractPlaceChildEntity
{
    public const TABLE = 'tx_thuecat_parking';

    public const string SEPARATOR = '::parking::';

    protected const array LOCALISED = [
        'title' => 'schema:name',
        'description' => 'schema:description',
    ];

    protected string $title = '';

    protected string $description = '';

    protected string $entry_height = '';

    protected function configureColumns(array $node, string $language, array $translationLanguages): void
    {
        $height = $this->nodesOf($node['thuecat:entryHeight'] ?? null)[0] ?? [];
        $this->entry_height = $this->extractValue($height['schema:value'] ?? null, $language);
        $this->buildOpeningHourSpecifications($node, $this->remote_id);
        $this->buildInlineChildren($node, $this->remote_id, ['thuecat:numberOfParkingSpace' => ParkingSpaceEntity::class], $language, $translationLanguages);
    }
}
