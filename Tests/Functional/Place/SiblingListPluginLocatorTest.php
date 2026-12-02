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

namespace WerkraumMedia\ThueCat\Tests\Functional\Place;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFrontendTestCase;

/**
 * The resolver is exercised through the rendered search form: a list on the page
 * makes the form stay (action -> same page) and a filtered list hides+locks its
 * preset fields.
 */
final class SiblingListPluginLocatorTest extends AbstractFrontendTestCase
{
    protected function getDataSetFileName(): string
    {
        return 'PlacesForResolver.php';
    }

    protected function getRenderingTypoScript(): string
    {
        return 'ResolverRendering.typoscript';
    }

    #[Test]
    public function filteredListOnPageHidesTheLockedTownAndKeepsFormOnPage(): void
    {
        $body = $this->render(10);

        $this->assertMatchesRegularExpression('#<input type="hidden" name="tx_thuecat_placelist\[demand\]\[towns\]\[\d*\]" value="1"#', $body);
        $this->assertStringNotContainsString('<select', $body);
        $this->assertMatchesRegularExpression('#<form[^>]+action="[^"]*/filtered-combined/[^"]*"#', $body);
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function facetPresetLists(): iterable
    {
        yield 'tourist attractions' => [81, '/preset-81/'];
        yield 'gastronomy' => [82, '/preset-82/'];
        yield 'lodging' => [83, '/preset-83/'];
        yield 'shopping' => [84, '/preset-84/'];
        yield 'meeting venues' => [85, '/preset-85/'];
    }

    #[Test]
    #[DataProvider('facetPresetLists')]
    public function facetPresetListOnPageHidesTheLockedTownAndKeepsFormOnPage(int $pageId, string $slug): void
    {
        $body = $this->render($pageId);

        $this->assertMatchesRegularExpression('#<input type="hidden" name="tx_thuecat_placelist\[demand\]\[towns\]\[\d*\]" value="1"#', $body);
        $this->assertMatchesRegularExpression('#<form[^>]+action="[^"]*' . $slug . '[^"]*"#', $body);
    }

    #[Test]
    public function plainListOnPageKeepsTownSelectableAndFormOnPage(): void
    {
        $body = $this->render(20);

        $this->assertStringContainsString('<select', $body);
        $this->assertMatchesRegularExpression('#<form[^>]+action="[^"]*/plain-combined/[^"]*"#', $body);
    }

    #[Test]
    public function townOptionsAreScopedToTheListStorage(): void
    {
        // List restricted to folder 11: only towns with a place there are
        // offered. Gera lives in folder 12; Jena in 11 but has no place.
        $body = $this->render(70);

        $this->assertStringContainsString('>Erfurt</option>', $body);
        $this->assertStringContainsString('>Weimar</option>', $body);
        $this->assertStringNotContainsString('>Gera</option>', $body);
        $this->assertStringNotContainsString('>Jena</option>', $body);
    }

    #[Test]
    public function searchWithoutListTargetsTheConfiguredCentralSearchPage(): void
    {
        $body = $this->render(30);

        // No list here -> form falls back to the settings central pid (page 40),
        // i.e. NOT the current page 30.
        $this->assertMatchesRegularExpression('#<form[^>]+action="[^"]*/central-search/[^"]*"#', $body);
        $this->assertDoesNotMatchRegularExpression('#<form[^>]+action="[^"]*/search-only/[^"]*"#', $body);
    }

    #[Test]
    public function locksEachPresetTownAsItsOwnHiddenInput(): void
    {
        $body = $this->render(60);

        $this->assertMatchesRegularExpression('#name="tx_thuecat_placelist\[demand\]\[towns\]\[0\]" value="1"#', $body);
        $this->assertMatchesRegularExpression('#name="tx_thuecat_placelist\[demand\]\[towns\]\[1\]" value="2"#', $body);
        $this->assertStringNotContainsString('<select', $body);
    }

    #[Test]
    public function readsTheTranslatedFilteredPresetForTheRequestedLanguage(): void
    {
        // default language locks Erfurt (town 1); the en overlay locks Weimar (2).
        $lockedTown = '#<input type="hidden" name="tx_thuecat_placelist\[demand\]\[towns\]\[\d*\]" value="%d"#';

        $this->assertMatchesRegularExpression(sprintf($lockedTown, 1), $this->render(50));
        $this->assertMatchesRegularExpression(sprintf($lockedTown, 2), $this->render(50, 1));
    }

    private function render(int $pageId, int $language = 0): string
    {
        $request = new InternalRequest()->withPageId($pageId);
        if ($language > 0) {
            $request = $request->withLanguageId($language);
        }

        return $this->executeFrontendSubRequestAndReturnBody($request);
    }
}
