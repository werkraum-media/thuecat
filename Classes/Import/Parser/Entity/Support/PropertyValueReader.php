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
 * Indexes schema:PropertyValue nodes by their name. Upstream names them in
 * German only, so the German name is the key whatever language is imported.
 */
class PropertyValueReader
{
    /**
     * The first node of a name wins.
     *
     * @return array<string, array<string, mixed>>
     */
    public function byName(mixed $value): array
    {
        if (!is_array($value) || $value === []) {
            return [];
        }

        $reader = new LocalisedValueReader();
        $nodes = [];
        foreach (array_is_list($value) ? $value : [$value] as $node) {
            if (!is_array($node)) {
                continue;
            }

            $name = $reader->read($node['schema:name'] ?? null, 'de');
            if ($name !== '' && !isset($nodes[$name])) {
                /** @var array<string, mixed> $node JSON-LD nodes are string-keyed. */
                $nodes[$name] = $node;
            }
        }

        return $nodes;
    }
}
