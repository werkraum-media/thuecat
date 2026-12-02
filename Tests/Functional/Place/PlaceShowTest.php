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

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFrontendTestCase;

final class PlaceShowTest extends AbstractFrontendTestCase
{
    // Related tables rendered field by field.
    private const array TABLES_RENDERED_IN_FULL = ['tx_thuecat_vocabulary_term', 'tx_thuecat_meeting_room'];

    private const array TECHNICAL_FIELDS = ['remote_id', 'slug', 'parentid', 'parenttable', 'origin_configuration_uid', 'origin_configuration_title', 'origin_sync_id'];

    private int $originalExecTime = 0;

    // Inside the fixture's current opening hours span and before its event. The frontend application
    // builds its date aspect from EXEC_TIME on every request, so a date aspect set here would not survive.
    protected function setUp(): void
    {
        parent::setUp();

        $this->originalExecTime = is_int($GLOBALS['EXEC_TIME'] ?? null) ? $GLOBALS['EXEC_TIME'] : time();
        $GLOBALS['EXEC_TIME'] = new DateTimeImmutable('2026-10-15T12:00:00', new DateTimeZone('Europe/Berlin'))->getTimestamp();
    }

    protected function tearDown(): void
    {
        $GLOBALS['EXEC_TIME'] = $this->originalExecTime;

        parent::tearDown();
    }

    protected function getDataSetFileName(): string
    {
        return 'PlacesForShow.php';
    }

    #[Test]
    public function rendersEveryStoredFieldOfThePlaceItsChildrenAndItsTerms(): void
    {
        $body = $this->executeFrontendSubRequestAndReturnBody($this->placeShowRequest('25'));

        preg_match_all('#data-field="([^"]+)"#', $body, $matches);
        $rendered = array_unique(preg_split('#\s+#', implode(' ', $matches[1])) ?: []);

        $this->assertSame([], array_values(array_diff($this->storedFields(), $rendered)));
    }

    #[Test]
    public function showsTheBaseFields(): void
    {
        $base = $this->renderedSection($this->placeShowRequest('25'), 'place', 'base');

        $this->assertFieldRendered($base, 'tx_thuecat_place.url', 'https://example.com/hotel');
        $this->assertFieldRendered($base, 'tx_thuecat_place.has_map', 'https://example.com/karte');
        $this->assertFieldRendered($base, 'tx_thuecat_place.tour_booking_page', 'https://example.com/tickets');
        $this->assertFieldRendered($base, 'tx_thuecat_place.latitude', '50.977');
        $this->assertFieldRendered($base, 'tx_thuecat_place.longitude', '11.029');
        $this->assertFieldRendered($base, 'tx_thuecat_place.elevation', '195');
        $this->assertFieldRendered($base, 'tx_thuecat_place.smoking_allowed', 'nein');
        $this->assertFieldRendered($base, 'tx_thuecat_place.pets_allowed', 'ja');
        $this->assertFieldRendered($base, 'tx_thuecat_place.is_accessible_for_free', 'nein');
        $this->assertFieldRendered($base, 'tx_thuecat_place.bookable', 'ja');
    }

    #[Test]
    public function showsTheTouristAttractionFields(): void
    {
        $attraction = $this->renderedSection($this->placeShowRequest('25'), 'facet', 'touristAttraction');

        $this->assertFieldRendered($attraction, 'tx_thuecat_place.public_access', 'ja');
        $this->assertFieldRendered($attraction, 'tx_thuecat_place.is_ruin', 'nein');
        $this->assertFieldRendered($attraction, 'tx_thuecat_place.open_air_museum', 'nein');
    }

