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

namespace WerkraumMedia\ThueCat\Domain\Repository\Backend;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogReport;

/**
 * Builds the report of a job's log in the database. A log holds an entry per record, so its entries are never
 * loaded one by one.
 */
#[Autoconfigure(public: true)]
class ImportLogReports
{
    protected const TABLE = 'tx_thuecat_import_log_entry';

    public function __construct(
        protected readonly ConnectionPool $connectionPool,
        protected readonly TcaSchemaFactory $tcaSchemaFactory,
    ) {
    }

    public function forLog(int $importLogUid): ImportLogReport
    {
        $summary = $this->summary($importLogUid);

        return new ImportLogReport(
            array_map(
                fn (array $row): string => 'Resource: ' . $this->stringOf($row['remote_id']) . ' Error: ' . $this->stringOf($row['message']),
                $this->distinctEntries($importLogUid, 'severity', 'error', ['remote_id', 'message'])
            ),
            $this->groupedWarnings($importLogUid),
            $this->groupedBySeverity($importLogUid, 'notice'),
            array_map(
                fn (array $row): string => 'Resource: ' . $this->stringOf($row['remote_id']) . ' ' . $this->stringOf($row['message']),
                $this->distinctEntries($importLogUid, 'type', 'referenceUnrelatable', ['remote_id', 'message'])
            ),
            $summary,
            array_sum(array_column($summary, 'total')),
            $this->tableTitles(array_keys($summary)),
            $this->eventPlaceMatches($importLogUid),
            $this->matchedCategories($importLogUid),
            $this->unmatchedCategories($importLogUid),
            $this->effectiveSettings($importLogUid),
        );
    }

    /**
     * Type order breaks ties, so one noisy type cannot bury another and the largest problem is read first.
     *
     * @return array<string, list<string>>
     */
    protected function groupedWarnings(int $importLogUid): array
    {
        $grouped = $this->groupedBySeverity($importLogUid, 'warning');
        uasort($grouped, static fn (array $a, array $b): int => count($b) <=> count($a));

        return $grouped;
    }

    /**
     * @return array<string, list<string>>
     */
    protected function groupedBySeverity(int $importLogUid, string $severity): array
    {
        $grouped = [];
        foreach ($this->distinctEntries($importLogUid, 'severity', $severity, ['type', 'remote_id', 'message']) as $row) {
            // Entries about the whole vocabulary name no resource and read fine on their message alone.
            $remoteId = $this->stringOf($row['remote_id']);
            $message = $this->stringOf($row['message']);
            $grouped[$this->stringOf($row['type'])][] = $remoteId === '' ? $message : $remoteId . ': ' . $message;
        }

        return $grouped;
    }

    /**
     * @return array<string, array{total: int, inserted: int, updated: int}>
     */
    protected function summary(int $importLogUid): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $rows = $queryBuilder
            ->select('table_name')
            ->addSelectLiteral(
                'COUNT(*) AS total',
                'SUM(' . $queryBuilder->quoteIdentifier('insertion') . ') AS inserted',
                'MIN(' . $queryBuilder->quoteIdentifier('uid') . ') AS first_uid'
            )
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('import_log', $queryBuilder->createNamedParameter($importLogUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('type', $queryBuilder->createNamedParameter('savingEntity'))
            )
            ->groupBy('table_name')
            ->orderBy('first_uid')
            ->executeQuery()
            ->fetchAllAssociative()
        ;

        $summary = [];
        foreach ($rows as $row) {
            $total = $this->intOf($row['total']);
            $inserted = $this->intOf($row['inserted']);
            $summary[$this->stringOf($row['table_name'])] = ['total' => $total, 'inserted' => $inserted, 'updated' => $total - $inserted];
        }

        return $summary;
    }

    /**
     * @param list<string> $tables
     *
     * @return array<string, string>
     */
    protected function tableTitles(array $tables): array
    {
        $titles = [];
        foreach ($tables as $table) {
            $titles[$table] = $this->tcaSchemaFactory->has($table) ? $this->tcaSchemaFactory->get($table)->getTitle() : '';
        }

        return $titles;
    }

