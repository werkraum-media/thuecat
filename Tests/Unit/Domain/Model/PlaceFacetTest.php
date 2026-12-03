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

namespace WerkraumMedia\ThueCat\Tests\Unit\Domain\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;

final class PlaceFacetTest extends TestCase
{
    /**
     * @return iterable<string, array{PlaceFacet, int, string, list<string>}>
     */
    public static function facets(): iterable
    {
        yield 'tourist attraction' => [PlaceFacet::TouristAttraction, 1, 'tourist_attraction', ['ttgds:PointOfInterest']];
        yield 'gastronomy' => [PlaceFacet::Gastronomy, 2, 'gastronomy', ['schema:FoodEstablishment']];
        yield 'lodging' => [PlaceFacet::Lodging, 4, 'lodging', ['schema:LodgingBusiness']];
        yield 'shopping' => [PlaceFacet::Shopping, 8, 'shopping', ['schema:Store']];
        yield 'meeting venue' => [
            PlaceFacet::MeetingVenue,
            16,
            'meeting_venue',
            ['thuecat:MeetingCongress', 'thuecat:MeetingCongressHotel'],
        ];
    }

    /**
     * Stored masks and the TCA checkbox items depend on these bits.
     *
     * @param list<string> $signals
     */
    #[Test]
    #[DataProvider('facets')]
    public function carriesItsBitLabelAndSignals(PlaceFacet $facet, int $bit, string $labelSuffix, array $signals): void
    {
        $this->assertSame($bit, $facet->bit());
        $this->assertSame(
            'LLL:EXT:thuecat/Resources/Private/Language/locallang_tca.xlf:tx_thuecat_place.facets.' . $labelSuffix,
            $facet->label()
        );
        $this->assertSame($signals, $facet->signals());
    }

    /**
     * @param list<string> $signals
     */
    #[Test]
    #[DataProvider('facets')]
    public function isFoundByEachOfItsSignals(PlaceFacet $facet, int $bit, string $labelSuffix, array $signals): void
    {
        foreach ($signals as $signal) {
            $this->assertSame([$facet], PlaceFacet::forTypes(['schema:Thing', 'schema:Place', $signal]));
        }
    }

    #[Test]
    public function aConferenceHotelYieldsEveryMatchingFacetInBitOrder(): void
    {
        $types = [
            'schema:Thing',
            'schema:Place',
            'schema:Organization',
            'schema:LocalBusiness',
            'schema:LodgingBusiness',
            'schema:Hotel',
            'schema:FoodEstablishment',
            'schema:Restaurant',
            'thuecat:MeetingCongressHotel',
            'ttgds:FoodEstablishmentLodgingBusiness',
        ];

        $this->assertSame(
            [PlaceFacet::Gastronomy, PlaceFacet::Lodging, PlaceFacet::MeetingVenue],
            PlaceFacet::forTypes($types)
        );
        $this->assertSame(22, PlaceFacet::maskForTypes($types));
    }

    // Restaurants also carry schema:TouristAttraction, so it cannot signal this facet.
    #[Test]
    public function touristAttractionTypeAloneYieldsNoFacet(): void
    {
        $types = ['schema:Thing', 'schema:Place', 'schema:TouristAttraction'];

        $this->assertSame([], PlaceFacet::forTypes($types));
        $this->assertSame(0, PlaceFacet::maskForTypes($types));
    }

    #[Test]
    public function typesWithoutSignalYieldNoFacet(): void
    {
        $this->assertSame([], PlaceFacet::forTypes(['schema:Playground', 'ttgds:OtherInfraStructure']));
        $this->assertSame([], PlaceFacet::forTypes([]));
    }

    #[Test]
    public function listsEveryMaskCarryingOneOfTheGivenFacets(): void
    {
        $facets = PlaceFacet::Gastronomy->bit() | PlaceFacet::Lodging->bit();

        $this->assertSame(
            [2, 3, 4, 5, 6, 7, 10, 11, 12, 13, 14, 15, 18, 19, 20, 21, 22, 23, 26, 27, 28, 29, 30, 31],
            PlaceFacet::masksSharingABitWith($facets)
        );
    }
}
