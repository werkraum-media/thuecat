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

namespace WerkraumMedia\ThueCat\Import\Parser\Entity\Support;

/**
 * Expands a CURIE to its ontology URI. Hardcoded because the parse path only
 * ever sees `@graph`; the payload's `@context` is discarded before that.
 */
class CurieExpander
{
    protected const BASE_BY_PREFIX = [
        'thuecat' => 'https://thuecat.org/ontology/thuecat/1.0/',
    ];

    public function expand(string $curie): ?string
    {
        $separator = strpos($curie, ':');
        if ($separator === false) {
            return null;
        }

        $base = self::BASE_BY_PREFIX[substr($curie, 0, $separator)] ?? null;
        $localPart = substr($curie, $separator + 1);
        if ($base === null || $localPart === '') {
            return null;
        }

        return $base . $localPart;
    }

    /**
     * An unknown base has no prefix to write, so the URI stays as delivered.
     */
    public function compact(string $uri): string
    {
        foreach (self::BASE_BY_PREFIX as $prefix => $base) {
            if (str_starts_with($uri, $base)) {
                return $prefix . ':' . substr($uri, strlen($base));
            }
        }

        return $uri;
    }
}
