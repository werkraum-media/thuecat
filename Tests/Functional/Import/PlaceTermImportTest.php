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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractImportTestCase;

final class PlaceTermImportTest extends AbstractImportTestCase
{
    private const string PLACE = 'https://thuecat.org/resources/place-with-terms';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedVocabularyIndex(self::VOCABULARY + [
            'https://thuecat.org/ontology/thuecat/1.0/CashPayment' => [
                [],
                ['de' => 'Barzahlung', 'en' => 'Cash payment'],
            ],
        ]);
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/ImportsPlaceTerms.csv');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function deliveredValues(): iterable
    {
        yield 'payment by cash, delivered twice' => ['schema:paymentAccepted', 'thuecat:CashPayment'];
        yield 'payment by EC card' => ['schema:paymentAccepted', 'thuecat:EC'];
        yield 'property never seen before' => ['thuecat:somethingNeverSeen', 'thuecat:Y'];
        yield 'value under its first property' => ['thuecat:sanitation', 'thuecat:Toilets'];
        yield 'same value under a second property' => ['thuecat:campgroundFacility', 'thuecat:Toilets'];
        yield 'value meaning no information' => ['thuecat:architecturalStyle', 'thuecat:ZeroInformationArchitecturalStyle'];
    }

    #[Test]
    #[DataProvider('deliveredValues')]
    public function relatesEachEnumValueAsTermOfItsProperty(string $property, string $value): void
    {
        $this->expectFetch('place-with-terms.json');

        $this->importJob(1);

        $termUids = $this->fetchColumnMatching('tx_thuecat_vocabulary_term', 'uid', [
            'property' => $property,
            'remote_id' => $value,
            'sys_language_uid' => 0,
        ]);
        $this->assertCount(1, $termUids);

        $this->assertContains($termUids[0], $this->fetchMmRelatedUidsByRemoteId('tx_thuecat_place', self::PLACE, 'terms'));
    }

    /**
     * @return iterable<string, array{string, array<int, string>}>
     */
    public static function termTitles(): iterable
    {
        yield 'labelled in the ontology' => ['thuecat:CashPayment', [0 => 'Barzahlung', 1 => 'Cash payment', 2 => 'CashPayment']];
        yield 'without a label' => ['thuecat:Y', [0 => 'Y', 1 => 'Y', 2 => 'Y']];
        yield 'outside the ThueCat ontology' => ['schema:Pulmonary', [0 => 'Pulmonary', 1 => 'Pulmonary', 2 => 'Pulmonary']];
    }

    /**
     * @param array<int, string> $expectedTitles
     */
    #[Test]
    #[DataProvider('termTitles')]
    public function titlesTermPerSiteLanguage(string $value, array $expectedTitles): void
    {
        $this->expectFetch('place-with-terms.json');

        $this->importJob(1);

        $termUids = $this->fetchColumnMatching('tx_thuecat_vocabulary_term', 'uid', [
            'remote_id' => $value,
            'sys_language_uid' => 0,
        ]);
        $this->assertCount(1, $termUids);
        $this->assertIsInt($termUids[0]);

        $titles = array_map(
            static fn (array $row): mixed => $row['title'] ?? null,
            [0 => $this->fetchRowByRemoteId('tx_thuecat_vocabulary_term', $value)]
                + $this->fetchTranslationsByParent('tx_thuecat_vocabulary_term', $termUids[0])
        );
        ksort($titles);
        $this->assertSame($expectedTitles, $titles);
    }

    #[Test]
    public function sharesOneTermAcrossTheRootsOfAJob(): void
    {
        $this->expectFetch('place-with-terms.json', 'place-sharing-terms.json');

        $this->importJob(2);

        $termUids = $this->fetchColumnMatching('tx_thuecat_vocabulary_term', 'uid', [
            'property' => 'thuecat:sanitation',
            'remote_id' => 'thuecat:Toilets',
            'sys_language_uid' => 0,
        ]);
        $this->assertCount(1, $termUids);
        foreach ([self::PLACE, 'https://thuecat.org/resources/place-sharing-terms'] as $place) {
            $this->assertContains($termUids[0], $this->fetchMmRelatedUidsByRemoteId('tx_thuecat_place', $place, 'terms'), $place);
        }
    }

    #[Test]
    public function relatesATermStoredByAnEarlierJob(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Import/StoredVocabularyTerm.csv');
        $this->expectFetch('place-with-terms.json');

        $this->importJob(1);

        $this->assertSame([1], $this->fetchColumnMatching('tx_thuecat_vocabulary_term', 'uid', [
            'property' => 'thuecat:sanitation',
            'remote_id' => 'thuecat:Toilets',
            'sys_language_uid' => 0,
        ]));
        $this->assertContains(1, $this->fetchMmRelatedUidsByRemoteId('tx_thuecat_place', self::PLACE, 'terms'));
    }

    // Named twice, fetched once: a second fetch has no staged response and fails the test.
    #[Test]
    public function relatesATouristTypeAsTermTitledWithItsName(): void
    {
        $this->expectFetch('place-with-tourist-types.json', 'tourist-type-families.json');
        $this->expectNotFound('tourist-type-gone');

        $this->importJob(3);

        $termUids = $this->fetchColumnMatching('tx_thuecat_vocabulary_term', 'uid', [
            'property' => 'schema:touristType',
            'sys_language_uid' => 0,
        ]);
        $this->assertCount(1, $termUids);
        $this->assertIsInt($termUids[0]);
        $term = $this->fetchRowByRemoteId('tx_thuecat_vocabulary_term', 'https://thuecat.org/resources/tourist-type-families');
        $this->assertSame($termUids[0], $term['uid']);
        $this->assertSame('Familien', $term['title']);
        $translations = $this->fetchTranslationsByParent('tx_thuecat_vocabulary_term', $termUids[0]);
        $this->assertSame('Families', $translations[1]['title'] ?? null);
        // A strict language shows no term it has no row for, so a missing name falls back to the default one.
        $this->assertSame('Familien', $translations[2]['title'] ?? null);

        $this->assertSame(
            $termUids,
            $this->fetchMmRelatedUidsByRemoteId('tx_thuecat_place', 'https://thuecat.org/resources/place-with-tourist-types', 'terms')
        );

        $skipped = $this->getSkippedReferenceLogEntries();
        $this->assertCount(1, $skipped);
        $message = $skipped[0]['message'] ?? null;
        $this->assertIsString($message);
        $this->assertStringContainsString('tourist-type-gone', $message);
    }
}
