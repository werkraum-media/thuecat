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

namespace WerkraumMedia\ThueCat\Domain\Model\Backend;

use DateTimeImmutable;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity as Typo3AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\CategoryMatched;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\CategoryUnmatched;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\EffectiveSettings;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\EventPlaceMatch;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\ReferenceUnrelatable;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\SavingEntity;
use WerkraumMedia\ThueCat\Import\Repositories\SysCategoryRepository;

class ImportLog extends Typo3AbstractEntity
{
    /**
     * @var ObjectStorage<ImportLogEntry>
     */
    protected ObjectStorage $logEntries;

    protected ?DateTimeImmutable $crdate = null;

    public function __construct(
        protected ?ImportConfiguration $configuration = null
    ) {
        $this->logEntries = new ObjectStorage();
    }

    public function addEntry(ImportLogEntry $entry): void
    {
        $this->logEntries->attach($entry);
    }

    public function getConfiguration(): ?ImportConfiguration
    {
        return $this->configuration;
    }

    public function getConfigurationUid(): int
    {
        if ($this->configuration instanceof ImportConfiguration) {
            $uid = $this->configuration->getUid();
        }

        return $uid ?? 0;
    }

    /**
     * @return ObjectStorage<ImportLogEntry>
     */
    public function getEntries(): ObjectStorage
    {
        return $this->logEntries;
    }

    public function getCreated(): ?DateTimeImmutable
    {
        return $this->crdate;
    }

    /**
     * @return list<string>
     */
    public function getListOfErrors(): array
    {
        $errors = [];
        foreach ($this->getEntries() as $entry) {
            if ($entry->isError()) {
                $errors[] = 'Resource: ' . $entry->getRemoteId() . ' Error: ' . $entry->getMessage();
            }
        }

        return array_values(array_unique($errors));
    }

    /**
     * Keyed by entry type, the type with the most messages first, so one noisy type cannot bury another and the
     * largest problem is read first.
     *
     * @return array<string, list<string>>
     */
    public function getGroupedWarnings(): array
    {
        $grouped = $this->groupedBySeverity('warning');
        uasort($grouped, static fn (array $a, array $b): int => count($b) <=> count($a));

        return $grouped;
    }

    /**
     * @return array<string, list<string>>
     */
    public function getGroupedNotices(): array
    {
        return $this->groupedBySeverity('notice');
    }

    /**
     * @return array<string, list<string>>
     */
    protected function groupedBySeverity(string $severity): array
    {
        $grouped = [];

        foreach ($this->getEntries() as $entry) {
            if ($entry->getSeverity() !== $severity) {
                continue;
            }

            // remoteId names the class or resource the entry is about; entries
            // without one (vocabulary-wide) read fine on their message alone.
            $remoteId = $entry->getRemoteId();
            $grouped[$entry->getType()][] = $remoteId === ''
                ? $entry->getMessage()
                : $remoteId . ': ' . $entry->getMessage();
        }

        foreach ($grouped as $type => $messages) {
            $grouped[$type] = array_values(array_unique($messages));
        }

        return $grouped;
    }

