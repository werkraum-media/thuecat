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
use WerkraumMedia\ThueCat\Domain\Model\Frontend\AccommodationUnit;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\AdditionalDescription;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Address;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Certification;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\ChargingPoint;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Dto\PlaceDemand;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Offer;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Parking;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\ParkingSpace;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Place;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\PlaceFact;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\PriceSpecification;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\PublicTransportDistance;
use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;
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
    public function findsPlacesCarryingAnyOfTheDemandedFacets(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Place/PlacesByFacet.csv');

        $demand = new PlaceDemand();
        $demand->setFacets(PlaceFacet::Gastronomy->bit() | PlaceFacet::Lodging->bit());

        $titles = [];
        foreach ($this->get(PlaceRepository::class)->findByDemand($demand) as $place) {
            $titles[] = $place->getTitle();
        }

        $this->assertSame(['Hotel', 'Hotel mit Restaurant', 'Restaurant'], $titles);
    }

    #[Test]
    public function findsEveryPlaceWithoutDemandedFacets(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Place/PlacesByFacet.csv');

        $titles = [];
        foreach ($this->get(PlaceRepository::class)->findByDemand(new PlaceDemand()) as $place) {
            $titles[] = $place->getTitle();
        }

        $this->assertSame(['Hotel', 'Hotel mit Restaurant', 'Museum', 'Restaurant', 'Spielplatz'], $titles);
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

    #[Test]
    public function hydratesEveryInlineChild(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Place/PlaceWithChildren.csv');

        $place = $this->get(PlaceRepository::class)->findByUid(1);
        $this->assertInstanceOf(Place::class, $place);

        $this->assertSame([
            'addresses' => ['Domplatz 1'],
            'opening hours' => 1,
            'special opening hours' => 1,
            'public transport distances' => ['thuecat:CityBus', 'thuecat:Train'],
            'offers' => [['Eintritt' => [8.5, 4.0]]],
            'parking facilities' => [['Parkhaus am Dom', 1, [12]]],
            'parking spaces' => [40],
            'accommodation units' => ['Doppelzimmer'],
            'charging points' => ['Typ 2'],
            'certifications' => ['Reisen für Alle'],
            'additional descriptions' => [['tourism:SustainabilityText' => 'Nachhaltig']],
            'facts' => [['thuecat:startOfConstruction' => '1890'], ['schema:slogan' => 'Ein Erlebnis']],
        ], [
            'addresses' => array_map(
                static fn (Address $address): string => $address->getStreet(),
                $place->getAddressInline()->toArray()
            ),
            'opening hours' => $place->getOpeningHoursInline()->count(),
            'special opening hours' => $place->getSpecialOpeningHoursInline()->count(),
            'public transport distances' => array_map(
                static fn (PublicTransportDistance $distance): string => $distance->getMeansOfTransport(),
                $place->getPublicTransportDistancesInline()->toArray()
            ),
            'offers' => array_map(
                static fn (Offer $offer): array => [
                    $offer->getTitle() => array_map(
                        static fn (PriceSpecification $price): float => $price->getPrice(),
                        $offer->getPriceSpecificationsInline()->toArray()
                    ),
                ],
                $place->getOffersInline()->toArray()
            ),
            'parking facilities' => array_map(
                static fn (Parking $parking): array => [
                    $parking->getTitle(),
                    $parking->getOpeningHoursInline()->count(),
                    array_map(
                        static fn (ParkingSpace $space): int => $space->getSpaces(),
                        $parking->getParkingSpacesInline()->toArray()
                    ),
                ],
                $place->getParkingInline()->toArray()
            ),
            'parking spaces' => array_map(
                static fn (ParkingSpace $space): int => $space->getSpaces(),
                $place->getParkingSpacesInline()->toArray()
            ),
            'accommodation units' => array_map(
                static fn (AccommodationUnit $unit): string => $unit->getTitle(),
                $place->getAccommodationUnitsInline()->toArray()
            ),
            'charging points' => array_map(
                static fn (ChargingPoint $point): string => $point->getPlugType(),
                $place->getChargingPointsInline()->toArray()
            ),
            'certifications' => array_map(
                static fn (Certification $certification): string => $certification->getTitle(),
                $place->getCertificationsInline()->toArray()
            ),
            'additional descriptions' => array_map(
                static fn (AdditionalDescription $description): array => [
                    $description->getDescriptionType() => $description->getText(),
                ],
                $place->getAdditionalDescriptionsInline()->toArray()
            ),
            'facts' => array_map(
                static fn (PlaceFact $fact): array => [$fact->getProperty() => $fact->getValue()],
                $place->getFactsInline()->toArray()
            ),
        ]);
    }
}
