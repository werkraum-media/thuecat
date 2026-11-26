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

namespace WerkraumMedia\ThueCat\Tests\Functional\Import;

use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Import\Progress\ImportPhase;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractImportTestCase;

final class PlaceFactImportTest extends AbstractImportTestCase
{
    private const string PLACE = 'https://thuecat.org/resources/place-with-facts';

    private const string FACT_TABLE = 'tx_thuecat_place_fact';

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/ImportsPlaceFacts.csv');
    }

    #[Test]
    public function storesEveryLiteralWithoutColumnAsFactInUpstreamOrder(): void
    {
        $this->expectFetch('place-with-facts.json');

        $this->importJob(1);

        $placeUid = $this->fetchUidByRemoteId('tx_thuecat_place', self::PLACE);
        $this->assertSame(
            [
                [$placeUid, 'thuecat:startOfConstruction', 'um 1200', null, '', ''],
                [$placeUid, 'thuecat:minAge', '6', 6.0, 'thuecat:ANN', 'schema:Number'],
                [$placeUid, 'thuecat:maxElevation', '840', 840.0, '', 'schema:Number'],
                [$placeUid, 'schema:slogan', 'Seit 1890', null, '', ''],
                [$placeUid, 'schema:typicalAgeRange', 'ab 6 Jahren', null, '', ''],
                [$placeUid, 'schema:award', 'Burg des Jahres 2020', null, '', ''],
                [$placeUid, 'schema:award', 'Wanderziel 2024', null, '', ''],
            ],
            array_map(
                static fn (array $fact): array => [
                    $fact['parentid'] ?? null,
                    $fact['property'] ?? null,
                    $fact['value'] ?? null,
                    is_numeric($fact['value_number'] ?? null) ? (float)$fact['value_number'] : null,
                    $fact['unit'] ?? null,
                    $fact['datatype'] ?? null,
                ],
                $this->fetchChildren(self::FACT_TABLE)
            )
        );
    }

    #[Test]
    public function relatesTheEnumVariantOfAMixedPropertyAsTerm(): void
    {
        $this->expectFetch('place-with-facts.json');

        $this->importJob(1);

        $this->assertSame(
            ['thuecat:Highlight'],
            $this->fetchMmRelatedRemoteIds('tx_thuecat_place', self::PLACE, 'terms')
        );
    }

    #[Test]
    public function translatesAFactIntoTheLanguagesOfItsPlaceOnly(): void
    {
        $this->expectFetch('place-with-facts.json');

        $this->importJob(1);

        $ageRange = $this->fetchColumnMatching(self::FACT_TABLE, 'uid', [
            'property' => 'schema:typicalAgeRange',
            'sys_language_uid' => 0,
        ]);
        $this->assertCount(1, $ageRange);
        $this->assertIsInt($ageRange[0]);

        $this->assertSame(
            [1 => 'from 6 years'],
            array_map(
                static fn (array $translation): mixed => $translation['value'] ?? null,
                $this->fetchTranslationsByParent(self::FACT_TABLE, $ageRange[0])
            )
        );
        $this->assertSame(0, $this->countRowsMatching(self::FACT_TABLE, ['sys_language_uid' => 2]));
    }

    #[Test]
    public function storesTheNamesOfReferencedPersonsAsFacts(): void
    {
        $this->expectFetch('place-with-persons.json', 'person-goethe.json', 'person-schiller.json', 'person-builder.json');
        $this->expectNotFound('person-gone');

        $this->importJob(2);

        $this->assertSame(['1776'], $this->fetchColumnMatching(self::FACT_TABLE, 'value', ['property' => 'thuecat:startOfConstruction', 'sys_language_uid' => 0]));
        $this->assertSame(['Johann Wolfgang von Goethe', 'Friedrich Schiller'], $this->fetchColumnMatching(self::FACT_TABLE, 'value', ['property' => 'thuecat:whoWasHere', 'sys_language_uid' => 0]));
        $this->assertSame(['unbekannt', 'Baumeister Konrad'], $this->fetchColumnMatching(self::FACT_TABLE, 'value', ['property' => 'thuecat:architect', 'sys_language_uid' => 0]));

        $builder = $this->fetchColumnMatching(self::FACT_TABLE, 'uid', ['value' => 'Baumeister Konrad']);
        $this->assertIsInt($builder[0] ?? null);
        $this->assertSame('Master builder Konrad', $this->fetchTranslationsByParent(self::FACT_TABLE, $builder[0])[1]['value'] ?? null);
        $this->assertSame(0, $this->countRowsMatching(self::FACT_TABLE, ['sys_language_uid' => 2]));
    }

    #[Test]
    public function reportsAPersonThatCannotBeFetched(): void
    {
        $this->expectFetch('place-with-persons.json', 'person-goethe.json', 'person-schiller.json', 'person-builder.json');
        $this->expectNotFound('person-gone');

        $this->importJob(2);

        $this->assertSingleSkippedReferenceNaming('person-gone');
    }

    #[Test]
    public function exhaustedBudgetWhileFetchingAPersonAbortsThePlace(): void
    {
        $this->expectErrors = true;
        $this->expectFetch('place-with-persons.json');
        $this->clockMessageDeadline(0, 0, 300);
        $job = $this->startJob(2);

        $exhausted = $this->handleImportRootAbortedByBudget($job, $this->jobItems($job)[0]['uid']);

        $this->assertSame(ImportPhase::Fetch, $exhausted->phase);
        $this->assertSame(0, $this->countRows(self::FACT_TABLE));
    }
}
