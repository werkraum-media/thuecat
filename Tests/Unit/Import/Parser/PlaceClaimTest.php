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

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\Parser;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Events\EventEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\KeywordTermEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\MeetingRoomEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\OrganisationEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PlaceEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TownEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TrailEntity;
use WerkraumMedia\ThueCat\Import\Parser\Parser;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;

/**
 * The old place entities outrank the place until they are deleted, so the claim
 * is proven against the entities that remain afterwards.
 */
final class PlaceClaimTest extends TestCase
{
    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function nodes(): iterable
    {
        yield 'point of interest' => [
            ['schema:Thing', 'schema:Place', 'schema:TouristAttraction', 'schema:Museum', 'ttgds:PointOfInterest'],
            'tx_thuecat_place',
        ];
        yield 'conference hotel' => [
            [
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
            ],
            'tx_thuecat_place',
        ];
        yield 'parking facility' => [
            ['schema:Thing', 'schema:Place', 'schema:CivicStructure', 'schema:ParkingFacility', 'ttgds:OtherInfraStructure'],
            'tx_thuecat_place',
        ];
        yield 'unknown top-level class' => [
            ['schema:Thing', 'schema:Place', 'schema:Organization', 'ttgds:Manufacturer'],
            'tx_thuecat_place',
        ];
        yield 'organisation' => [
            ['schema:Thing', 'schema:Place', 'schema:Organization', 'ttgds:Organization'],
            'tx_thuecat_organisation',
        ];
    }

    /**
     * @param list<string> $types
     */
    #[Test]
    #[DataProvider('nodes')]
    public function storesTheNodeInOneTable(array $types, string $table): void
    {
        $parser = new Parser(new ServiceLocator([
            'event' => static fn (): EventEntity => new EventEntity(),
            'keywordTerm' => static fn (): KeywordTermEntity => new KeywordTermEntity(),
            'meetingRoom' => static fn (): MeetingRoomEntity => new MeetingRoomEntity(),
            'organisation' => static fn (): OrganisationEntity => new OrganisationEntity(),
            'place' => static fn (): PlaceEntity => new PlaceEntity(),
            'town' => static fn (): TownEntity => new TownEntity(),
            'trail' => static fn (): TrailEntity => new TrailEntity(),
        ]));

        $parser->parse([['@id' => 'test:node', '@type' => $types]], new ParserContext(0));

        $dataMap = $parser->getDataHandlerPayload()->getDataMap();
        $this->assertSame([$table], array_keys($dataMap));
        $this->assertSame(['test:node'], array_keys($dataMap[$table]));
    }
}