    #[Test]
    public function showsTheGastronomyFields(): void
    {
        $gastronomy = $this->renderedSection($this->placeShowRequest('25'), 'facet', 'gastronomy');

        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.seats_inside', '120');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.seats_outside', '40');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.beer_garden', 'ja');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.catering', 'ja');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.delivery_service', 'nein');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.hot_cuisine_throughout', 'ja');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.late_kitchen', 'nein');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.self_service', 'nein');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.take_away', 'nein');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.accepts_reservations', 'ja');
        $this->assertFieldRendered($gastronomy, 'tx_thuecat_place.has_drive_through_service', 'nein');
    }

    #[Test]
    public function showsTheLodgingFieldsAndAccommodationUnits(): void
    {
        $lodging = $this->renderedSection($this->placeShowRequest('25'), 'facet', 'lodging');

        $this->assertFieldRendered($lodging, 'tx_thuecat_place.checkin_time', '16:00');
        $this->assertFieldRendered($lodging, 'tx_thuecat_place.checkout_time', '11:00');
        $this->assertFieldRendered($lodging, 'tx_thuecat_place.number_of_rooms', '160');
        $this->assertFieldRendered($lodging, 'tx_thuecat_place.single_rooms', '5');
        $this->assertFieldRendered($lodging, 'tx_thuecat_place.double_rooms', '147');
        $this->assertFieldRendered($lodging, 'tx_thuecat_place.twin_rooms', '2');
        $this->assertFieldRendered($lodging, 'tx_thuecat_place.three_bed_rooms', '3');
        $this->assertFieldRendered($lodging, 'tx_thuecat_place.suites', '8');
        $this->assertFieldRendered($lodging, 'tx_thuecat_accommodation_unit.title', 'Doppelzimmer Deluxe');
        $this->assertFieldRendered($lodging, 'tx_thuecat_accommodation_unit.description', 'Mit Domblick');
        $this->assertFieldRendered($lodging, 'tx_thuecat_accommodation_unit.number_of_rooms', '2');
        $this->assertFieldRendered($lodging, 'tx_thuecat_accommodation_unit.number_of_bedrooms', '1');
        $this->assertFieldRendered($lodging, 'tx_thuecat_accommodation_unit.floor_size', '32,50 m²');
        $this->assertFieldRendered($lodging, 'tx_thuecat_accommodation_unit.floor_level', '3');
        $this->assertFieldRendered($lodging, 'tx_thuecat_accommodation_unit.bookable', 'ja');
        $this->assertFieldRendered($lodging, 'tx_thuecat_accommodation_unit.pets_allowed', 'nein');
        $this->assertFieldRendered($lodging, 'tx_thuecat_accommodation_unit.amenities tx_thuecat_vocabulary_term.title', 'Balkon');
    }

    #[Test]
    public function showsTheMeetingVenueFields(): void
    {
        $venue = $this->renderedSection($this->placeShowRequest('25'), 'facet', 'meetingVenue');

        $this->assertFieldRendered($venue, 'tx_thuecat_place.maximum_attendee_capacity', '250');
        $this->assertFieldRendered($venue, 'tx_thuecat_place.distance_airport', '12,5 km');
        $this->assertFieldRendered($venue, 'tx_thuecat_place.distance_city_center', '800 m');
        $this->assertFieldRendered($venue, 'tx_thuecat_place.distance_fair', '6,0 km');
        $this->assertFieldRendered($venue, 'tx_thuecat_place.distance_freeway', '4,5 km');
        $this->assertFieldRendered($venue, 'tx_thuecat_place.distance_ice_station', '2,3 km');
    }

    #[Test]
    public function showsTheMeetingRoomTableOfAMeetingVenue(): void
    {
        $rooms = $this->renderedSection($this->placeShowRequest('25'), 'venue', 'meetingRooms');

        $this->assertStringContainsString('180,50', $rooms);
        $this->assertStringContainsString('4,20', $rooms);
        $this->assertStringContainsString('220', $rooms);
        $this->assertStringContainsString('Tageslicht', $rooms);
        self::assertAppearInOrder($rooms, 'Saal Erfurt<', 'Saal Erfurt Teil A', 'Raum Weimar');
    }

    #[Test]
    public function showsTheDetailsOfEachMeetingRoom(): void
    {
        $details = $this->renderedSection($this->placeShowRequest('25'), 'venue', 'meetingRoomDetails');

        $this->assertStringContainsString('Großer Saal mit Domblick', $details);
        $this->assertStringContainsString('https://example.com/saal-erfurt', $details);
        $this->assertFieldRendered($details, 'tx_thuecat_meeting_room.number_of_rooms', '2');
        $this->assertStringContainsString('Terrasse', $details);
        $this->assertStringContainsString('https://example.com/saal-buchen', $details);
        $this->assertFieldRendered($details, 'tx_thuecat_meeting_room.bookable', 'ja');
        self::assertAppearInOrder($details, 'Saal Erfurt<', 'Saal Erfurt Teil A<', 'Raum Weimar<');
    }

    #[Test]
    public function linksEachRoomOfTheTableToItsDetails(): void
    {
        $request = $this->placeShowRequest('25');

        $table = $this->renderedSection($request, 'venue', 'meetingRooms');
        $this->assertMatchesRegularExpression('#<a href="\#meeting-room-1"[^>]*>Saal Erfurt</a>#', $table);
        $this->assertMatchesRegularExpression('#<a href="\#meeting-room-3"[^>]*>Saal Erfurt Teil A</a>#', $table);

        $details = $this->renderedSection($request, 'venue', 'meetingRoomDetails');
        $this->assertStringContainsString('id="meeting-room-1"', $details);
        $this->assertStringContainsString('id="meeting-room-3"', $details);
    }

    #[Test]
    public function listsTheRelationsOfAMeetingRoomByName(): void
    {
        $details = $this->renderedSection($this->placeShowRequest('25'), 'venue', 'meetingRoomDetails');

        $this->assertMatchesRegularExpression('#<dd class="organisation"[^>]*>Erfurt Tourismus GmbH</dd>#', $details);
        $this->assertMatchesRegularExpression('#<dd class="category"[^>]*>Kongressraum</dd>#', $details);
        $this->assertMatchesRegularExpression('#<dd class="keyword"[^>]*>barrierefrei</dd>#', $details);
        $this->assertMatchesRegularExpression('#<dd class="room"[^>]*>Saal Erfurt Teil A</dd>#', $details);
    }

    #[Test]
    public function showsTheChargingStationFields(): void
    {
        $charging = $this->renderedSection($this->placeShowRequest('25'), 'place', 'charging');

        $this->assertFieldRendered($charging, 'tx_thuecat_place.charging_in_operation', 'ja');
        $this->assertFieldRendered($charging, 'tx_thuecat_place.number_of_charging_points', '4');
        $this->assertFieldRendered($charging, 'tx_thuecat_place.charging_rated_power', '22,5 kW');
        $this->assertFieldRendered($charging, 'tx_thuecat_place.charging_commissioning_date', '01.06.2021');
        $this->assertFieldRendered($charging, 'tx_thuecat_place.third_party_source', 'Ladesäulenregister');
        $this->assertFieldRendered($charging, 'tx_thuecat_place.third_party_id', 'LSR-4711');
        $this->assertFieldRendered($charging, 'tx_thuecat_charging_point.plug_type', 'Typ 2');
        $this->assertFieldRendered($charging, 'tx_thuecat_charging_point.power', '22,0 kW');
        $this->assertFieldRendered($charging, 'tx_thuecat_charging_point.evse_id', 'DE*ABC*E123');
        $this->assertFieldRendered($charging, 'tx_thuecat_charging_point.public_key', 'PK-0815');
    }

    #[Test]
    public function showsTheCampgroundPitches(): void
    {
        $pitches = $this->renderedSection($this->placeShowRequest('25'), 'place', 'pitches');

        $this->assertFieldRendered($pitches, 'tx_thuecat_place.pitches_tents', '11');
        $this->assertFieldRendered($pitches, 'tx_thuecat_place.pitches_motorhomes', '12');
        $this->assertFieldRendered($pitches, 'tx_thuecat_place.pitches_caravans_or_motorhomes', '13');
    }

    #[Test]
    public function listsTheTermsGroupedByTheirPropertyInUpstreamOrder(): void
    {
        $terms = $this->renderedSection($this->placeShowRequest('25'), 'place', 'terms');

        $this->assertMatchesRegularExpression(
            '#<dl data-property="schema:paymentAccepted"[^>]*>(?:(?!</dl>).)*>Barzahlung<(?:(?!</dl>).)*>EC-Karte<(?:(?!</dl>).)*</dl>#s',
            $terms
        );
        self::assertAppearInOrder($terms, 'data-property="schema:paymentAccepted"', 'data-property="schema:amenityFeature"', 'data-property="thuecat:servesCuisine"', 'data-property="schema:touristType"');
        $this->assertStringContainsString('>Familien<', $terms);
    }

    #[Test]
    public function showsTheFactsWithTheirNumbersAndUnits(): void
    {
        $facts = $this->renderedSection($this->placeShowRequest('25'), 'place', 'facts');

        $this->assertMatchesRegularExpression('#data-property="thuecat:startOfConstruction"[^>]*>\s*1762\s*<#', $facts);
        $this->assertMatchesRegularExpression('#data-property="thuecat:sizeOfArea"[^>]*>\s*360000\s*<span[^>]*>thuecat:MTK</span>#', $facts);
        $this->assertMatchesRegularExpression('#data-property="thuecat:architect"[^>]*>\s*Heinrich Gentz\s*<#', $facts);
    }

    #[Test]
    public function showsTheFullAddressOfThePlace(): void
    {
        $address = $this->renderedSection($this->placeShowRequest('25'), 'place', 'address');

        $this->assertStringContainsString('Domstraße 5', $address);
        $this->assertStringContainsString('99084', $address);
        $this->assertStringContainsString('Erfurt', $address);
        $this->assertStringContainsString('Thüringen', $address);
        $this->assertStringContainsString('Deutschland', $address);
        $this->assertStringContainsString('hotel@example.com', $address);
        $this->assertStringContainsString('+49 361 1111', $address);
        $this->assertStringContainsString('+49 361 1112', $address);
        $this->assertStringContainsString('data-lat="50.975"', $address);
    }

    #[Test]
    public function showsTheDistancesToPublicTransport(): void
    {
        $distances = $this->renderedSection($this->placeShowRequest('25'), 'place', 'publicTransport');

        $this->assertMatchesRegularExpression('#200\s*<span[^>]*>thuecat:MTR</span>\s*<span[^>]*>thuecat:CityBus</span>#', $distances);
        $this->assertMatchesRegularExpression('#1\.2\s*<span[^>]*>thuecat:KTM</span>\s*<span[^>]*>thuecat:Train</span>#', $distances);
    }

    #[Test]
    public function showsTheOffersWithTheirPrices(): void
    {
        $offers = $this->renderedSection($this->placeShowRequest('25'), 'place', 'offers');

        $this->assertFieldRendered($offers, 'tx_thuecat_offer.title', 'Öffentliche Führung');
        $this->assertFieldRendered($offers, 'tx_thuecat_offer.description', 'Jeden Sonntag');
        $this->assertFieldRendered($offers, 'tx_thuecat_offer.offer_type', 'thuecat:GuidedTourOffer');
        $this->assertFieldRendered($offers, 'tx_thuecat_offer.availability', 'schema:InStock');
        $this->assertFieldRendered($offers, 'tx_thuecat_offer.url', 'https://example.com/fuehrung');
        $this->assertFieldRendered($offers, 'tx_thuecat_price_specification.title', 'Erwachsene');
        $this->assertFieldRendered($offers, 'tx_thuecat_price_specification.description', 'ab 18 Jahren');
        $this->assertFieldRendered($offers, 'tx_thuecat_price_specification.price tx_thuecat_price_specification.currency', '8,00 EUR');
        $this->assertFieldRendered($offers, 'tx_thuecat_price_specification.calculation_rule', 'thuecat:PerPerson');
        $this->assertFieldRendered($offers, 'tx_thuecat_price_specification.price_type', 'thuecat:AdultPrice');
        $this->assertFieldRendered($offers, 'tx_thuecat_price_specification.valid_from', '01.01.2026');
        $this->assertFieldRendered($offers, 'tx_thuecat_price_specification.valid_through', '31.12.2026');
    }

    #[Test]
    public function showsTheInlineParkingFacilitiesWithTheirSpacesAndOpeningHours(): void
    {
        $parking = $this->renderedSection($this->placeShowRequest('25'), 'place', 'parking');

        $this->assertFieldRendered($parking, 'tx_thuecat_parking.title', 'Tiefgarage des Hotels');
        $this->assertFieldRendered($parking, 'tx_thuecat_parking.description', 'Zufahrt über den Hof');
        $this->assertFieldRendered($parking, 'tx_thuecat_parking.entry_height', '2,10 m');
        $this->assertMatchesRegularExpression('#Pkw</dt>\s*<dd[^>]*>40</dd>#', $parking);
        $this->assertStringContainsString('Dienstag', $parking);
        $this->assertStringContainsString('06:00', $parking);
        $this->assertStringContainsString('20:00', $parking);
    }

    #[Test]
    public function showsTheParkingSpacesOfThePlaceByVehicleType(): void
    {
        $spaces = $this->renderedSection($this->placeShowRequest('25'), 'place', 'parkingSpaces');

        $this->assertMatchesRegularExpression('#Busse</dt>\s*<dd[^>]*>4</dd>#', $spaces);
    }

    #[Test]
    public function showsTheCertifications(): void
    {
        $certifications = $this->renderedSection($this->placeShowRequest('25'), 'place', 'certifications');

        $this->assertFieldRendered($certifications, 'tx_thuecat_certification.title', 'Reisen für Alle');
        $this->assertFieldRendered($certifications, 'tx_thuecat_certification.description', 'Geprüfte Barrierefreiheit');
        $this->assertFieldRendered($certifications, 'tx_thuecat_certification.url', 'https://example.com/zertifikat');
        $this->assertFieldRendered($certifications, 'tx_thuecat_certification.identifier', 'RFA-42');
        $this->assertFieldRendered($certifications, 'tx_thuecat_certification.valid_from', '01.01.2025');
        $this->assertFieldRendered($certifications, 'tx_thuecat_certification.expires', '31.12.2027');
        $this->assertFieldRendered($certifications, 'tx_thuecat_certification.audit_date', '15.11.2024');
    }

    #[Test]
    public function showsTheAdditionalDescriptionsOfEveryType(): void
    {
        $texts = $this->renderedSection($this->placeShowRequest('25'), 'place', 'additionalDescriptions');

        $this->assertMatchesRegularExpression('#data-description-type="tourism:SustainabilityText"[^>]*>\s*Nachhaltig betrieben\s*<#', $texts);
        $this->assertMatchesRegularExpression('#data-description-type="thuecat:CulturePortalDescription"[^>]*>\s*Text aus dem Kulturportal\s*<#', $texts);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function relationsOfTheFullPlace(): iterable
    {
        yield 'towns in full' => ['towns', ['Erfurt', 'Landeshauptstadt Thüringens', 'Fischmarkt 1', '<dd class="organisation">Erfurt Tourismus GmbH</dd>', '<dd class="event">Lange Nacht der Museen</dd>']];
        yield 'managing organisation in full' => ['managedBy', ['Erfurt Tourismus GmbH', 'Die Tourismusgesellschaft der Stadt', 'Benediktsplatz 1', '<dd class="event">Lange Nacht der Museen</dd>']];
        yield 'managing place' => ['managedByPlace', ['Domplatz Erfurt', 'Platz vor dem Dom', 'Domstufen 3']];
        yield 'containing organisations in full' => ['containedInOrganisation', ['Die Tourismusgesellschaft der Stadt', 'Benediktsplatz 1']];
        yield 'containing places' => ['containedInPlace', ['Domplatz Erfurt', 'Platz vor dem Dom', 'Domstufen 3', '<dd class="event">Lange Nacht der Museen</dd>']];
        yield 'containing trails' => ['containedInTrail', ['Lutherweg']];
        yield 'operating organisations' => ['operatedBy', ['Erfurt Tourismus GmbH', 'Benediktsplatz 1']];
        yield 'operating places' => ['operatedByPlace', ['Domplatz Erfurt']];
        yield 'parking facilities near by' => ['parkingFacilityNearBy', ['Parkhaus Domplatz', 'Parkhaus mit direktem Zugang zum Domplatz', 'Domplatz 1']];
        yield 'objects near by' => ['objectsNearBy', ['Ladesäule am Dom', 'Zwei Ladepunkte vor dem Hotel']];
        yield 'managed objects' => ['managedObjects', ['Domplatz Erfurt']];
        yield 'departments' => ['departments', ['Domplatz Erfurt']];
        yield 'touching trails' => ['geoTouchesTrail', ['Lutherweg']];
        yield 'touching places' => ['geoTouchesPlace', ['Domplatz Erfurt']];
        yield 'hosted events' => ['hostsEvents', ['Lange Nacht der Museen', '29.11.2026']];
        yield 'categories' => ['categories', ['Museum']];
        yield 'keywords' => ['keywords', ['romantisch']];
    }

    /**
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('relationsOfTheFullPlace')]
    public function showsTheRelatedRecords(string $section, array $expected): void
    {
        $related = $this->renderedSection($this->placeShowRequest('25'), 'relation', $section);

        foreach ($expected as $needle) {
            $this->assertStringContainsString($needle, $related);
        }
    }

    #[Test]
    public function showsTheFacetSectionsOfItsFacetsOnly(): void
    {
        $request = $this->placeShowRequest('26');
        $body = $this->executeFrontendSubRequestAndReturnBody($request);

        $this->assertFieldRendered($this->renderedSection($request, 'facet', 'lodging'), 'tx_thuecat_place.number_of_rooms', '30');
        $this->assertFieldRendered($this->renderedSection($request, 'facet', 'meetingVenue'), 'tx_thuecat_place.maximum_attendee_capacity', '40');
        self::assertSectionNotRendered($body, 'facet', 'gastronomy');
        self::assertSectionNotRendered($body, 'facet', 'touristAttraction');
        $this->assertStringNotContainsString('tx_thuecat_place.seats_inside', $body);
        self::assertSectionNotRendered($body, 'venue', 'meetingRooms');
    }

    #[Test]
    public function showsNoVenueOutputForAPlainAttraction(): void
    {
        $body = $this->executeFrontendSubRequestAndReturnBody($this->placeShowRequest('21'));

        $this->assertStringContainsString('Stadtmuseum Erfurt', $body);
        $this->assertStringContainsString('<section data-facet="touristAttraction">', $body);
        self::assertSectionNotRendered($body, 'facet', 'meetingVenue');
        self::assertSectionNotRendered($body, 'venue');
    }

    #[Test]
    public function showsNoSectionOfAnEmptyFieldGroup(): void
    {
        $body = $this->executeFrontendSubRequestAndReturnBody($this->placeShowRequest('24'));

        $this->assertStringContainsString('Ort ohne Beziehungen', $body);
        self::assertSectionNotRendered($body, 'place');
        self::assertSectionNotRendered($body, 'facet');
        self::assertSectionNotRendered($body, 'relation');
        self::assertSectionNotRendered($body, 'venue');
    }

    #[Test]
    public function translatedPlaceShowsTheTranslatedManagingOrganisation(): void
    {
        $managedBy = $this->renderedSection($this->placeShowRequest('21', 10, 1), 'relation', 'managedBy');

        $this->assertStringContainsString('Erfurt Tourism Ltd.', $managedBy);
    }

    #[Test]
    public function translatedPlaceShowsTheEventsOfItsDefaultLanguageRecord(): void
    {
        $events = $this->renderedSection($this->placeShowRequest('21', 10, 1), 'relation', 'hostsEvents');

        $this->assertStringContainsString('Long Night of Museums', $events);
    }

    #[Test]
    public function showsPlaceTitle(): void
    {
        $result = $this->executeFrontendSubRequest($this->placeShowRequest('21'));

        $this->assertSame(200, $result->getStatusCode());
        $this->assertStringContainsString('Stadtmuseum Erfurt', (string)$result->getBody());
    }

    #[Test]
    public function withoutPlaceParameterShowsNoDataLabel(): void
    {
        $result = $this->executeFrontendSubRequest(new InternalRequest()->withPageId(10));

        $this->assertSame(200, $result->getStatusCode());
        $this->assertStringContainsString('Keine Daten vorhanden.', (string)$result->getBody());
    }

    #[Test]
    public function hiddenPlaceShowsNoDataLabel(): void
    {
        $result = $this->executeFrontendSubRequest($this->placeShowRequest('20'));

        $this->assertSame(200, $result->getStatusCode());
        $this->assertStringNotContainsString('Verstecktes Stadtmuseum', (string)$result->getBody());
        $this->assertStringContainsString('Keine Daten vorhanden.', (string)$result->getBody());
    }

    #[Test]
    public function rendersBothOpenSpansOfALunchBreakUnderOneWeekday(): void
    {
        $section = $this->renderedSection($this->placeShowRequest('21'), 'openinghours-format', 'perDayTable');

        $this->assertStringContainsString('Montag', $section);
        $this->assertStringContainsString('08:00', $section);
        $this->assertStringContainsString('12:00', $section);
        $this->assertStringContainsString('13:00', $section);
        $this->assertStringContainsString('18:00', $section);
    }

    #[Test]
    public function rendersSpecialPublicHolidayHours(): void
    {
        $section = $this->renderedSection($this->placeShowRequest('21'), 'openinghours-format', 'perDayTable');

        $this->assertStringContainsString('Sonderöffnungszeiten', $section);
        $this->assertStringContainsString('Feiertags', $section);
        $this->assertStringContainsString('09:00', $section);
    }

    #[Test]
    public function rendersFuturePeriodAfterCurrentOne(): void
    {
        $section = $this->renderedSection($this->placeShowRequest('21'), 'openinghours-format', 'perDayTable');

        $this->assertStringContainsString('Sonntag', $section);
        $this->assertStringContainsString('02.11.2026', $section);
    }

    #[Test]
    public function mergedByWeekdayFormatCollapsesDaysSharingTheSameHours(): void
    {
        $section = $this->renderedSection($this->placeShowRequest('21'), 'openinghours-format', 'mergedByWeekday');

        $this->assertStringContainsString('Montag, Dienstag', $section);
        $this->assertStringContainsString('08:00', $section);
        $this->assertStringContainsString('13:00', $section);
    }

    #[Test]
    public function mergedByWeekdayRangesFormatCollapsesConsecutiveDaysIntoARange(): void
    {
        $section = $this->renderedSection($this->placeShowRequest('21'), 'openinghours-format', 'mergedByWeekdayRanges');

        $this->assertStringContainsString('Montag&ndash;Dienstag', $section);
        $this->assertStringNotContainsString('Montag, Dienstag', $section);
    }

    /**
     * The element marked with the field, or with exactly that list of fields, holds the value as its whole text.
     */
    protected function assertFieldRendered(string $markup, string $fields, string $value): void
    {
        $this->assertMatchesRegularExpression(
            '#data-field="' . preg_quote($fields, '#') . '"[^>]*>\s*' . preg_quote($value, '#') . '\s*<#',
            $markup
        );
    }

    /**
     * Every non-technical field of the place, of the tables its inline fields own, and of the related kinds
     * rendered in full, as `table.field`.
     *
     * @return list<string>
     */
    protected function storedFields(): array
    {
        $tables = ['tx_thuecat_place', ...self::TABLES_RENDERED_IN_FULL];
        $fields = [];
        for ($index = 0; $index < count($tables); ++$index) {
            $schema = $this->get(TcaSchemaFactory::class)->get($tables[$index]);
            $systemFields = [...self::TECHNICAL_FIELDS];
            $schemaConfiguration = $schema->getRawConfiguration();
            array_walk_recursive($schemaConfiguration, static function (mixed $value) use (&$systemFields): void {
                $systemFields[] = $value;
            });

            /** @var FieldTypeInterface $field */
            foreach ($schema->getFields() as $field) {
                // Files need a FAL storage this data set lacks.
                if (in_array($field->getName(), $systemFields, true) || $field->getType() === 'file') {
                    continue;
                }

                $fields[] = $tables[$index] . '.' . $field->getName();
                $foreignTable = $field->getConfiguration()['foreign_table'] ?? null;
                if ($field->getType() === 'inline' && is_string($foreignTable) && !in_array($foreignTable, $tables, true)) {
                    $tables[] = $foreignTable;
                }
            }
        }

        return $fields;
    }
}
