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

namespace WerkraumMedia\ThueCat\Typo3\FormEngine;

use Doctrine\DBAL\ArrayParameterType;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use TYPO3\CMS\Core\DataHandling\ItemsProcessorContext;
use TYPO3\CMS\Core\DataHandling\ItemsProcessorInterface;
use TYPO3\CMS\Core\Schema\Struct\SelectItemCollection;

/**
 * Narrows a place picker to the places carrying any ticked facet.
 *
 * Parameter `facetsField`: the field holding the ticked facets as bitmask. Nothing ticked offers every place. Places
 * already selected always stay, so changing the ticks never turns a saved selection into invalid values.
 *
 * Inside a FlexForm the row holds the sheet's values: a field processed earlier arrives as a list, the field being
 * processed still as a comma string, so both shapes are read.
 */
#[Autoconfigure(public: true)]
class PlaceFacetItemsProcessor implements ItemsProcessorInterface
{
    protected const string TABLE = 'tx_thuecat_place';

    public function __construct(
        protected readonly ConnectionPool $connectionPool,
    ) {
    }

    public function processItems(SelectItemCollection $items, ItemsProcessorContext $context): SelectItemCollection
    {
        $facetsField = $context->processorParameters['facetsField'] ?? '';
        $ticked = is_string($facetsField) ? ($context->row[$facetsField] ?? 0) : 0;
        $mask = is_numeric($ticked) ? (int)$ticked : 0;
        if ($mask === 0) {
            return $items;
        }

        $carrying = $this->uidsCarryingAnyFacet($items, $mask);
        $selected = $this->listOf($context->row[$context->field] ?? '');

        $kept = new SelectItemCollection();
        foreach ($items as $item) {
            $value = (string)$item->getValue();
            if (in_array($value, $carrying, true) || in_array($value, $selected, true)) {
                $kept->add($item);
            }
        }

        return $kept;
    }

    /**
     * @return list<string>
     */
    protected function uidsCarryingAnyFacet(SelectItemCollection $items, int $mask): array
    {
        $uids = [];
        foreach ($items as $item) {
            $uids[] = (int)$item->getValue();
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $facetsByUid = $queryBuilder
            ->select('uid', 'facets')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->in(
                    'uid',
                    $queryBuilder->createNamedParameter($uids, ArrayParameterType::INTEGER)
                ),
                $queryBuilder->expr()->comparison(
                    $queryBuilder->expr()->bitAnd('facets', $mask),
                    ExpressionBuilder::NEQ,
                    $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
                )
            )
            ->executeQuery()
            ->fetchAllKeyValue()
        ;

        return array_map(strval(...), array_keys($facetsByUid));
    }

    /**
     * @return list<string>
     */
    protected function listOf(mixed $value): array
    {
        $values = is_array($value) ? $value : explode(',', is_scalar($value) ? (string)$value : '');

        return array_values(array_filter(
            array_map(static fn (mixed $entry): string => is_scalar($entry) ? trim((string)$entry) : '', $values),
            static fn (string $entry): bool => $entry !== ''
        ));
    }
}
