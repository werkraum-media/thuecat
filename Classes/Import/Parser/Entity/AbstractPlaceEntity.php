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

use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\QuantityNormaliser;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TransientEntity\OfferEntity;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;

/**
 * Builders shared by the POI record kinds: address, opening hours, offers and
 * distance to public transport.
 */
abstract class AbstractPlaceEntity extends AbstractEntity
{
    protected string $remote_id = '';

    /**
     * schema:makesOffer is a single Offer node or a list of them.
     */
    protected function buildOffers(mixed $value, string $language): string
    {
        if (in_array($value, [null, '', []], true)) {
            return '';
        }

        $items = is_array($value) && array_is_list($value) ? $value : [$value];
        $offers = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $entity = new OfferEntity();
            /** @var array<string, mixed> $item A JSON-LD node is an object. */
            $entity->configure($item, $language);
            $offers[] = $entity->toArray();
        }

        if ($offers === []) {
            return '';
        }

        return json_encode($offers) ?: '';
    }

    /**
     * JSON, as the means are translated labels that may hold any separator.
     */
    protected function buildDistanceToPublicTransport(mixed $value, string $language): string
    {
        if (!is_array($value)) {
            return '';
        }

        $distances = [];
        foreach (array_is_list($value) ? $value : [$value] as $node) {
            /** @var array<string, mixed> $node A JSON-LD node is an object. */
            $distance = $this->extractValue($node['schema:value'] ?? null, $language);
            if ($distance === '') {
                continue;
            }

            $distances[] = [
                'value' => $distance,
                'unit' => $this->extractConcatenatedString($node['schema:unitCode'] ?? null, $language),
                'types' => $this->extractConcatenatedMembers($node['thuecat:meansOfTransport'] ?? null, $language),
            ];
        }

        if ($distances === []) {
            return '';
        }

        return json_encode($distances) ?: '';
    }

    /**
     * Manufacture one AddressEntity child per schema:address node
     *
     * @param array<string, mixed> $node                 owning JSON-LD node
     * @param array<string, int>   $translationLanguages code => sys_language_uid
     */
    protected function buildAddress(array $node, string $remoteId, string $language, array $translationLanguages = []): void
    {
        $value = $node['schema:address'] ?? null;
        if (!is_array($value) || $value === []) {
            return;
        }

        $addressNodes = array_is_list($value) ? $value : [$value];

        // One geo node describes the record's location, so it can only belong
        // to the first address.
        $geo = $node['schema:geo'] ?? [];
        /** @var array<string, mixed> $geo JSON-LD nodes are string-keyed. */
        $geo = is_array($geo) ? $geo : [];

        $ordinal = 0;
        foreach ($addressNodes as $addressNode) {
            if (!is_array($addressNode) || $addressNode === []) {
                continue;
            }

            /** @var array<string, mixed> $addressNode JSON-LD nodes are string-keyed. */
            $child = new AddressEntity();
            $child->configure($addressNode, $language, $ordinal === 0 ? $geo : [], $remoteId, $ordinal);

            foreach ($translationLanguages as $code => $sysLanguageUid) {
                $child->configureTranslation($addressNode, $code, $sysLanguageUid);
            }

            $this->children[] = $child;
            $ordinal++;
        }
    }

    /**
     * Manufacture one OpeningHourSpecificationEntity child per
     * schema:OpeningHoursSpecification node
     *
     * @param array<string, mixed> $node owning JSON-LD node
     */
    protected function buildOpeningHourSpecifications(array $node, string $remoteId): void
    {
        $this->collectOpeningHourSpecifications(
            $node['schema:openingHoursSpecification'] ?? null,
            $remoteId,
            OpeningHourSpecificationEntity::TYPE_REGULAR
        );
        $this->collectOpeningHourSpecifications(
            $node['schema:specialOpeningHoursSpecification'] ?? null,
            $remoteId,
            OpeningHourSpecificationEntity::TYPE_SPECIAL
        );
    }

    protected function collectOpeningHourSpecifications(mixed $value, string $remoteId, string $specificationType): void
    {
        if (!is_array($value)) {
            return;
        }

        $items = array_is_list($value) ? $value : [$value];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            /** @var array<string, mixed> $item JSON-LD nodes are string-keyed. */
            $days = $this->extractDaysOfWeek($item['schema:dayOfWeek'] ?? null);
            foreach ($days === [] ? [''] : $days as $day) {
                $child = new OpeningHourSpecificationEntity();
                $child->configure($remoteId, $specificationType, $day, $item);
                $this->children[] = $child;
            }
        }
    }

    /**
     * schema:dayOfWeek is a single typed @value object or a list of them. Returns
     * the bare day names, e.g. ["Monday"].
     *
     * @return list<string>
     */
    protected function extractDaysOfWeek(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $items = array_is_list($value) ? $value : [$value];
        $days = [];
        foreach ($items as $item) {
            $raw = is_array($item) ? (string)($item['@value'] ?? '') : '';
            if ($raw === '') {
                continue;
            }

            $days[] = $this->stripNamespacePrefix($raw);
        }

        return $days;
    }

    /**
     * One child per inline node of each property, numbered per property. A bare reference names a record of its
     * own, never a child. The parser adds one level of children, so a child's own children are handed on.
     *
     * @param array<string, mixed> $node
     * @param array<string, class-string<AbstractPlaceChildEntity>> $childClasses property => child class
     * @param array<string, int> $translationLanguages
     */
    protected function buildInlineChildren(array $node, array $childClasses, string $language, array $translationLanguages): void
    {
        foreach ($childClasses as $property => $childClass) {
            $ordinal = 0;
            foreach ($this->nodesOf($node[$property] ?? null) as $childNode) {
                if ($this->isBareReference($childNode)) {
                    continue;
                }

                $child = new $childClass();
                $child->configure($childNode, $language, $translationLanguages, $this->remote_id, $ordinal++);
                $this->children[] = $child;
                array_push($this->children, ...$child->getChildren());
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function nodesOf(mixed $value): array
    {
        if (!is_array($value) || $value === []) {
            return [];
        }

        $nodes = [];
        foreach (array_is_list($value) ? $value : [$value] as $node) {
            if (is_array($node)) {
                /** @var array<string, mixed> $node */
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    protected function reportUnmatched(ParserContext $parserContext, string $property, string $value): void
    {
        $parserContext->unmatchedValues[] = [
            'table' => static::TABLE,
            'remoteId' => $this->remote_id,
            'property' => $property,
            'value' => $value,
        ];
    }

    /**
     * @param array<string, mixed> $node
     */
    protected function normalisedQuantity(array $node, string $property, ParserContext $parserContext): int
    {
        $quantity = $this->nodesOf($node[$property] ?? null)[0] ?? null;
        if ($quantity === null) {
            return 0;
        }

        $normaliser = new QuantityNormaliser();
        $value = $normaliser->normalise($quantity);
        if ($value === null) {
            $this->reportUnmatched($parserContext, $property, $normaliser->unitOf($quantity));
            return 0;
        }

        return (int)round($value);
    }

    /**
     * URLs keep their colon, which the enum lists strip as a namespace prefix.
     *
     * @return list<string>
     */
    protected function extractUrls(mixed $value, string $language): array
    {
        if (in_array($value, [null, '', []], true)) {
            return [];
        }

        $items = is_array($value) && array_is_list($value) ? $value : [$value];

        return array_values(array_filter(array_map(
            fn (mixed $item): string => $this->extractValue($item, $language),
            $items
        )));
    }
}
