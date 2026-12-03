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

// Infection counts any failing test process as a kill, also one that died before it tested anything. A test the
// testing framework itself aborts says nothing about the mutant, so such a kill fails the run.
// Usage: php Build/Scripts/check-fake-kills.php var/infection/infection.json

ini_set('memory_limit', '-1');

$report = json_decode((string)file_get_contents($argv[1] ?? ''), true, 512, JSON_THROW_ON_ERROR);
if (!is_array($report) || !is_array($report['killed'] ?? null)) {
    fwrite(STDERR, 'The report carries no killed mutants.' . PHP_EOL);
    exit(1);
}

$fakes = [];
foreach ($report['killed'] as $mutant) {
    $output = is_array($mutant) ? ($mutant['processOutput'] ?? null) : null;
    if (!is_string($output)) {
        continue;
    }

    // The first frame of the first error's trace is where it was thrown.
    $pattern = '~^There (?:was|were) \d+ errors?:\s+1\) \N+\R(\N*)(?:\R(?!/)\N*)*\R(/\S+\.php):\d+$~m';
    if (preg_match($pattern, $output, $matches) === 1 && str_contains($matches[2], '/typo3/testing-framework/')) {
        // Instance paths differ per test class and process.
        $message = (string)preg_replace('~/\S+~', '…', $matches[1]);
        $fakes[$message] = ($fakes[$message] ?? 0) + 1;
    }
}

foreach ($fakes as $message => $count) {
    printf('%d fake kill(s), the testing framework aborted the test: %s' . PHP_EOL, $count, $message);
}

exit($fakes === [] ? 0 : 1);
