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
 * An inline child of a place, built by its owner from a node that has no identity of its own. The row is identified
 * by its owner's remote_id, the child's separator and its position, so a re-import updates it in place.
 *
 * Its LOCALISED columns are read per language and translated wherever the node delivers the language.
 */
abstract class AbstractPlaceChildEntity extends AbstractPlaceEntity
{
    public const string SEPARATOR = '';

    /** @var array<string, string> column => property */
    protected const array LOCALISED = [];

    protected string $remote_id = '';

    /**
     * @param array<string, mixed> $node
     * @param array<string, int> $translationLanguages
     */
    public function configure(array $node, string $language, array $translationLanguages, string $parentRemoteId, int $ordinal): void
    {
        $this->remote_id = $parentRemoteId . static::SEPARATOR . $ordinal;
        foreach (static::LOCALISED as $field => $property) {
            $this->$field = $this->extractValue($node[$property] ?? null, $language);
            foreach ($translationLanguages as $code => $sysLanguageUid) {
                $this->recordTranslation($field, $this->extractValue($node[$property] ?? null, $code), $sysLanguageUid);
            }
        }

        $this->configureColumns($node, $language, $translationLanguages);
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, int> $translationLanguages
     */
    abstract protected function configureColumns(array $node, string $language, array $translationLanguages): void;

    /**
     * A schema:Date column holds null, not an empty string, when nothing is delivered.
     */
    protected function extractDate(mixed $value): ?string
    {
        $date = $this->extractValue($value, '');

        return $date === '' ? null : $date;
    }

    /**
     * Enum values that stay on their row: their CURIEs, comma-separated in delivered order.
     */
    protected function extractCuries(mixed $value): string
    {
        return implode(',', array_filter(array_map(
            fn (array $item): string => $this->extractValue($item, ''),
            $this->nodesOf($value)
        )));
    }

    /**
     * @param array<string, mixed> $node
     */
    protected function recordChildTerms(array $node, string $property, string $field): void
    {
        foreach ($this->nodesOf($node[$property] ?? null) as $value) {
            $curie = $this->extractValue($value, '');
            if ($curie !== '') {
                $this->_terms[] = ['property' => $property, 'value' => $curie, 'reference' => false, 'field' => $field];
            }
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
