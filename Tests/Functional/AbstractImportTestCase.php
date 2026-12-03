<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS extension "thuecat".
 *
 * Copyright (C) werkraum-media <https://werkraum-media.de/>
 * Copyright (C) 2023 Daniel Siepmann <coding@daniel-siepmann.de>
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

use DateTimeImmutable;
use GuzzleHttp\Psr7\Response;
use Psr\Log\NullLogger;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Log\LogLevel;
use TYPO3\CMS\Core\Log\Writer\FileWriter;
use WerkraumMedia\ThueCat\Import\FileFolderAccess;
use WerkraumMedia\ThueCat\Import\Http\ImportClientFactory;
use WerkraumMedia\ThueCat\Import\Http\RequestLedger;
use WerkraumMedia\ThueCat\Import\Http\RetryTally;
use WerkraumMedia\ThueCat\Import\Job\Handler\DeleteRootHandler;
use WerkraumMedia\ThueCat\Import\Job\Handler\ImportFinishedHandler;
use WerkraumMedia\ThueCat\Import\Job\Handler\ImportRootHandler;
use WerkraumMedia\ThueCat\Import\Job\Handler\ImportStartedHandler;
use WerkraumMedia\ThueCat\Import\Job\ImportJobs;
use WerkraumMedia\ThueCat\Import\Job\Message\DeleteRoot;
use WerkraumMedia\ThueCat\Import\Job\Message\ImportFinished;
use WerkraumMedia\ThueCat\Import\Job\Message\ImportRoot;
use WerkraumMedia\ThueCat\Import\Job\Message\ImportStarted;
use WerkraumMedia\ThueCat\Import\MediaFileDownloader;
use WerkraumMedia\ThueCat\Import\Settings\ImportSettings;
use WerkraumMedia\ThueCat\Import\Vocabulary\VocabularyClass;
use WerkraumMedia\ThueCat\Import\Vocabulary\VocabularyIndex;
use WerkraumMedia\ThueCat\Import\Vocabulary\VocabularyIndexCache;
use WerkraumMedia\ThueCat\Import\Watchdog\MessageBudgetExhaustedException;
use WerkraumMedia\ThueCat\Import\Watchdog\MessageDeadline;

abstract class AbstractImportTestCase extends AbstractBackendTestCase
{
    /**
     * Whether to expect errors to be logged.
     * Will check for no errors if set to false.
     */
    protected bool $expectErrors = false;

    /**
     * Prevent media handling on tests that care about them. Set to false
     * for tests focused on FAL handling.
     */
    protected bool $stubMediaDownloader = true;

    /**
     * Prevent media handling on tests that care about them. Set to false
     * for tests focused on FAL handling.
     */
    protected bool $stubFileFolderAccess = true;

    /**
     * Default domain used by expectFetch()/expectNotFound() when no
     * per-call override is supplied. Subclasses can change this in setUp()
     * (or as a default value) to point at a different upstream host.
     */
    protected string $fixtureDomain = 'thuecat.org';

    /**
     * URL path segment between the domain and the resource id, e.g.
     * "resources" → https://thuecat.org/resources/<id>. Subclasses can
     * override per file.
     */
    protected string $fixturePath = 'resources';

    /**
     * Filesystem root that mirrors the URL hierarchy; expectFetch()
     * looks up `<base>/<domain>/<path>/<filename>`. Defaults to the shared
     * import-tests fixture tree; subclasses with their own tree override.
     */
    protected string $fixtureGuzzleBase = __DIR__ . '/Fixtures/Import/Guzzle';

    public const CONFIGURATION = [
        ...parent::CONFIGURATION,
        'LOG' => [
            'WerkraumMedia' => [
                'writerConfiguration' => [
                    LogLevel::ERROR => [
                        FileWriter::class => [
                            'logFileInfix' => 'error',
                        ],
                    ],
                ],
            ],
        ],
        'EXTENSIONS' => [
            'thuecat' => [
                'apiKey' => null,
            ],
        ],
    ];

    protected array $configurationToUseInTestInstance = self::CONFIGURATION;

    protected const MEETING_VENUE_WITH_ROOMS = 'https://thuecat.org/resources/669150457039-gamn';

    protected const MEETING_VENUE_ROOM_FIXTURES = [
        '380984144868-tjdz.json', '753845544755-tbnr.json', '136686449156-bdnh.json', '541146409582-zdzo.json',
        '048586132751-gpjo.json', '853365081548-bobo.json', '304596263113-bfyw.json', '703138169290-tagr.json',
        '586468465716-yyry.json', '179575219331-rdbx.json', '702430338819-hjqc.json', '279480826672-fqxd.json',
    ];

