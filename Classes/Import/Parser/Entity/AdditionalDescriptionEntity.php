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

use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\CurieExpander;

/**
 * A text object of any type. Upstream adds types at will, so the type is stored, never mapped to a column.
 */
class AdditionalDescriptionEntity extends AbstractPlaceChildEntity
{
    public const TABLE = 'tx_thuecat_additional_description';

    public const string SEPARATOR = '::desc::';

    protected const array LOCALISED = [
        'text' => 'schema:text',
    ];

    protected string $text = '';

    protected string $description_type = '';

    /**
     * The additionalType names the specific text type, the @type list only its class chain where it carries none.
     */
    protected function configureColumns(array $node, string $language, array $translationLanguages): void
    {
        $additionalType = $node['schema:additionalType'] ?? null;
        if (is_array($additionalType) && is_string($additionalType['@id'] ?? null)) {
            $this->description_type = new CurieExpander()->compact($additionalType['@id']);
            return;
        }

        $types = array_values(array_filter((array)($node['@type'] ?? []), is_string(...)));
        $this->description_type = $types === [] ? '' : $types[array_key_last($types)];
    }
}
