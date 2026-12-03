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

class PlaceOfferEntity extends AbstractPlaceChildEntity
{
    public const TABLE = 'tx_thuecat_offer';

    public const string SEPARATOR = '::offer::';

    protected const array LOCALISED = [
        'title' => 'schema:name',
        'description' => 'schema:description',
    ];

    protected string $title = '';

    protected string $description = '';

    protected string $offer_type = '';

    protected string $availability = '';

    protected string $url = '';

    protected function configureColumns(array $node, string $language, array $translationLanguages): void
    {
        $this->offer_type = $this->joinedValues($node['thuecat:offerType'] ?? null, ',');
        $this->availability = $this->extractValue($node['schema:availability'] ?? null, $language);
        $this->url = $this->extractValue($node['schema:url'] ?? null, $language);
        $this->buildInlineChildren($node, $this->remote_id, ['schema:priceSpecification' => PriceSpecificationEntity::class], $language, $translationLanguages);
    }
}