    /**
     * Chains the fixtures actually carry, taken from the published
     * vocabularies, as class => [parents, titles]. `schema:Thing` is present so
     * the cutoff has something to cut.
     *
     * Titles are load-bearing: an ancestor has no entry in the fallback map, so
     * without an upstream label it resolves to no title and is skipped.
     *
     * @var array<string, array{list<string>, array<string, string>}>
     */
    protected const VOCABULARY = [
        'thuecat:CultureEvent' => [
            ['schema:Event'],
            ['de' => 'Kulturveranstaltung', 'en' => 'Culture event'],
        ],
        'thuecat:MusicEvent' => [['schema:MusicEvent'], ['de' => 'Musikveranstaltung']],
        'schema:MusicEvent' => [['schema:Event'], ['de' => 'Musikereignis']],
        'schema:Event' => [['schema:Thing'], ['de' => 'Veranstaltung', 'en' => 'Event']],
        'schema:Museum' => [['schema:CivicStructure'], ['de' => 'Museum']],
        'schema:CivicStructure' => [['schema:Place'], ['de' => 'Öffentliches Bauwerk']],
        'schema:Place' => [['schema:Thing'], ['de' => 'Ort']],
        'schema:Thing' => [[], ['de' => 'Ding']],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        GuzzleClientFaker::registerClient();
        // @phpstan-ignore method.notFound (functional test container is the Symfony Container, which has set())
        $this->getContainer()->set(ImportClientFactory::class, new ImportClientFactoryStub(
            $this->get(ImportSettings::class),
            $this->get(RetryTally::class),
            new NullLogger(),
            $this->get(RequestLedger::class)
        ));
        if ($this->stubFileFolderAccess) {
            // @phpstan-ignore method.notFound (functional test container is the Symfony Container, which has set())
            $this->getContainer()->set(FileFolderAccess::class, new FileFolderAccessStub());
        }

        if ($this->stubMediaDownloader) {
            // @phpstan-ignore method.notFound (functional test container is the Symfony Container, which has set())
            $this->getContainer()->set(MediaFileDownloader::class, new MediaFileDownloaderStub());
        }

        $this->seedVocabularyIndex();
        foreach ($this->getLogFiles() as $logFile) {
            file_put_contents($logFile, '');
        }
    }

    /**
     * The class hierarchy every import resolves against, written straight into
     * the cache so no test stages a vocabulary fetch for it.
     *
     * Deliberately small: a test needing a particular chain seeds its own on
     * top rather than this growing into a copy of the published vocabularies.
     *
     * @param array<string, array{list<string>, array<string, string>}> $classesById
     */
    protected function seedVocabularyIndex(array $classesById = self::VOCABULARY): void
    {
        $classes = [];
        foreach ($classesById as $id => [$parents, $titles]) {
            $classes[$id] = new VocabularyClass($id, $parents, $titles);
        }

        $cache = new VocabularyIndexCache(
            $this->get(CacheManager::class)->getCache('thuecat_vocabulary')
        );
        $cache->write(new VocabularyIndex($classes), time());
    }

    protected function assertPostConditions(): void
    {
        if ($this->expectErrors) {
            return;
        }

        foreach ($this->getLogFiles() as $file) {
            $this->assertSame('', file_get_contents($file), 'The TYPO3 log file "' . $file . '" contained content while expecting to be empty.');
        }
    }

    protected function tearDown(): void
    {
        $this->expectErrors = false;
        $problems = GuzzleClientFaker::tearDown();
        parent::tearDown();
        if ($problems !== []) {
            $this->fail(implode("\n\n", $problems));
        }
    }

    /**
     * Stage one expected fetch. The fixture file lives at
     * `<fixtureGuzzleBase>/<fixtureDomain>/<fixturePath>/<filename>`; the
     * matching URL is `https://<fixtureDomain>/<fixturePath>/<basename-no-ext>`.
     * Each filename declares one expected fetch; name a file N times to
     * declare N fetches of that URL — a single excess fetch trips the
     * empty-bag error and a single missing fetch trips the tearDown leftover
     * assertion.
     */
    protected function expectFetch(string ...$filenames): void
    {
        foreach ($filenames as $filename) {
            $this->expectFetchAt($this->fixtureDomain, $this->fixturePath, $filename);
        }
    }

