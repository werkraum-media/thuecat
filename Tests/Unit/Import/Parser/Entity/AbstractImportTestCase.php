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

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\Parser\Entity;

use PHPUnit\Framework\TestCase;
use WerkraumMedia\ThueCat\Import\Parser\Entity\EntityInterface;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;

class AbstractImportTestCase extends TestCase
{
    protected string $fixturePath = __DIR__ . '/../Fixtures/';

    /**
     * A parent stages children of several tables (opening hours, addresses, …),
     * so a test asserting one kind must select it rather than count them all.
     *
     * @return list<array<string, string|int|float>>
     */
    protected function childRowsOf(EntityInterface $entity, string $table): array
    {
        $rows = [];
        foreach ($entity->getChildren() as $child) {
            if ($child::TABLE === $table) {
                $rows[] = $child->toArray();
            }
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array<string, string|int|float>
     */
    protected function parsedRow(EntityInterface $entity, array $node, ParserContext $parserContext = new ParserContext(0)): array
    {
        $entity->resetPerRecordState();
        $entity->parse($node, 'de', $parserContext, []);

        return $entity->toArray();
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function nodeFromFixture(string $filename, string $nodeName): ?array
    {
        $path = $this->fixturePath . $filename;
        $raw = file_get_contents($path);
        $this->assertIsString($raw, 'Fixture not readable: ' . $path);
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            return null;
        }

        $graph = $decoded['@graph'] ?? [];
        if (!is_array($graph)) {
            return null;
        }

        foreach ($graph as $node) {
            if (!is_array($node)) {
                continue;
            }

            $types = $node['@type'] ?? [];
            if (is_array($types) && in_array($nodeName, $types, true)) {
                /** @var array<string, mixed> $node JSON objects decode to string-keyed arrays. */
                return $node;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function quantity(string $value, string $unit): array
    {
        return [
            '@type' => ['schema:QuantitativeValue'],
            'schema:unitCode' => ['@type' => 'thuecat:Unit', '@value' => $unit],
            'schema:value' => ['@type' => 'schema:Number', '@value' => $value],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function distanceNode(string $value, string $means): array
    {
        $node = [
            'schema:unitCode' => ['@type' => 'thuecat:Unit', '@value' => 'thuecat:MTR'],
            'thuecat:meansOfTransport' => ['@type' => 'thuecat:MeansOfTransport', '@value' => $means],
        ];
        if ($value !== '') {
            $node['schema:value'] = ['@type' => 'schema:Number', '@value' => $value];
        }

        return $node;
    }

    /**
     * Decode a JSON blob produced by an entity's toArray() value. Keeps phpstan
     * happy at call sites by narrowing the mixed array-offset access to a real
     * array.
     *
     * @return array<int|string, mixed>
     */
    protected function decodeJson(mixed $raw): array
    {
        $this->assertIsString($raw);
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($decoded);
        return $decoded;
    }
}
