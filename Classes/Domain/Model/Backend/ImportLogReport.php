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

namespace WerkraumMedia\ThueCat\Domain\Model\Backend;

/**
 * The log of one job as the imports module shows it. Every list names each message once, so its size follows the
 * distinct problems of a run, not its number of records.
 */
final readonly class ImportLogReport
{
    /**
     * @param list<string> $listOfErrors
     * @param array<string, list<string>> $groupedWarnings keyed by entry type, the type with the most messages first
     * @param array<string, list<string>> $groupedNotices keyed by entry type
     * @param list<string> $unrelatableReferences
     * @param array<string, array{total: int, inserted: int, updated: int}> $summaryOfEntries keyed by table
     * @param array<string, string> $tableTitles label reference of each table in the summary
     * @param list<string> $eventPlaceMatches resolved ones first
     * @param array<string, string> $matchedCategories type → category title, sorted by type
     * @param list<string> $unmatchedCategories sorted
     * @param array<string, string|int> $effectiveSettings
     */
    public function __construct(
        public array $listOfErrors,
        public array $groupedWarnings,
        public array $groupedNotices,
        public array $unrelatableReferences,
        public array $summaryOfEntries,
        public int $countOfSavingEntries,
        public array $tableTitles,
        public array $eventPlaceMatches,
        public array $matchedCategories,
        public array $unmatchedCategories,
        public array $effectiveSettings,
    ) {
    }
}
