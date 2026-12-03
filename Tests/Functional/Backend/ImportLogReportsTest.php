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

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use WerkraumMedia\ThueCat\Domain\Repository\Backend\ImportLogReports;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFunctionalTestCase;

// Log 2 mirrors every entry kind of log 1, so reading beyond its own log fails each test.
final class ImportLogReportsTest extends AbstractFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/Fixtures/ImportLogReport.csv');
    }

    #[Test]
    public function summarySplitsInsertedAndUpdatedPerTable(): void
    {
        $report = $this->get(ImportLogReports::class)->forLog(1);

        $this->assertSame([
            'tx_events_domain_model_event' => ['total' => 3, 'inserted' => 1, 'updated' => 2],
            'tx_thuecat_organisation' => ['total' => 1, 'inserted' => 1, 'updated' => 0],
        ], $report->summaryOfEntries);
        $this->assertSame(4, $report->countOfSavingEntries);
    }

    #[Test]
    public function tablesAreLabelledByTheirTitle(): void
    {
        $this->assertSame([
            'tx_events_domain_model_event' => $this->get(TcaSchemaFactory::class)->get('tx_events_domain_model_event')->getTitle(),
            'tx_thuecat_organisation' => $this->get(TcaSchemaFactory::class)->get('tx_thuecat_organisation')->getTitle(),
        ], $this->get(ImportLogReports::class)->forLog(1)->tableTitles);
    }

    #[Test]
    public function errorsAreListedOnce(): void
    {
        $this->assertSame(['Resource: test:place-1 Error: Saving failed'], $this->get(ImportLogReports::class)->forLog(1)->listOfErrors);
    }

    #[Test]
    public function warningsAreGroupedByTypeOnceEachTheLargestTypeFirst(): void
    {
        $this->assertSame([
            'referenceSkipped' => ['test:place-1: HTTP 404', 'test:place-2: HTTP 410'],
            'vocabularyStale' => ['Vocabulary is 20 days old'],
            'referenceUnrelatable' => ['test:place-2: Reference "test:trail" was imported as tx_thuecat_trail.'],
        ], $this->get(ImportLogReports::class)->forLog(1)->groupedWarnings);
    }

    #[Test]
    public function noticesAreGroupedByTypeOnceEachWithoutDebugAndInfo(): void
    {
        $this->assertSame(
            ['categoryWithoutHierarchy' => ['thuecat:Studio: Stays flat']],
            $this->get(ImportLogReports::class)->forLog(1)->groupedNotices,
            'Debug fires once per branching class per run; it would drown the column.'
        );
    }

    #[Test]
    public function unrelatableReferencesAreListedOnce(): void
    {
        $this->assertSame(
            ['Resource: test:place-2 Reference "test:trail" was imported as tx_thuecat_trail.'],
            $this->get(ImportLogReports::class)->forLog(1)->unrelatableReferences
        );
    }

    #[Test]
    public function resolvedEventPlaceMatchesAreListedBeforeUnresolvedOnes(): void
    {
        $this->assertSame([
            'test:event-1: Related by reference.',
            'test:event-2: Name matches no place.',
            'test:event-3: Name matches several places.',
        ], $this->get(ImportLogReports::class)->forLog(1)->eventPlaceMatches);
    }

    #[Test]
    public function matchedCategoriesNameTheTitleOfTheirCategorySortedByType(): void
    {
        $this->assertSame(['schema:Museum' => 'Museum', 'schema:Park' => 'Park'], $this->get(ImportLogReports::class)->forLog(1)->matchedCategories);
    }

    #[Test]
    public function unmatchedCategoriesNameEachTypeOnceAlphabetically(): void
    {
        $this->assertSame(['schema:AmusementPark', 'schema:BusStop'], $this->get(ImportLogReports::class)->forLog(1)->unmatchedCategories);
    }

    #[Test]
    public function effectiveSettingsKeepScalarValuesOnly(): void
    {
        $this->assertSame(
            ['storagePid' => 11, 'import.thuecat.category.parent' => 'unset'],
            $this->get(ImportLogReports::class)->forLog(1)->effectiveSettings
        );
    }

    #[Test]
    public function logWithoutEntriesReportsNothing(): void
    {
        $report = $this->get(ImportLogReports::class)->forLog(3);

        $this->assertSame([], $report->summaryOfEntries);
        $this->assertSame(0, $report->countOfSavingEntries);
        $this->assertSame([], $report->listOfErrors);
        $this->assertSame([], $report->groupedWarnings);
        $this->assertSame([], $report->groupedNotices);
        $this->assertSame([], $report->eventPlaceMatches);
        $this->assertSame([], $report->effectiveSettings);
    }
}
