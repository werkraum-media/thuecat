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
 * The spaces of a place or of its parking facility for one vehicle type. The vehicle type is a vocabulary term.
 */
class ParkingSpaceEntity extends AbstractPlaceChildEntity
{
    public const TABLE = 'tx_thuecat_parking_space';

    public const string SEPARATOR = '::space::';

    protected int $spaces = 0;

    protected function configureColumns(array $node, string $language, array $translationLanguages): void
    {
        $this->spaces = (int)$this->extractValue($node['schema:value'] ?? null, $language);
        $this->recordChildTerms($node, 'schema:unitText', 'vehicle_type');
    }
}