    protected function expectFetchAt(string $domain, string $path, string $filename): void
    {
        $segment = pathinfo($filename, PATHINFO_FILENAME);
        $url = sprintf('https://%s/%s/%s', $domain, $path, $segment);
        $file = $this->fixtureGuzzleBase . '/' . $domain . '/' . $path . '/' . $filename;
        GuzzleClientFaker::expectFileForUrl($url, $file);
    }

    /**
     * Stage one expected fetch for a URL that doesn't fit the
     * `<domain>/<path>/<segment>` convention (e.g. endpoints with query
     * strings). The fixture file path is taken verbatim relative to
     * `$fixtureGuzzleBase`.
     */
    protected function expectFetchForUrl(string $url, string $fixtureRelativePath): void
    {
        $file = $this->fixtureGuzzleBase . '/' . ltrim($fixtureRelativePath, '/');
        GuzzleClientFaker::expectFileForUrl($url, $file);
    }

    /**
     * The venue with every room it names, trimmed to the rooms: one fetch for the venue and one per room.
     */
    protected function expectMeetingVenueWithRooms(): void
    {
        $this->expectFetchForUrl(self::MEETING_VENUE_WITH_ROOMS, 'thuecat.org/resources/meeting-venue-with-rooms.json');
        $this->expectFetch(...self::MEETING_VENUE_ROOM_FIXTURES);
    }

    /**
     * The trail fixture with its import configuration and both image downloads; the logo reuses one image's URL, so a
     * single file backs two fields.
     */
    protected function seedAndExpectTrailWithMedia(): void
    {
        $this->importPHPDataSet(__DIR__ . '/Fixtures/Import/ImportsTrailWithMedia.php');
        $this->expectFetch('e_39285647-oatour.json');
        $this->expectFetchForUrl('http://img.oastatic.com/img/22046887/.jpg', 'cms.thuecat.org/image.jpg');
        $this->expectFetchForUrl('http://img.oastatic.com/img/39286664/.jpg', 'cms.thuecat.org/image.jpg');
    }

    /**
     * @return list<string> in upstream order
     */
    protected function meetingVenueRoomRemoteIds(): array
    {
        return array_map(
            static fn (string $fixture): string => 'https://thuecat.org/resources/' . basename($fixture, '.json'),
            self::MEETING_VENUE_ROOM_FIXTURES
        );
    }

    protected function expectNotFound(string $segment): void
    {
        $this->expectNotFoundAt($this->fixtureDomain, $this->fixturePath, $segment);
    }

    protected function expectNotFoundAt(string $domain, string $path, string $segment): void
    {
        $url = sprintf('https://%s/%s/%s', $domain, $path, $segment);
        GuzzleClientFaker::expectNotFoundForUrl($url);
    }

    /**
     * Stage a failing response other than 404 — server error, non-JSON body,
     * empty graph.
     */
    protected function expectFailure(string $segment, int $status, string $body = ''): void
    {
        $url = sprintf('https://%s/%s/%s', $this->fixtureDomain, $this->fixturePath, $segment);
        GuzzleClientFaker::expectUrl(
            $url,
            new Response($status, [], $body),
            $status . ' ' . $url
        );
    }

    /**
     * A 5xx is retried: one response per attempt, and maxAttempts defaults to 3.
     */
    protected function expectExhaustedRetry(string $segment, int $status = 500): void
    {
        foreach ([1, 2, 3] as $attempt) {
            $this->expectFailure($segment, $status);
        }
    }

    /**
     * Stage a failing response for a URL that doesn't fit the
     * `<domain>/<path>/<segment>` convention — image downloads, for instance.
     */
    protected function expectFailureForUrl(string $url, int $status, string $body = ''): void
    {
        GuzzleClientFaker::expectUrl(
            $url,
            new Response($status, [], $body),
            $status . ' ' . $url
        );
    }

    /**
     * @return string[]
     */
    private function getLogFiles(): array
    {
        return [
            self::getInstancePath() . '/typo3temp/var/log/typo3_0493d91d8e.log',
            $this->getErrorLogFile(),
        ];
    }

    protected function getErrorLogFile(): string
    {
        return self::getInstancePath() . '/typo3temp/var/log/typo3_error_0493d91d8e.log';
    }

    /**
     * Queues a manual job and handles its starting message, taken off the transport first as the consumer takes it.
     *
     * @return int the job's uid
     */
    protected function startJob(int $configurationUid, bool $skipMedia = false, bool $bypassCache = false): int
    {
        $job = $this->get(ImportJobs::class)->queueManual($configurationUid, $skipMedia, $bypassCache, 1);

        return $this->handleImportStarted($job);
    }

