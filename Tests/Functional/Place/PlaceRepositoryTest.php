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
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Place;
use WerkraumMedia\ThueCat\Domain\Repository\Frontend\PlaceRepository;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFunctionalTestCase;

final class PlaceRepositoryTest extends AbstractFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->get(ConfigurationManagerInterface::class)->setRequest(
            new ServerRequest()->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
        );
    }

    #[Test]
    public function groupsTermsInUpstreamOrderAndRequestLanguage(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Place/PlaceWithTranslatedTerms.csv');
        $this->get(Context::class)->setAspect('language', new LanguageAspect(1, 1, LanguageAspect::OVERLAYS_MIXED));

        $place = $this->get(PlaceRepository::class)->findByUid(1);
        $this->assertInstanceOf(Place::class, $place);

        $groups = [];
        foreach ($place->getTermGroups() as $property => $terms) {
            foreach ($terms as $term) {
                $groups[$property][] = $term->getTitle();
            }
        }

        $this->assertSame([
            'schema:paymentAccepted' => ['Mastercard card', 'Cash'],
            'schema:servesCuisine' => ['Thuringian cuisine'],
        ], $groups);
    }
}