    public function hasErrors(): bool
    {
        foreach ($this->getEntries() as $entry) {
            if ($entry->isError()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Persisted-record entries only, so the total matches the per-table summary.
     */
    public function getCountOfSavingEntries(): int
    {
        return count($this->getSavingEntries());
    }

    /**
     * Per-table counts, split into inserted (new) and updated records.
     *
     * @return array<string, array{total: int, inserted: int, updated: int}>
     */
    public function getSummaryOfEntries(): array
    {
        $summary = [];

        foreach ($this->getSavingEntries() as $entry) {
            $table = $entry->getRecordDatabaseTableName();
            $summary[$table] ??= ['total' => 0, 'inserted' => 0, 'updated' => 0];
            ++$summary[$table]['total'];
            ++$summary[$table][$entry->wasInsertion() ? 'inserted' : 'updated'];
        }

        return $summary;
    }

    /**
     * The label reference of each table records were written to, from its TCA title.
     *
     * @return array<string, string>
     */
    public function getTableTitles(): array
    {
        $schemas = GeneralUtility::makeInstance(TcaSchemaFactory::class);
        $titles = [];
        foreach (array_keys($this->getSummaryOfEntries()) as $table) {
            $titles[$table] = $schemas->has($table) ? $schemas->get($table)->getTitle() : '';
        }

        return $titles;
    }

    /**
     * The settings that governed this run. Empty for logs written before the
     * summary existed, so the module renders them unchanged.
     *
     * @return array<string, string|int>
     */
    public function getEffectiveSettings(): array
    {
        foreach ($this->getEntries() as $entry) {
            if ($entry instanceof EffectiveSettings) {
                return $entry->getSettings();
            }
        }

        return [];
    }

    /**
     * Matched types → current title (read live so renames show through), sorted.
     *
     * @return array<string, string>
     */
    public function getMatchedCategories(): array
    {
        $matched = [];
        foreach ($this->getEntries() as $entry) {
            if ($entry instanceof CategoryMatched) {
                $matched[$entry->getRemoteId()] = $this->categoryTitle($entry->getRecordUid());
            }
        }

        ksort($matched);
        return $matched;
    }

    /**
     * Unmatched category types for the report, each once, alphabetically.
     *
     * @return list<string>
     */
    public function getUnmatchedCategories(): array
    {
        $unmatched = [];
        foreach ($this->getEntries() as $entry) {
            if ($entry instanceof CategoryUnmatched) {
                $unmatched[] = $entry->getRemoteId();
            }
        }

        sort($unmatched);
        return array_values(array_unique($unmatched));
    }

    /**
     * Relations dropped because the referenced record parsed into a table the
     * bucket cannot relate to. Reported separately from errors and warnings:
     * upstream mixing kinds behind one property is data drift, and a run
     * carrying these is still a healthy run.
     *
     * @return list<string>
     */
    public function getUnrelatableReferences(): array
    {
        $messages = [];
        foreach ($this->getEntries() as $entry) {
            if ($entry instanceof ReferenceUnrelatable) {
                $messages[] = 'Resource: ' . $entry->getRemoteId() . ' ' . $entry->getMessage();
            }
        }

        return array_values(array_unique($messages));
    }

    /**
     * One line per attempt to relate an event to a place, resolved ones first,
     * so an editor sees what was related before what was not.
     *
     * @return list<string>
     */
    public function getEventPlaceMatches(): array
    {
        $resolved = [];
        $unresolved = [];
        foreach ($this->getEntries() as $entry) {
            if (!$entry instanceof EventPlaceMatch) {
                continue;
            }

            $line = $entry->getRemoteId() . ': ' . $entry->getMessage();
            if ($entry->isResolved()) {
                $resolved[] = $line;
                continue;
            }

            $unresolved[] = $line;
        }

        return array_merge($resolved, $unresolved);
    }

    protected function categoryTitle(int $uid): string
    {
        if ($uid <= 0) {
            return '';
        }

        // Entity is not DI-managed, so pull the repo on demand.
        return GeneralUtility::makeInstance(SysCategoryRepository::class)->findTitle($uid);
    }

    public function handledRemoteId(string $remoteId): bool
    {
        foreach ($this->logEntries as $entry) {
            if ($entry->getRemoteId() === $remoteId) {
                return true;
            }
        }

        return false;
    }

    public function merge(self $importLog): void
    {
        foreach ($importLog->getEntries() as $entry) {
            $this->addEntry($entry);
        }
    }

    /**
     * @return SavingEntity[]
     */
    protected function getSavingEntries(): array
    {
        return array_filter($this->logEntries->getArray(), fn (ImportLogEntry $entry): bool => $entry instanceof SavingEntity);
    }
}
