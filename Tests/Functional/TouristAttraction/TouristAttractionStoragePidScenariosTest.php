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

namespace WerkraumMedia\ThueCat\Tests\Functional\TouristAttraction;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFrontendTestCase;

/**
 * storagePid (CE pages) and filter (CE flexform) each restrict independently;
 * storagePid only when actually set, else extbase's pid 0 would hide everything.
 * Records: Stadtmuseum Erfurt (pid 11, town 1), Goethehaus Weimar (pid 11,
 * town 2), Other Pid Erfurt (pid 12, town 1).
 */
final class TouristAttractionStoragePidScenariosTest extends AbstractFrontendTestCase
{
    protected function getDataSetFileName(): string
    {
        $this->markTestSkipped('The place frontend replaces the attraction frontend in 12.2 and 12.3.');
    }

    #[Test]
    public function storagePidWithoutFilterBehavesLikeTheListPlugin(): void
    {
        // pages=11, no filter -> every pid 11 record, nothing from pid 12.
        $body = $this->render(20);

        $this->assertStringContainsString('Stadtmuseum Erfurt', $body);
        $this->assertStringContainsString('Goethehaus Weimar', $body);
        $this->assertStringNotContainsString('Other Pid Erfurt', $body);
    }

    #[Test]
    public function noStoragePidAndNoFilterRendersEverything(): void
    {
        // pages empty, no filter -> records from any pid, unrestricted.
        $body = $this->render(21);

        $this->assertStringContainsString('Stadtmuseum Erfurt', $body);
        $this->assertStringContainsString('Goethehaus Weimar', $body);
        $this->assertStringContainsString('Other Pid Erfurt', $body);
    }

    #[Test]
    public function storagePidWithFilterLimitsByBoth(): void
    {
        // pages=11 AND towns=1 -> Erfurt on pid 11 only.
        $body = $this->render(22);

        $this->assertStringContainsString('Stadtmuseum Erfurt', $body);
        $this->assertStringNotContainsString('Goethehaus Weimar', $body);
        $this->assertStringNotContainsString('Other Pid Erfurt', $body);
    }

    #[Test]
    public function filterWithoutStoragePidIgnoresThePid(): void
    {
        // towns=1, no pages -> every town 1 record, any pid.
        $body = $this->render(23);

        $this->assertStringContainsString('Stadtmuseum Erfurt', $body);
        $this->assertStringContainsString('Other Pid Erfurt', $body);
        $this->assertStringNotContainsString('Goethehaus Weimar', $body);
    }

    private function render(int $pageId): string
    {
        $request = new InternalRequest()->withPageId($pageId);
        return $this->executeFrontendSubRequestAndReturnBody($request);
    }
}
