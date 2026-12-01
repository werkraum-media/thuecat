<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS extension "thuecat".
 *
 * Copyright (C) werkraum-media <https://werkraum-media.de/>
 * Copyright (C) 2021 Daniel Siepmann <coding@daniel-siepmann.de>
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

namespace WerkraumMedia\ThueCat\Tests\Unit\Domain\Model\Backend;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportConfiguration;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLog;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\CategoryUnmatched;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\EventPlaceMatch;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\ReferenceSkipped;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\SavingEntity;

final class ImportLogTest extends TestCase
{
    #[Test]
    public function returnsConfigurationIfSet(): void
    {
        $configuration = new ImportConfiguration();
        $subject = new ImportLog($configuration);

        $this->assertSame($configuration, $subject->getConfiguration());
    }

    #[Test]
    public function returnsNullForConfigurationIfNotSet(): void
    {
        $subject = new ImportLog();

        $this->assertNull($subject->getConfiguration());
    }

    #[Test]
    public function returnsConfigurationUidIfSet(): void
    {
        $configuration = new ImportConfiguration();
        $configuration->_setProperty('uid', 10);

        $subject = new ImportLog($configuration);

        $this->assertSame(10, $subject->getConfigurationUid());
    }

    #[Test]
    public function returnsZeroForConfigurationIfNotSet(): void
    {
        $subject = new ImportLog();

        $this->assertSame(0, $subject->getConfigurationUid());
    }

    #[Test]
    public function summaryOfEntriesSplitsInsertedAndUpdatedPerTable(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->savingEntry('tx_events_domain_model_event', true));
        $subject->addEntry($this->savingEntry('tx_events_domain_model_event', false));
        $subject->addEntry($this->savingEntry('tx_events_domain_model_event', false));
        $subject->addEntry($this->savingEntry('tx_thuecat_organisation', true));

