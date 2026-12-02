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

use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFrontendTestCase;

/**
 * Page 10 ticks no facet, page 20 gastronomy and lodging.
 */
final class PlaceFacetListTest extends AbstractFrontendTestCase
{
    protected function getDataSetFileName(): string
    {
        return 'PlacesForFacets.php';
    }

    #[Test]
    public function listsThePlacesCarryingAnyTickedFacet(): void
    {
        $body = $this->executeFrontendSubRequestAndReturnBody($this->pageRequest(20));

        $this->assertStringContainsString('Ratskeller Erfurt', $body);
        $this->assertStringContainsString('Tagungshotel am Dom', $body);
        $this->assertStringContainsString('Hotel mit Restaurant', $body);
        $this->assertStringNotContainsString('Stadtmuseum Erfurt', $body);
        $this->assertStringNotContainsString('Spielplatz am Petersberg', $body);
    }

    #[Test]
    public function listsEveryPlaceWhenNoFacetIsTicked(): void
    {
        $body = $this->executeFrontendSubRequestAndReturnBody($this->pageRequest(10));

        $this->assertStringContainsString('Stadtmuseum Erfurt', $body);
        $this->assertStringContainsString('Tagungshotel am Dom', $body);
        $this->assertStringContainsString('Spielplatz am Petersberg', $body);
    }

    #[Test]
    public function requestParametersCannotWidenTheTickedFacets(): void
    {
        $request = $this->listDemandRequest(20, ['facets' => (string)PlaceFacet::TouristAttraction->bit()]);

        $body = $this->executeFrontendSubRequestAndReturnBody($request);

        $this->assertStringContainsString('Ratskeller Erfurt', $body);
        $this->assertStringNotContainsString('Stadtmuseum Erfurt', $body);
    }

    #[Test]
    public function requestParametersCannotNarrowAnUntickedList(): void
    {
        $request = $this->listDemandRequest(10, ['facets' => (string)PlaceFacet::MeetingVenue->bit()]);

        $body = $this->executeFrontendSubRequestAndReturnBody($request);

        $this->assertStringContainsString('Stadtmuseum Erfurt', $body);
    }

    #[Test]
    public function listItemsRenderVenueOutputForMeetingVenuesOnly(): void
    {
        $body = $this->executeFrontendSubRequestAndReturnBody($this->pageRequest(10));

        $this->assertSame(1, substr_count($body, 'data-venue="listItem"'));
        $this->assertStringContainsString('250', $this->renderedSection($this->pageRequest(10), 'venue', 'listItem'));
    }
}
