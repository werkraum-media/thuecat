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

class PriceSpecificationEntity extends AbstractPlaceChildEntity
{
    public const TABLE = 'tx_thuecat_price_specification';

    public const string SEPARATOR = '::price::';

    protected const array LOCALISED = [
        'title' => 'schema:name',
        'description' => 'schema:description',
    ];

    protected string $title = '';

    protected string $description = '';

    protected string $price = '';

    protected string $currency = '';

    protected string $calculation_rule = '';

    protected string $price_type = '';

    protected ?string $valid_from = null;

    protected ?string $valid_through = null;

    protected function configureColumns(array $node, string $language, array $translationLanguages): void
    {
        $this->price = $this->extractValue($node['schema:price'] ?? null, $language);
        $this->currency = $this->extractValue($node['schema:priceCurrency'] ?? null, $language);
        $this->calculation_rule = $this->extractValue($node['thuecat:calculationRule'] ?? null, $language);
        $this->price_type = $this->extractValue($node['thuecat:priceType'] ?? null, $language);
        $this->valid_from = $this->extractDate($node['schema:validFrom'] ?? null);
        $this->valid_through = $this->extractDate($node['schema:validThrough'] ?? null);
    }
}
