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

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\SysCategory;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WerkraumMedia\ThueCat\Import\ImportLogger;
use WerkraumMedia\ThueCat\Import\SysCategory\LongestChainStrategy;
use WerkraumMedia\ThueCat\Import\SysCategory\ParentStrategies;

final class ParentStrategiesTest extends TestCase
{
    private function strategies(): ParentStrategies
    {
        return new ParentStrategies(
            new LongestChainStrategy(),
            $this->createStub(ImportLogger::class)
        );
    }

    #[Test]
    public function placesCategoriesUnderWhatAVisitorCameToSee(): void
    {
        $this->assertSame('preferredRoot:schema:TouristAttraction|schema:Place', $this->strategies()->forTable('tx_thuecat_place')->name());
    }

    #[Test]
    public function givesPlacesAndEventsDifferentStrategies(): void
    {
        $strategies = $this->strategies();

        $this->assertNotSame($strategies->forTable('tx_thuecat_place')->name(), $strategies->forTable('tx_events_domain_model_event')->name(), 'What a parent should be depends on what the record is.');
    }

    #[Test]
    public function reusesOneStrategyPerTable(): void
    {
        $strategies = $this->strategies();

        $this->assertSame($strategies->forTable('tx_thuecat_place'), $strategies->forTable('tx_thuecat_place'));
    }

    #[Test]
    public function fallsBackToTheDeepestBranchForATableWithNoRule(): void
    {
        $this->assertSame('longestChain', $this->strategies()->forTable('tx_thuecat_organisation')->name());
    }
}