    /**
     * @return int the job's uid
     */
    protected function startScheduledJob(int $configurationUid): int
    {
        return $this->handleImportStarted($this->get(ImportJobs::class)->queueScheduled($configurationUid));
    }

    protected function handleImportStarted(?int $job): int
    {
        $this->assertIsInt($job);
        $this->takeQueuedMessages();
        $this->workaroundExtbaseConfiguration();
        $this->get(ImportStartedHandler::class)(new ImportStarted($job));

        return $job;
    }

    /**
     * Starts a manual job, handles each of its items in turn and finishes it, as the consumer would.
     *
     * @return int the job's uid
     */
    protected function importJob(int $configurationUid, bool $skipMedia = false, bool $bypassCache = false): int
    {
        return $this->completeJob($this->startJob($configurationUid, $skipMedia, $bypassCache));
    }

    /**
     * @return int the job's uid
     */
    protected function importScheduledJob(int $configurationUid): int
    {
        return $this->completeJob($this->startScheduledJob($configurationUid));
    }

    protected function completeJob(int $job): int
    {
        foreach ($this->jobItems($job) as $item) {
            $item['action'] === 'delete'
                ? $this->handleDeleteRoot($job, $item['uid'])
                : $this->handleImportRoot($job, $item['uid']);
        }

        $this->handleImportFinished($job);

        return $job;
    }

    /**
     * Handles the item's message, taken off the transport first as the consumer takes it.
     */
    protected function handleDeleteRoot(int $job, int $item): void
    {
        $this->takeQueuedMessages();
        $this->get(DeleteRootHandler::class)(new DeleteRoot($job, $item));
    }

    /**
     * Handles the item's message, taken off the transport first as the consumer takes it.
     */
    protected function handleImportRoot(int $job, int $item): void
    {
        $this->takeQueuedMessages();
        $this->get(ImportRootHandler::class)(new ImportRoot($job, $item));
    }

    /**
     * Handles the job's finishing message, taken off the transport first as the consumer takes it.
     */
    protected function handleImportFinished(int $job): void
    {
        $this->takeQueuedMessages();
        $this->get(ImportFinishedHandler::class)(new ImportFinished($job));
    }

    /**
     * Handles an item's message that its budget aborts, then fails the message as the worker does, so the job's
     * log holds what the item recorded.
     */
    protected function handleImportRootAbortedByBudget(int $job, int $item): MessageBudgetExhaustedException
    {
        try {
            $this->handleImportRoot($job, $item);
        } catch (MessageBudgetExhaustedException $exception) {
            $this->failMessage(new ImportRoot($job, $item));

            return $exception;
        }

        $this->fail('The item was not aborted by its budget.');
    }

    /**
     * The deadline reads the first offset when its message starts and one more at each check.
     */
    protected function clockMessageDeadline(int ...$secondsElapsed): void
    {
        $instants = array_map(
            static fn (int $seconds): DateTimeImmutable => new DateTimeImmutable('@' . (1795600000 + $seconds)),
            $secondsElapsed
        );
        // @phpstan-ignore method.notFound (functional test container is the Symfony Container, which has set())
        $this->getContainer()->set(MessageDeadline::class, new MessageDeadline(new SteppingClock(...$instants)));
    }

    /**
     * Empties the transport, as the consumer does when it takes a message.
     */
    protected function takeQueuedMessages(): void
    {
        $this->getConnectionPool()->getConnectionForTable('sys_messenger_messages')->truncate('sys_messenger_messages');
    }

    /**
     * @return array<string, mixed>
     */
    protected function jobRow(int $uid): array
    {
        $row = $this->getConnectionPool()->getConnectionForTable('tx_thuecat_import_job')
            ->select(['*'], 'tx_thuecat_import_job', ['uid' => $uid])
            ->fetchAssociative()
        ;
        $this->assertIsArray($row);

        return $row;
    }

    /**
     * @return array{status: mixed, ended_at: mixed, done_items: mixed, failed_items: mixed, skipped_items: mixed}
     */
    protected function jobOutcome(int $uid): array
    {
        $row = $this->jobRow($uid);

        return [
            'status' => $row['status'],
            'ended_at' => $row['ended_at'],
            'done_items' => $row['done_items'],
            'failed_items' => $row['failed_items'],
            'skipped_items' => $row['skipped_items'],
        ];
    }

    protected function jobLog(int $job): int
    {
        $log = $this->jobRow($job)['import_log'];
        $this->assertIsInt($log);

        return $log;
    }

    /**
     * @return list<string> in their position's order
     */
    protected function jobItemStates(int $job): array
    {
        return array_column($this->jobItems($job), 'state');
    }

