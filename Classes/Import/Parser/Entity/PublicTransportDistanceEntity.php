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

class PublicTransportDistanceEntity extends AbstractPlaceChildEntity
{
    public const TABLE = 'tx_thuecat_public_transport_distance';

    public const string SEPARATOR = '::transport::';

    protected string $means_of_transport = '';

    protected string $distance = '';

    protected string $unit_code = '';

    protected function configureColumns(array $node, string $language, array $translationLanguages): void
    {
        $this->means_of_transport = $this->joinedValues($node['thuecat:meansOfTransport'] ?? null, ',');
        $this->distance = $this->extractValue($node['schema:value'] ?? null, $language);
        $this->unit_code = $this->extractValue($node['schema:unitCode'] ?? null, $language);
    }
}
