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

namespace WerkraumMedia\ThueCat\Tests\Functional\Backend;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\DataHandling\ItemsProcessorContext;
use TYPO3\CMS\Core\Schema\Struct\SelectItem;
use TYPO3\CMS\Core\Schema\Struct\SelectItemCollection;
use TYPO3\CMS\Core\Site\Entity\NullSite;
use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFunctionalTestCase;
use WerkraumMedia\ThueCat\Typo3\FormEngine\PlaceFacetItemsProcessor;

/**
 * Place 1 is a tourist attraction, 2 gastronomy, 3 lodging and meeting venue, 4 carries no facet, 5 is hidden
 * gastronomy: the picker offers hidden records too.
 */
final class PlaceFacetItemsProcessorTest extends AbstractFunctionalTestCase
{
    /**
     * The ticked facets arrive as the checkbox bitmask; a field processed earlier in the same sheet arrives as a list,
     * the processed field itself as a comma string.
     *
     * @return iterable<string, array{array<string, mixed>, list<int>}>
     */
    public static function rows(): iterable
    {
        $gastronomyAndLodging = PlaceFacet::Gastronomy->bit() | PlaceFacet::Lodging->bit();
        $cases = [
            'only places carrying a ticked facet' => [$gastronomyAndLodging, [], [2, 3, 5]],
            'every place when no facet is ticked' => [0, [], [1, 2, 3, 4, 5]],
            'selected places without a ticked facet' => [PlaceFacet::Gastronomy->bit(), ['1', '4'], [1, 2, 4, 5]],
        ];
        foreach ($cases as $name => [$facets, $selected, $expected]) {
            yield $name . ', comma strings' => [
                ['settings.facets' => (string)$facets, 'settings.selectedRecords' => implode(',', $selected)],
                $expected,
            ];
            yield $name . ', lists' => [
                ['settings.facets' => $facets, 'settings.selectedRecords' => $selected],
                $expected,
            ];
        }

        yield 'every place when the row lacks the facets field' => [
            ['settings.selectedRecords' => ''],
            [1, 2, 3, 4, 5],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param list<int> $expected
     */
    #[Test]
    #[DataProvider('rows')]
    public function keepsPlacesCarryingATickedFacetAndTheSelectedPlaces(array $row, array $expected): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/PlaceFacetItems.csv');

        $items = new SelectItemCollection();
        $items->add(new SelectItem(type: 'select', label: 'Stadtmuseum Erfurt', value: 1));
        $items->add(new SelectItem(type: 'select', label: 'Ratskeller Erfurt', value: 2));
        $items->add(new SelectItem(type: 'select', label: 'Tagungshotel am Dom', value: 3));
        $items->add(new SelectItem(type: 'select', label: 'Spielplatz am Petersberg', value: 4));
        $items->add(new SelectItem(type: 'select', label: 'Geschlossenes Café', value: 5));

        $context = new ItemsProcessorContext(
            table: 'tt_content',
            field: 'settings.selectedRecords',
            row: $row,
            fieldConfiguration: [],
            processorParameters: ['facetsField' => 'settings.facets'],
            realPid: 1,
            site: new NullSite(),
        );

        $values = [];
        foreach ($this->get(PlaceFacetItemsProcessor::class)->processItems($items, $context) as $item) {
            $values[] = $item->getValue();
        }

        $this->assertSame($expected, $values);
    }
}
