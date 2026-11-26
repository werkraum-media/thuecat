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

use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\PropertyValueReader;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;

/**
 * Inline child of a charging station: one row per plug the station lists under
 * its "Stecker" property. The plug node's @id is a blank node, so the row is
 * identified by its station's remote_id and its position.
 */
class ChargingPointEntity extends AbstractEntity
{
    public const TABLE = 'tx_thuecat_charging_point';

    public const SEPARATOR = '::plug::';

    protected const FIELDS = [
        'plug_type' => 'Steckertyp',
        'power' => 'Nennleistung Stecker',
        'evse_id' => 'EVSE-ID',
        'public_key' => 'Public Key',
    ];

    protected string $remote_id = '';

    protected string $plug_type = '';

    protected string $power = '';

    protected string $evse_id = '';

    protected string $public_key = '';

    /**
     * @param array<string, mixed> $node
     */
    public function configure(array $node, string $language, string $parentRemoteId, int $ordinal): void
    {
        $this->remote_id = $parentRemoteId . self::SEPARATOR . $ordinal;

        $properties = new PropertyValueReader()->byName($node['schema:additionalProperty'] ?? null);
        foreach (self::FIELDS as $field => $name) {
            $this->$field = $this->extractValue($properties[$name]['schema:value'] ?? null, $language);
        }
    }

    public function parse(array $node, string $language, ParserContext $parserContext, array $translationLanguages = []): void
    {
    }

    public function handlesTypes(): array
    {
        return [];
    }
}