        $this->assertSame([
            'tx_events_domain_model_event' => ['total' => 3, 'inserted' => 1, 'updated' => 2],
            'tx_thuecat_organisation' => ['total' => 1, 'inserted' => 1, 'updated' => 0],
        ], $subject->getSummaryOfEntries());
    }

    #[Test]
    public function listOfErrorsHoldsNoWarnings(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->entryWithSeverity('warning', 'remote-a', 'Skipped reference'));

        $this->assertSame([], $subject->getListOfErrors(), 'Warnings are grouped by type of their own.');
    }

    #[Test]
    public function listOfErrorsHidesWarningsWhenErrorsArePresent(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->entryWithSeverity('warning', 'remote-a', 'Skipped reference'));
        $subject->addEntry($this->entryWithSeverity('error', 'remote-b', 'Mapping failed'));

        $this->assertSame(['Resource: remote-b Error: Mapping failed'], $subject->getListOfErrors(), 'Errors take precedence: a run with both shows only what blocks it.');
    }

    #[Test]
    public function unmatchedCategoriesNameEachTypeOnceAlphabetically(): void
    {
        $subject = new ImportLog();
        foreach (['schema:BusStop', 'schema:AmusementPark', 'schema:BusStop'] as $type) {
            $entry = new ReflectionClass(CategoryUnmatched::class)->newInstanceWithoutConstructor();
            $entry->_setProperty('remoteId', $type);
            $subject->addEntry($entry);
        }

        $this->assertSame(['schema:AmusementPark', 'schema:BusStop'], $subject->getUnmatchedCategories(), 'A job collects the entries of every root that met the type.');
    }

    #[Test]
    public function hasErrorsStaysFalseForWarningsOnly(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->entryWithSeverity('warning', 'remote-a', 'Skipped reference'));

        $this->assertFalse($subject->hasErrors(), 'A warning must not mark the row as danger; it is not a failure.');
    }

    #[Test]
    public function groupedNoticesCollectsNoticesOnlyByType(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->typedEntry('vocabularyStale', 'warning', '', 'Vocabulary is 20 days old'));
        $subject->addEntry($this->typedEntry('categoryWithoutHierarchy', 'notice', 'thuecat:Studio', 'Stays flat'));

        $this->assertSame(['categoryWithoutHierarchy' => ['thuecat:Studio: Stays flat']], $subject->getGroupedNotices());
    }

    #[Test]
    public function groupedWarningsCollectsWarningsByTypeTheLargestTypeFirst(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->typedEntry('vocabularyStale', 'warning', '', 'Vocabulary is 20 days old'));
        $subject->addEntry($this->typedEntry('categoryWithoutHierarchy', 'notice', 'thuecat:Studio', 'Stays flat'));
        $subject->addEntry($this->typedEntry('referenceSkipped', 'warning', 'remote-a', 'HTTP 404'));
        $subject->addEntry($this->typedEntry('referenceSkipped', 'warning', 'remote-b', 'HTTP 410'));

        $this->assertSame([
            'referenceSkipped' => ['remote-a: HTTP 404', 'remote-b: HTTP 410'],
            'vocabularyStale' => ['Vocabulary is 20 days old'],
        ], $subject->getGroupedWarnings());
    }

    #[Test]
    public function groupedWarningsSurviveARunThatAlsoErrored(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->typedEntry('vocabularyStale', 'warning', '', 'Vocabulary is 20 days old'));
        $subject->addEntry($this->entryWithSeverity('error', 'remote-b', 'Mapping failed'));

        $this->assertSame(['vocabularyStale' => ['Vocabulary is 20 days old']], $subject->getGroupedWarnings(), 'An error elsewhere '
        . 'must not hide why the vocabulary was stale.');
    }

    #[Test]
    public function groupedWarningsDeduplicatesRepeatedMessages(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->typedEntry('referenceSkipped', 'warning', 'remote-a', 'HTTP 404'));
        $subject->addEntry($this->typedEntry('referenceSkipped', 'warning', 'remote-a', 'HTTP 404'));

        $this->assertSame(['referenceSkipped' => ['remote-a: HTTP 404']], $subject->getGroupedWarnings());
    }

    #[Test]
    public function groupedNoticesIgnoresDebugAndInfo(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->typedEntry('categoryParentChosen', 'debug', 'schema:Museum', 'Placed beneath Place'));
        $subject->addEntry($this->typedEntry('categoryMatched', 'info', 'schema:Museum', 'Matched'));

        $this->assertSame([], $subject->getGroupedNotices(), 'Debug fires once per branching class per run; it would drown the column.');
    }

    #[Test]
    public function groupedNoticesDeduplicatesRepeatedMessages(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->typedEntry('categoryWithoutHierarchy', 'notice', 'thuecat:Studio', 'Stays flat'));
        $subject->addEntry($this->typedEntry('categoryWithoutHierarchy', 'notice', 'thuecat:Studio', 'Stays flat'));

        $this->assertSame(['categoryWithoutHierarchy' => ['thuecat:Studio: Stays flat']], $subject->getGroupedNotices(), 'The same class recurs on every record carrying it.');
    }

    /**
     * The template renders the listing behind an f:if on this accessor, so an
     * empty list is what keeps a run without attempts free of one.
     */
    #[Test]
    public function runWithoutMatchAttemptsListsNoMatches(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->typedEntry('categoryMatched', 'info', 'schema:Museum', 'Matched'));

        $this->assertSame([], $subject->getEventPlaceMatches());
    }

    #[Test]
    public function resolvedMatchesAreListedBeforeUnresolvedOnes(): void
    {
        $subject = new ImportLog();
        $subject->addEntry($this->eventPlaceMatch('event-b', 'Name matches no place.', 0));
        $subject->addEntry($this->eventPlaceMatch('event-a', 'Related by reference.', 7));

        $this->assertSame([
            'event-a: Related by reference.',
            'event-b: Name matches no place.',
        ], $subject->getEventPlaceMatches());
    }

    private function eventPlaceMatch(string $remoteId, string $message, int $recordUid): EventPlaceMatch
    {
        $entry = new EventPlaceMatch();
        $entry->_setProperty('severity', 'info');
        $entry->_setProperty('remoteId', $remoteId);
        $entry->_setProperty('message', $message);
        $entry->_setProperty('recordUid', $recordUid);

        return $entry;
    }

    private function typedEntry(
        string $type,
        string $severity,
        string $remoteId,
        string $message
    ): TypedLogEntry {
        $entry = new TypedLogEntry($type);
        $entry->_setProperty('severity', $severity);
        $entry->_setProperty('remoteId', $remoteId);
        $entry->_setProperty('message', $message);

        return $entry;
    }

    private function entryWithSeverity(string $severity, string $remoteId, string $message): ImportLogEntry
    {
        $entry = new ReflectionClass(ReferenceSkipped::class)->newInstanceWithoutConstructor();
        $entry->_setProperty('severity', $severity);
        $entry->_setProperty('remoteId', $remoteId);
        $entry->_setProperty('message', $message);

        return $entry;
    }

    private function savingEntry(string $table, bool $insertion): SavingEntity
    {
        // Bypass the entity-dependent constructor; set the DB-hydrated fields directly.
        $entry = new ReflectionClass(SavingEntity::class)->newInstanceWithoutConstructor();
        $entry->_setProperty('tableName', $table);
        $entry->_setProperty('insertion', $insertion ? 1 : 0);

        return $entry;
    }
}
