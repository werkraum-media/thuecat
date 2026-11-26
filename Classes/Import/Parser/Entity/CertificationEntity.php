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

class CertificationEntity extends AbstractPlaceChildEntity
{
    public const TABLE = 'tx_thuecat_certification';

    public const string SEPARATOR = '::cert::';

    protected const array LOCALISED = [
        'title' => 'schema:name',
        'description' => 'schema:description',
    ];

    protected string $title = '';

    protected string $description = '';

    protected ?string $expires = null;

    protected function configureColumns(array $node, string $language, array $translationLanguages): void
    {
        $this->expires = $this->extractDate($node['schema:expires'] ?? null);
    }
}