    /**
     * @return list<array{uid: int, target: string, action: string, state: string, duration: int}> in their position's order
     */
    protected function jobItems(int $job): array
    {
        $rows = $this->getConnectionPool()->getConnectionForTable('tx_thuecat_import_job_item')
            ->select(['uid', 'target', 'action', 'state', 'duration'], 'tx_thuecat_import_job_item', ['job' => $job], [], ['position' => 'ASC'])
            ->fetchAllAssociative()
        ;

        $items = [];
        foreach ($rows as $row) {
            $this->assertIsInt($row['uid']);
            $this->assertIsString($row['target']);
            $this->assertIsString($row['action']);
            $this->assertIsString($row['state']);
            $this->assertIsInt($row['duration']);
            $items[] = ['uid' => $row['uid'], 'target' => $row['target'], 'action' => $row['action'], 'state' => $row['state'], 'duration' => $row['duration']];
        }

        return $items;
    }

    /**
     * @return list<string> the distinct severities of all log entries, sorted
     */
    protected function logSeverities(): array
    {
        $severities = $this->getConnectionPool()->getQueryBuilderForTable('tx_thuecat_import_log_entry')
            ->selectLiteral('DISTINCT severity')
            ->from('tx_thuecat_import_log_entry')
            ->orderBy('severity')
            ->executeQuery()
            ->fetchFirstColumn()
        ;
        $this->assertContainsOnlyString($severities);

        return $severities;
    }

    /**
     * Data drift is worth a warning, never an error.
     */
    protected function assertWarnsWithoutError(string $message = ''): void
    {
        $severities = $this->logSeverities();
        $this->assertContains('warning', $severities, $message);
        $this->assertNotContains('error', $severities, $message);
    }

    /**
     * @return list<mixed> the field and value of each removal, in log order
     */
    protected function removedUpstreamContexts(): array
    {
        return array_column($this->getLogEntriesOfType('removedUpstream'), 'context');
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function getLogEntriesOfType(string $type): array
    {
        return $this->getConnectionPool()
            ->getConnectionForTable('tx_thuecat_import_log_entry')
            ->select(
                ['type', 'severity', 'table_name', 'remote_id', 'message', 'context'],
                'tx_thuecat_import_log_entry',
                ['type' => $type],
                [],
                ['uid' => 'ASC']
            )
            ->fetchAllAssociative()
        ;
    }

    /**
     * @return array<mixed> the decoded context of the only log entry of that type
     */
    protected function logEntryContext(string $type): array
    {
        $entries = $this->getLogEntriesOfType($type);
        $this->assertCount(1, $entries);
        $this->assertIsString($entries[0]['context']);
        $context = json_decode($entries[0]['context'], true);
        $this->assertIsArray($context);

        return $context;
    }

    protected function assertOrigin(string $table, string $remoteId, int $configurationUid, string $configurationTitle, string $syncId): void
    {
        $this->assertSame(
            [
                'origin_configuration_uid' => $configurationUid,
                'origin_configuration_title' => $configurationTitle,
                'origin_sync_id' => $syncId,
            ],
            $this->fetchColumnsByRemoteId($table, $remoteId, ['origin_configuration_uid', 'origin_configuration_title', 'origin_sync_id']),
            $table . ' ' . $remoteId
        );
    }

    protected function assertSingleUnmatchedValue(string $table, string $remoteId, string $property, string $value): void
    {
        $entries = $this->getLogEntriesOfType('valueUnmatched');
        $this->assertCount(1, $entries);
        $this->assertSame($remoteId, $entries[0]['remote_id']);
        $this->assertSame($table, $entries[0]['table_name']);
        $message = $entries[0]['message'];
        $this->assertIsString($message);
        $this->assertStringContainsString($property, $message);
        $this->assertStringContainsString($value, $message);
    }

    protected function assertSingleSkippedReferenceNaming(string $needle, string $message = ''): void
    {
        $entries = $this->getSkippedReferenceLogEntries();
        $this->assertCount(1, $entries);
        $logged = $entries[0]['message'] ?? null;
        $this->assertIsString($logged);
        $this->assertStringContainsString($needle, $logged, $message);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function getSkippedReferenceLogEntries(): array
    {
        return $this->getConnectionPool()
            ->getConnectionForTable('tx_thuecat_import_log_entry')
            ->select(
                ['type', 'severity', 'table_name', 'remote_id', 'message'],
                'tx_thuecat_import_log_entry',
                ['type' => 'referenceSkipped'],
                [],
                ['uid' => 'ASC']
            )
            ->fetchAllAssociative()
        ;
    }
}
