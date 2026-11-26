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

use WerkraumMedia\ThueCat\Import\Parser\ParserContext;

/**
 * An inline child of a place holding one delivered literal of a property that has no column. A literal has no identity of its
 * own, so the row is identified by its place's remote_id and its position among the place's facts.
 */
class PlaceFactEntity extends AbstractEntity
{
    public const TABLE = 'tx_thuecat_place_fact';

    public const SEPARATOR = '::fact::';

    protected string $remote_id = '';

    protected string $property = '';

    protected string $value = '';

    protected string $value_number = '';

    protected string $unit = '';

    protected string $datatype = '';

    public function configure(
        string $parentRemoteId,
        int $ordinal,
        string $property,
        string $value,
        string $unit,
        string $datatype
    ): void {
        $this->remote_id = $parentRemoteId . self::SEPARATOR . $ordinal;
        $this->property = $property;
        $this->value = $value;
        $this->value_number = is_numeric($value) ? $value : '';
        $this->unit = $unit;
        $this->datatype = $datatype;
    }

    public function translate(string $value, int $sysLanguageUid): void
    {
        $this->recordTranslation('value', $value, $sysLanguageUid);
    }

    public function parse(array $node, string $language, ParserContext $parserContext, array $translationLanguages = []): void
    {
    }

    public function handlesTypes(): array
    {
        return [];
    }
}