    /**
     * @return list<string>
     */
    protected function eventPlaceMatches(int $importLogUid): array
    {
        $resolved = [];
        $unresolved = [];
        foreach ($this->distinctEntries($importLogUid, 'type', 'eventPlaceMatch', ['remote_id', 'message', 'record_uid']) as $row) {
            $line = $this->stringOf($row['remote_id']) . ': ' . $this->stringOf($row['message']);
            if ($this->intOf($row['record_uid']) > 0) {
                $resolved[] = $line;
                continue;
            }

            $unresolved[] = $line;
        }

        return array_merge($resolved, $unresolved);
    }

    /**
     * Titles are read live, so a renamed category shows its current title.
     *
     * @return array<string, string>
     */
    protected function matchedCategories(int $importLogUid): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $rows = $queryBuilder
            ->select('entry.remote_id', 'category.title')
            ->addSelectLiteral('MAX(' . $queryBuilder->quoteIdentifier('entry.uid') . ') AS last_uid')
            ->from(self::TABLE, 'entry')
            ->leftJoin(
                'entry',
                'sys_category',
                'category',
                $queryBuilder->expr()->eq('category.uid', $queryBuilder->quoteIdentifier('entry.record_uid'))
            )
            ->where(
                $queryBuilder->expr()->eq('entry.import_log', $queryBuilder->createNamedParameter($importLogUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('entry.type', $queryBuilder->createNamedParameter('categoryMatched'))
            )
            ->groupBy('entry.remote_id', 'category.title')
            ->orderBy('last_uid')
            ->executeQuery()
            ->fetchAllAssociative()
        ;

        // A type matched again in the same run names the category of its latest match.
        $matched = [];
        foreach ($rows as $row) {
            $matched[$this->stringOf($row['remote_id'])] = $this->stringOf($row['title']);
        }

        ksort($matched);

        return $matched;
    }

    /**
     * @return list<string>
     */
    protected function unmatchedCategories(int $importLogUid): array
    {
        $unmatched = array_map(
            fn (array $row): string => $this->stringOf($row['remote_id']),
            $this->distinctEntries($importLogUid, 'type', 'categoryUnmatched', ['remote_id'])
        );
        sort($unmatched);

        return $unmatched;
    }

    /**
     * The first summary of the run; logs written before summaries existed have none.
     *
     * @return array<string, string|int>
     */
    protected function effectiveSettings(int $importLogUid): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $context = $queryBuilder
            ->select('context')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('import_log', $queryBuilder->createNamedParameter($importLogUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('type', $queryBuilder->createNamedParameter('effectiveSettings'))
            )
            ->orderBy('uid')
            ->executeQuery()
            ->fetchOne()
        ;

        $decoded = json_decode($this->stringOf($context), true);
        if (!is_array($decoded)) {
            return [];
        }

        /** @var array<string, mixed> $decoded */
        $settings = [];
        foreach ($decoded as $name => $value) {
            if (is_string($value) || is_int($value)) {
                $settings[$name] = $value;
            }
        }

        return $settings;
    }

    /**
     * Each combination of the given columns once, in the order the run first wrote it.
     *
     * @param list<string> $columns
     *
     * @return list<array<string, mixed>>
     */
    protected function distinctEntries(int $importLogUid, string $column, string $value, array $columns): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);

        return $queryBuilder
            ->select(...$columns)
            ->addSelectLiteral('MIN(' . $queryBuilder->quoteIdentifier('uid') . ') AS first_uid')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('import_log', $queryBuilder->createNamedParameter($importLogUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq($column, $queryBuilder->createNamedParameter($value))
            )
            ->groupBy(...$columns)
            ->orderBy('first_uid')
            ->executeQuery()
            ->fetchAllAssociative()
        ;
    }

    protected function intOf(mixed $value): int
    {
        /** @var int|string $value counts and uids, which some drivers deliver as strings */
        return (int)$value;
    }

    protected function stringOf(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }
}
