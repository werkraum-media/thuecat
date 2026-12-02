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

namespace WerkraumMedia\ThueCat\Tests\Unit\Domain\Model\Frontend\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Dto\PlaceDemand;

final class PlaceDemandTest extends TestCase
{
    #[Test]
    public function queryParametersNeverCarryTheSortOrder(): void
    {
        $demand = new PlaceDemand();
        $demand->setSortBy('sorting');
        $demand->setTowns([1]);

        $this->assertSame(['towns' => '1'], $demand->getQueryParameters());
    }

    #[Test]
    public function filterStateCarriesTheFacetMask(): void
    {
        $demand = new PlaceDemand();
        $demand->setFacets(6);

        $this->assertSame(['facets' => 6], $demand->getFilterState());
    }

    #[Test]
    public function filterStateOmitsAnEmptyFacetMask(): void
    {
        $this->assertSame([], new PlaceDemand()->getFilterState());
    }
}
