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

namespace WerkraumMedia\ThueCat\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use WerkraumMedia\ThueCat\Import\Parser\Parser;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;

final class ParserTest extends AbstractFunctionalTestCase
{
    private const string FIXTURE_PATH = __DIR__ . '/Fixtures/Import/Guzzle/thuecat.org/resources/';

    #[Test]
    public function parsesOrganisationNode(): void
    {
        $graph = $this->graphFromFixture('018132452787-ngbe.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0));

        $result = $subject->getDataHandlerPayload()->getDataMap();

        $this->assertArrayHasKey('tx_thuecat_organisation', $result);
        $this->assertArrayHasKey('https://thuecat.org/resources/018132452787-ngbe', $result['tx_thuecat_organisation']);

        $row = $result['tx_thuecat_organisation']['https://thuecat.org/resources/018132452787-ngbe'];

        $this->assertSame('https://thuecat.org/resources/018132452787-ngbe', $row['remote_id']);
        $this->assertSame('Erfurt Tourismus und Marketing GmbH', $row['title']);
    }

    #[Test]
    public function organisationPayloadContainsCompleteRowAndNoTransients(): void
    {
        // Single top-level schema:Organization node, no outgoing relations —
        // exercises the full parse → DataHandlerPayload shape without any
        // resolver-owned fields or transient buckets getting in the way.
        $graph = $this->graphFromFixture('018132452787-ngbe.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0));

        $payload = $subject->getDataHandlerPayload();

        $data = $payload->getDataMap();

        $this->assertSame(['tx_thuecat_organisation', 'tx_thuecat_address'], array_keys($data));
        $this->assertSame(['https://thuecat.org/resources/018132452787-ngbe'], array_keys($data['tx_thuecat_organisation']));

        $row = $data['tx_thuecat_organisation']['https://thuecat.org/resources/018132452787-ngbe'];
        $this->assertSame(['remote_id', 'title', 'description'], array_keys($row));
        $this->assertSame('https://thuecat.org/resources/018132452787-ngbe', $row['remote_id']);
        $this->assertSame('Erfurt Tourismus und Marketing GmbH', $row['title']);
        $this->assertStringStartsWith('Die Erfurt Tourismus', (string)$row['description']);
        $this->assertStringEndsWith('4 Auszubildende', (string)$row['description']);

        // Organisation has no outgoing relations of its own (reverse-inline
        // only), so the transients bucket must stay untouched.
        $this->assertSame([], $payload->getTransients());
    }

    #[Test]
    public function townPayloadContainsCompleteRowAndManagedByTransient(): void
    {
        // Single top-level schema:City node that carries a thuecat:managedBy
        // reference — exercises the transients bucket alongside the data row,
        // which Organisation's fixture does not.
        $graph = $this->graphFromFixture('043064193523-jcyt.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0));

        $payload = $subject->getDataHandlerPayload();

        $data = $payload->getDataMap();

        $this->assertSame(['tx_thuecat_town', 'tx_thuecat_address'], array_keys($data));
        $this->assertSame(['https://thuecat.org/resources/043064193523-jcyt'], array_keys($data['tx_thuecat_town']));

        $row = $data['tx_thuecat_town']['https://thuecat.org/resources/043064193523-jcyt'];
        $this->assertSame(['remote_id', 'title', 'description'], array_keys($row));
        $this->assertSame('https://thuecat.org/resources/043064193523-jcyt', $row['remote_id']);
        $this->assertSame('Erfurt', $row['title']);
        $this->assertStringStartsWith('Krämerbrücke, Dom, Alte Synagoge', (string)$row['description']);

        // managed_by is a real TCA column but stays out of the row — the
        // resolver fills it after looking up the referenced @id.
        $this->assertArrayNotHasKey('managed_by', $row);

        $this->assertSame([
            'tx_thuecat_town' => [
                'https://thuecat.org/resources/043064193523-jcyt' => [
                    'managedBy' => ['https://thuecat.org/resources/018132452787-ngbe'],
                ],
            ],
        ], $payload->getTransients());
    }

    #[Test]
    public function noRefPlaceholdersLeakIntoPayloadOrTransients(): void
    {
        // Parser::parseNode() returns a REF:<id> string internally, but the
        // top-level parse() loop discards it. Nothing in the payload or transients
        // should ever contain a REF: placeholder — relations are recorded as plain
        // @id strings in the transients bucket for the resolver to handle.
        $graph = $this->graphFromFixture('165868194223-zmqf.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0));

        $payload = $subject->getDataHandlerPayload();

        $needle = 'REF:';

        foreach ($payload->getDataMap() as $table => $rows) {
            foreach ($rows as $remoteId => $row) {
                foreach ($row as $column => $value) {
                    $this->assertStringNotContainsString($needle, (string)$value, "REF: placeholder leaked into {$table}[{$remoteId}][{$column}]");
                }
            }
        }

        foreach ($payload->getTransients() as $table => $rows) {
            foreach ($rows as $remoteId => $buckets) {
                foreach ($buckets as $key => $ids) {
                    foreach ($ids as $id) {
                        $reference = is_array($id) ? $id['id'] : $id;
                        $this->assertStringNotContainsString($needle, (string)$reference, "REF: placeholder leaked into transients {$table}[{$remoteId}][{$key}]");
                    }
                }
            }
        }
    }

    #[Test]
    public function organisationPayloadCarriesTranslationsBucketKeyedBySysLanguageUid(): void
    {
        // Hand-crafted fixture: schema:name carries de + en + fr;
        // schema:description carries de + en only. Probes the partial-
        // translation path on the simplest entity (no transients, no
        // typed-boolean fields, no JSON blobs).
        $graph = $this->graphFromFixture('organisation-translated.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0), 'de', [
            'en' => 1,
            'fr' => 2,
        ]);
        $payload = $subject->getDataHandlerPayload();

        // Default row holds the German strings.
        $row = $payload->getDataMap()['tx_thuecat_organisation']['https://thuecat.org/resources/organisation-translated'];
        $this->assertSame('Tourismus GmbH', $row['title']);
        $this->assertSame('Wir vermarkten die Region.', $row['description']);

        $this->assertSame([
            'tx_thuecat_organisation' => [
                'https://thuecat.org/resources/organisation-translated' => [
                    1 => [
                        'title' => 'Tourism Ltd.',
                        'description' => 'We market the region.',
                    ],
                    2 => [
                        'title' => 'Tourisme SARL',
                    ],
                ],
            ],
        ], $payload->getTranslations());
    }

    #[Test]
    public function organisationPayloadHasEmptyTranslationsBucketWhenFixtureIsSingleLanguage(): void
    {
        // Every field of this fixture carries a de @language tag, address
        // included. Even when the parser is asked for en + fr, no translations
        // are recorded — recordTranslation drops empty extractions.
        $graph = $this->graphFromFixture('900000000014-singlelang.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0), 'de', [
            'en' => 1,
            'fr' => 2,
        ]);

        $this->assertSame([], $subject->getDataHandlerPayload()->getTranslations());
    }

    #[Test]
    public function translationsBucketStaysEmptyWhenNoAdditionalLanguagesGiven(): void
    {
        // Backward-compat: existing single-language callers (current Importer
        // and the other ParserTest cases) pass no translation languages and
        // must keep seeing an empty translations bucket.
        $graph = $this->graphFromFixture('165868194223-zmqf.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0), 'de');

        $this->assertSame([], $subject->getDataHandlerPayload()->getTranslations());
    }

    #[Test]
    public function skipsBlankNodes(): void
    {
        $graph = $this->graphFromFixture('018132452787-ngbe.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0));

        $result = $subject->getDataHandlerPayload()->getDataMap();

        foreach (array_keys($result) as $table) {
            foreach (array_keys($result[$table]) as $remoteId) {
                $this->assertStringNotContainsString('genid-', (string)$remoteId);
            }
        }
    }

    #[Test]
    public function claimsTrailNodeDespiteItsBroaderPlaceTypes(): void
    {
        $graph = $this->graphFromFixture('e_52469786-oatour.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0));

        $result = $subject->getDataHandlerPayload()->getDataMap();

        // The trail's own inline children are expected; another record kind's
        // table would mean an entity stole the node.
        $tables = array_filter(
            array_keys($result),
            static fn (string $table): bool => !str_starts_with($table, 'tx_thuecat_trail_')
        );

        $this->assertSame(['tx_thuecat_trail'], array_values($tables));
        $this->assertArrayHasKey('https://thuecat.org/resources/e_52469786-oatour', $result['tx_thuecat_trail']);
    }

    #[Test]
    public function doesNotClaimPlaceNodeWithoutTrailType(): void
    {
        $graph = $this->graphFromFixture('165868194223-zmqf.json');

        $subject = $this->get(Parser::class);
        $subject->parse($graph, new ParserContext(0));

        $result = $subject->getDataHandlerPayload()->getDataMap();

        $this->assertArrayNotHasKey('tx_thuecat_trail', $result);
    }

    private function graphFromFixture(string $filename): array
    {
        $path = self::FIXTURE_PATH . $filename;
        $decoded = json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $graph = is_array($decoded) ? $decoded['@graph'] : [];
        return is_array($graph) ? $graph : [];
    }
}
