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

namespace WerkraumMedia\ThueCat\Tests\Functional\EventsImport;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\DateTimeAspect;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractImportTestCase;

// End-to-end import test: stages a static-URL ImportConfiguration that points
// at the Kreuzchor JSON-LD fixture, runs the Importer, and asserts that the
// event row plus its single child Date row land in the ext:events tables
// with the FK wired correctly. Proves the EventEntity → DateEntity →
// Resolver → DataHandler chain works through the existing pipeline.
final class EventImportTest extends AbstractImportTestCase
{
    // Override fixture roots: events fixtures live under the events test tree,
    // not the legacy thuecat one. The Guzzle fixtures sit under
    // EventsImport/Fixtures/Guzzle/ keyed by host + path.
    protected string $fixtureGuzzleBase = __DIR__ . '/Fixtures/Guzzle';

    protected string $fixtureDomain = 'cdb.int.thuecat.org';

    protected string $fixturePath = 'api/resources';

    #[Test]
    public function importsKreuzchorEventWithSingleDate(): void
    {
        $this->getContainer()->get(Context::class)->setAspect(
            'date',
            new DateTimeAspect(new DateTimeImmutable('2026-11-20T00:00:00+01:00'))
        );
        $this->importPHPDataSet(__DIR__ . '/Fixtures/EventImportKreuzchorPreState.php');
        $this->expectFetch('e_19542-hubev.json');

        $this->importJob(1);

        $this->assertPHPDataSet(__DIR__ . '/Assertions/EventImportKreuzchor.php');
    }

    #[Test]
    public function reimportDeletesOccurrencesTheScheduleNoLongerProduces(): void
    {
        $this->getContainer()->get(Context::class)->setAspect(
            'date',
            new DateTimeAspect(new DateTimeImmutable('2026-11-20T00:00:00+01:00'))
        );
        $this->importPHPDataSet(__DIR__ . '/Fixtures/EventReimportStaleDatesPreState.php');
        $this->expectFetch('e_19542-hubev.json');

        $this->importJob(1);

        $this->assertPHPDataSet(__DIR__ . '/Assertions/EventReimportStaleDates.php');
    }

    #[Test]
    public function reimportLeavesDatesOfEventsOutsideTheRunUntouched(): void
    {
        $this->getContainer()->get(Context::class)->setAspect(
            'date',
            new DateTimeAspect(new DateTimeImmutable('2026-11-20T00:00:00+01:00'))
        );
        $this->importPHPDataSet(__DIR__ . '/Fixtures/EventReimportOtherEventPreState.php');
        $this->expectFetch('e_19542-hubev.json');

        $this->importJob(1);

        $this->assertPHPDataSet(__DIR__ . '/Assertions/EventReimportOtherEvent.php');
    }

    #[Test]
    public function reimportDeletesAnOccurrenceThatBecameExcepted(): void
    {
        $this->getContainer()->get(Context::class)->setAspect(
            'date',
            new DateTimeAspect(new DateTimeImmutable('2026-12-01T00:00:00+00:00'))
        );
        $this->importPHPDataSet(__DIR__ . '/Fixtures/EventReimportExceptedDatePreState.php');
        $this->expectFetch('e_7cbe5bb1-tdm.json');

        $this->importJob(1);

        $this->assertPHPDataSet(__DIR__ . '/Assertions/EventReimportExceptedDate.php');
    }

    #[Test]
    public function reimportDeletesOccurrencesAfterAShortenedSeriesEnd(): void
    {
        $this->getContainer()->get(Context::class)->setAspect(
            'date',
            new DateTimeAspect(new DateTimeImmutable('2026-12-01T00:00:00+00:00'))
        );
        $this->importPHPDataSet(__DIR__ . '/Fixtures/EventReimportShortenedSeriesPreState.php');
        $this->expectFetch('e_7cbe5bb1-shortened-tdm.json');

        $this->importJob(1);

        $this->assertPHPDataSet(__DIR__ . '/Assertions/EventReimportShortenedSeries.php');
    }

    #[Test]
    public function logsSkippedScheduleDayAsWarningWithoutFailingTheRun(): void
    {
        $this->getContainer()->get(Context::class)->setAspect(
            'date',
            new DateTimeAspect(new DateTimeImmutable('2026-12-01T00:00:00+00:00'))
        );
        $this->importPHPDataSet(__DIR__ . '/Fixtures/EventReimportExceptedDatePreState.php');
        $this->expectFetch('e_7cbe5bb1-tdm.json');

        $this->importJob(1);

        $this->assertWarnsWithoutError();
        $this->assertSame([
            [
                'type' => 'scheduleDaySkipped',
                'severity' => 'warning',
                'table_name' => 'tx_events_domain_model_event',
                'remote_id' => 'https://thuecat.org/resources/e_7cbe5bb1-160b-4916-802c-c64dd2f1bf9e-tdm',
                'message' => 'Skipped schedule day(s) "PublicHolidays": no date series can be built from them.',
                'context' => '{"days":["PublicHolidays"]}',
            ],
        ], $this->getLogEntriesOfType('scheduleDaySkipped'));
        $this->assertSame([], $this->getLogEntriesOfType('scheduleDayDropped'));
    }
}
