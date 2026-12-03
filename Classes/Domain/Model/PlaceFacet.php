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

namespace WerkraumMedia\ThueCat\Domain\Model;

/**
 * The facets a place's bitmask is built from, shared by the import that writes
 * the mask from the node's @type and the frontend that filters by it.
 *
 * Case order is the bit order and both are a stored contract: the position of a
 * case decides its bit, and the TCA checkbox items are rendered in the same
 * sequence. Append new members, never reorder or remove.
 */
enum PlaceFacet: string
{
    case TouristAttraction = 'tourist_attraction';
    case Gastronomy = 'gastronomy';
    case Lodging = 'lodging';
    case Shopping = 'shopping';
    case MeetingVenue = 'meeting_venue';

    public function bit(): int
    {
        return 1 << array_search($this, self::cases(), true);
    }

    public function label(): string
    {
        return 'LLL:EXT:thuecat/Resources/Private/Language/locallang_tca.xlf:tx_thuecat_place.facets.' . $this->value;
    }

    /**
     * The @type entries that set this facet. Upstream lists the whole class
     * chain, so a superclass signals every subclass.
     *
     * @return list<string>
     */
    public function signals(): array
    {
        return match ($this) {
            self::TouristAttraction => ['ttgds:PointOfInterest'],
            self::Gastronomy => ['schema:FoodEstablishment'],
            self::Lodging => ['schema:LodgingBusiness'],
            self::Shopping => ['schema:Store'],
            self::MeetingVenue => ['thuecat:MeetingCongress', 'thuecat:MeetingCongressHotel'],
        };
    }

    /**
     * @param list<string> $types
     *
     * @return list<self>
     */
    public static function forTypes(array $types): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $case): bool => array_intersect($case->signals(), $types) !== []
        ));
    }

    /**
     * @param list<string> $types
     */
    public static function maskForTypes(array $types): int
    {
        return array_reduce(
            self::forTypes($types),
            static fn (int $mask, self $case): int => $mask | $case->bit(),
            0
        );
    }

    /**
     * Every mask carrying at least one of the given facets, for queries that
     * offer no bitwise operator.
     *
     * @return list<int>
     */
    public static function masksSharingABitWith(int $facets): array
    {
        $masks = [0];
        foreach (self::cases() as $case) {
            foreach ($masks as $mask) {
                $masks[] = $mask | $case->bit();
            }
        }

        return array_values(array_filter($masks, static fn (int $mask): bool => ($mask & $facets) !== 0));
    }
}
