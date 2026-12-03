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

use Codappix\Typo3PhpDatasets\TestingFramework;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportConfiguration;
use WerkraumMedia\ThueCat\Domain\Repository\Backend\ImportConfigurationRepository;

/**
 * The environment every thuecat functional test shares: the extensions
 * thuecat needs to boot, and read helpers for any table.
 *
 * The lists are published as constants. A class needing more redeclares the
 * property and spreads the constant of the base it extends, e.g.
 * `[...AbstractFunctionalTestCase::CORE_EXTENSIONS, 'seo']`.
 */
abstract class AbstractFunctionalTestCase extends FunctionalTestCase
{
    use TestingFramework;

    /** thuecat's composer requirements beyond the framework defaults; the framework refuses to boot without them. */
    public const CORE_EXTENSIONS = [
        'filelist',
        'filemetadata',
        'install',
        'scheduler',
        'seo',
    ];

    /** TYPO3 does not enforce thuecat's dependency on events, so it is listed explicitly. */
    public const TEST_EXTENSIONS = [
        'werkraummedia/thuecat',
        'werkraummedia/events',
    ];

    /**
     * DataHandler commits every statement on its own. Waiting for the disk each time took three quarters of an import
     * test's run time, and a test database need not survive a crash.
     */
    public const CONFIGURATION = [
        'DB' => [
            'Connections' => [
                'Default' => [
                    'initCommands' => "PRAGMA synchronous = OFF\nPRAGMA journal_mode = MEMORY",
                ],
            ],
        ],
    ];

    protected array $configurationToUseInTestInstance = self::CONFIGURATION;

    protected array $coreExtensionsToLoad = self::CORE_EXTENSIONS;

    protected array $testExtensionsToLoad = self::TEST_EXTENSIONS;

    /**
     * Parallel runners (infection, paratest) set TEST_TOKEN per process. The
     * framework keys the instance and its sqlite database on the class alone,
     * so two processes running the same class would share and wipe one instance.
     */
    protected static function getInstanceIdentifier(): string
    {
        $token = getenv('TEST_TOKEN');
        if (!is_string($token) || $token === '') {
            return parent::getInstanceIdentifier();
        }

        return substr(sha1(static::class . '-' . $token), 0, 7);
    }

    /**
     * The framework deletes the instance an earlier process left behind, link targets first. Infection's file wrapper
     * reports a dangling link as missing, so it would stay and fail the first test of the class in its setup.
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        $configurationPath = static::getInstancePath() . '/typo3conf';
        $sitesPath = $configurationPath . '/sites';
        if (is_dir($configurationPath)
            && in_array('sites', scandir($configurationPath) ?: [], true)
            && (is_link($sitesPath) || !is_dir($sitesPath))
        ) {
            unlink($sitesPath);
        }
    }

    /**
     * The database resets between tests, the storage's files do not: a leftover file would be reused instead of
     * downloaded.
     */
    protected function tearDown(): void
    {
        GeneralUtility::rmdir($this->instancePath . '/fileadmin-thuecat', true);

        parent::tearDown();
    }

    /**
     * A local storage holding the `thuecat` folder that file folder `1:/thuecat/` names, created as the first
     * storage. DataHandler refuses references into the fallback storage.
     *
     * @return string the absolute path of the `thuecat` folder
     */
    protected function createFileStorage(): string
    {
        $basePath = $this->instancePath . '/fileadmin-thuecat';
        GeneralUtility::mkdir_deep($basePath);
        $storageUid = $this->get(StorageRepository::class)->createLocalStorage('ThueCat test storage', $basePath, 'absolute');
        $this->get(StorageRepository::class)->getStorageObject($storageUid)->createFolder('thuecat');

        return $basePath . '/thuecat';
    }

    /**
     * @return list<string> absolute paths of the import staging folders directly under $folder
     */
    protected function stagingFoldersIn(string $folder): array
    {
        return glob($folder . '/_thuecat_import_*') ?: [];
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function getTcaOfTable(string $table): array
    {
        $tca = $GLOBALS['TCA'] ?? null;
        $this->assertIsArray($tca);
        $tableTca = $tca[$table] ?? null;
        $this->assertIsArray($tableTca, $table);

        return $tableTca;
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function getTcaOfColumn(string $table, string $field): array
    {
        $columns = $this->getTcaOfTable($table)['columns'] ?? null;
        $this->assertIsArray($columns, $table);
        $column = $columns[$field] ?? null;
        $this->assertIsArray($column, $table . '.' . $field);

        return $column;
    }

    /**
     * @param array<string, int|string> $criteria
     */
    protected function countRowsMatching(string $table, array $criteria): int
    {
        return $this->getConnectionPool()->getConnectionForTable($table)->count('*', $table, $criteria);
    }

    /**
     * @param array<string, int|string> $criteria
     *
     * @return list<mixed> in the order of the rows' uids
     */
    protected function fetchColumnMatching(string $table, string $column, array $criteria): array
    {
        return $this->getConnectionPool()->getConnectionForTable($table)
            ->select([$column], $table, $criteria, [], ['uid' => 'ASC'])
            ->fetchFirstColumn()
        ;
    }

    protected function countRows(string $table): int
    {
        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());

        $count = $queryBuilder
            ->count('uid')
            ->from($table)
            ->executeQuery()
            ->fetchOne()
        ;

        return is_numeric($count) ? (int)$count : 0;
    }

    protected function fetchUidByRemoteId(string $table, string $remoteId): int
    {
        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());

        $value = $queryBuilder
            ->select('uid')
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq(
                    'remote_id',
                    $queryBuilder->createNamedParameter($remoteId)
                )
            )
            ->executeQuery()
            ->fetchOne()
        ;

        return is_numeric($value) ? (int)$value : 0;
    }

    /**
     * The language of every row carrying the remote id on the storage page, one entry per row, so a duplicate
     * translation shows twice. The page keeps other sites' imports of the same remote id out.
     *
     * @return list<int>
     */
    protected function fetchLanguagesByRemoteId(string $table, string $remoteId, int $storagePid): array
    {
        $languageField = $this->get(TcaSchemaFactory::class)
            ->get($table)
            ->getCapability(TcaSchemaCapability::Language)
            ->getLanguageField()
            ->getName()
        ;

        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());

        $languages = $queryBuilder
            ->select($languageField)
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq(
                    'remote_id',
                    $queryBuilder->createNamedParameter($remoteId)
                ),
                $queryBuilder->expr()->eq(
                    'pid',
                    $queryBuilder->createNamedParameter($storagePid, Connection::PARAM_INT)
                )
            )
            ->orderBy($languageField)
            ->executeQuery()
            ->fetchFirstColumn()
        ;

        return array_values(array_map(intval(...), array_filter($languages, is_numeric(...))));
    }

    /** @return array<string, mixed> */
    protected function fetchRowByRemoteId(string $table, string $remoteId): array
    {
        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());

        $row = $queryBuilder
            ->select('*')
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq(
                    'remote_id',
                    $queryBuilder->createNamedParameter($remoteId)
                )
            )
            ->executeQuery()
            ->fetchAssociative()
        ;

        $this->assertIsArray($row, 'No record in ' . $table . ' for ' . $remoteId);

        return $row;
    }

    /**
     * The target must be stored: a missing one has uid 0, which an unset relation column would match.
     */
    protected function assertRelates(string $table, string $remoteId, string $field, string $targetTable, string $targetRemoteId): void
    {
        $targetUid = $this->fetchUidByRemoteId($targetTable, $targetRemoteId);
        $this->assertGreaterThan(0, $targetUid, $targetRemoteId . ' is not stored in ' . $targetTable . '.');

        $value = $this->fetchRowByRemoteId($table, $remoteId)[$field] ?? null;
        $this->assertIsScalar($value, $field);
        $this->assertSame((string)$targetUid, (string)$value, $field);
    }

    /**
     * Translations of one default-language row, keyed by language. Languages without a row are absent.
     * Field names come from the schema, since the parent pointer differs per table.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function fetchTranslationsByParent(string $table, int $parentUid): array
    {
        $capability = $this->get(TcaSchemaFactory::class)
            ->get($table)
            ->getCapability(TcaSchemaCapability::Language)
        ;
        $parentField = $capability->getTranslationOriginPointerField()->getName();
        $languageField = $capability->getLanguageField()->getName();

        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());

        $rows = $queryBuilder
            ->select('*')
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq(
                    $parentField,
                    $queryBuilder->createNamedParameter($parentUid, Connection::PARAM_INT)
                )
            )
            ->executeQuery()
            ->fetchAllAssociative()
        ;

        $byLanguage = [];
        foreach ($rows as $row) {
            $language = $row[$languageField] ?? null;
            if (!is_numeric($language)) {
                continue;
            }

            $byLanguage[(int)$language] = $row;
        }

        return $byLanguage;
    }

    /** @return array<int, array<string, mixed>> */
    protected function fetchTranslationsByParentRemoteId(string $table, string $remoteId): array
    {
        return $this->fetchTranslationsByParent($table, $this->fetchUidByRemoteId($table, $remoteId));
    }

    /**
     * The given columns of the row, in the given order, so an assertion compares only what it names.
     *
     * @param list<string> $columns
     *
     * @return array<string, mixed>
     */
    protected function fetchColumnsByRemoteId(string $table, string $remoteId, array $columns): array
    {
        $row = $this->fetchRowByRemoteId($table, $remoteId);

        $selected = [];
        foreach ($columns as $column) {
            $this->assertArrayHasKey($column, $row, 'No column ' . $column . ' in ' . $table);
            $selected[$column] = $row[$column];
        }

        return $selected;
    }

    /**
     * The foreign uids of one MM relation field, in stored order. The MM table comes from the field's TCA.
     *
     * @return list<int>
     */
    protected function fetchMmRelatedUids(string $table, int $uid, string $field): array
    {
        $mmTable = $this->get(TcaSchemaFactory::class)
            ->get($table)
            ->getField($field)
            ->getConfiguration()['MM'] ?? null
        ;
        $this->assertIsString($mmTable, $table . '.' . $field . ' is not an MM relation.');

        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($mmTable);
        $queryBuilder->getRestrictions()->removeAll();

        $uids = $queryBuilder
            ->select('uid_foreign')
            ->from($mmTable)
            ->where($queryBuilder->expr()->eq(
                'uid_local',
                $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)
            ))
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchFirstColumn()
        ;

        return array_map(static fn (mixed $uid): int => is_numeric($uid) ? (int)$uid : 0, $uids);
    }

    /**
     * The foreign uids an MM relation field of the default-language record with this remote_id relates, in stored order.
     *
     * @return list<int>
     */
    protected function fetchMmRelatedUidsByRemoteId(string $table, string $ownerRemoteId, string $field): array
    {
        return $this->fetchMmRelatedUids($table, $this->fetchUidByRemoteId($table, $ownerRemoteId), $field);
    }

    /**
     * The remote_ids an MM relation field of one record relates, in stored order.
     *
     * @return list<string>
     */
    protected function fetchMmRelatedRemoteIds(string $table, string $ownerRemoteId, string $field): array
    {
        $foreignTable = $this->get(TcaSchemaFactory::class)
            ->get($table)
            ->getField($field)
            ->getConfiguration()['foreign_table'] ?? null
        ;
        $this->assertIsString($foreignTable, $table . '.' . $field . ' names no foreign table.');

        $remoteIds = [];
        foreach ($this->fetchMmRelatedUidsByRemoteId($table, $ownerRemoteId, $field) as $uid) {
            $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($foreignTable);
            $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
            $remoteId = $queryBuilder
                ->select('remote_id')
                ->from($foreignTable)
                ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
                ->executeQuery()
                ->fetchOne()
            ;
            $remoteIds[] = is_string($remoteId) ? $remoteId : '';
        }

        return $remoteIds;
    }

    /**
     * Category and keyword relations store the record on the foreign side of sys_category_record_mm.
     *
     * @return list<int>
     */
    protected function fetchMmRelatedCategoryUids(string $table, int $uid, string $field): array
    {
        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable('sys_category_record_mm');
        $queryBuilder->getRestrictions()->removeAll();

        $uids = $queryBuilder
            ->select('uid_local')
            ->from('sys_category_record_mm')
            ->where(
                $queryBuilder->expr()->eq('uid_foreign', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter($table)),
                $queryBuilder->expr()->eq('fieldname', $queryBuilder->createNamedParameter($field))
            )
            ->orderBy('sorting_foreign')
            ->executeQuery()
            ->fetchFirstColumn()
        ;

        return array_map(static fn (mixed $uid): int => is_numeric($uid) ? (int)$uid : 0, $uids);
    }

    protected function countDeletedRows(string $table): int
    {
        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
        // intentional, we count deleted rows here
        $queryBuilder->getRestrictions()->removeAll();

        $count = $queryBuilder
            ->count('uid')
            ->from($table)
            ->where($queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(1, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne()
        ;

        return is_numeric($count) ? (int)$count : 0;
    }

    /** @return list<array<string, mixed>> */
    protected function fetchChildren(string $table): array
    {
        $languageField = $this->get(TcaSchemaFactory::class)
            ->get($table)
            ->getCapability(TcaSchemaCapability::Language)
            ->getLanguageField()
            ->getName()
        ;

        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());

        return $queryBuilder
            ->select('*')
            ->from($table)
            ->where($queryBuilder->expr()->eq(
                $languageField,
                $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
            ))
            ->orderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative()
        ;
    }

    /**
     * Default-language rows in uid order, each reduced to the given columns in the given order. Values come as the
     * database returns them, so a decimal reads as its stored string.
     *
     * @param list<string> $columns
     * @param array<string, int|string> $criteria
     *
     * @return list<list<mixed>>
     */
    protected function fetchChildColumns(string $table, array $columns, array $criteria = []): array
    {
        $schema = $this->get(TcaSchemaFactory::class)->get($table);
        if ($schema->hasCapability(TcaSchemaCapability::Language)) {
            $criteria[$schema->getCapability(TcaSchemaCapability::Language)->getLanguageField()->getName()] = 0;
        }

        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $queryBuilder->select(...$columns)->from($table)->orderBy('uid');
        foreach ($criteria as $column => $value) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq(
                $column,
                $queryBuilder->createNamedParameter($value, is_int($value) ? Connection::PARAM_INT : Connection::PARAM_STR)
            ));
        }

        return array_map(array_values(...), $queryBuilder->executeQuery()->fetchAllAssociative());
    }

    /**
     * @return list<string>
     */
    protected function fetchChildRemoteIds(string $table): array
    {
        return array_map(
            static fn (array $row): string => is_string($row['remote_id'] ?? null) ? $row['remote_id'] : '',
            $this->fetchChildren($table)
        );
    }

    /**
     * Rows in all languages, not only the default.
     *
     * @return list<array<string, mixed>>
     */
    protected function fetchAllChildren(string $table): array
    {
        $languageField = $this->get(TcaSchemaFactory::class)
            ->get($table)
            ->getCapability(TcaSchemaCapability::Language)
            ->getLanguageField()
            ->getName()
        ;

        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());

        return $queryBuilder
            ->select('*')
            ->from($table)
            ->orderBy($languageField)
            ->addOrderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative()
        ;
    }

    /**
     * Extbase repositories need a request to read their configuration from; tests have none.
     */
    protected function workaroundExtbaseConfiguration(): void
    {
        $fakeRequest = new ServerRequest();
        $fakeRequest = $fakeRequest->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);

        $this->get(ConfigurationManagerInterface::class)
            ->setRequest($fakeRequest)
        ;
    }

    /**
     * @param array<string, int|string> $values
     */
    protected function insertImportJob(array $values): void
    {
        $this->getConnectionPool()->getConnectionForTable('tx_thuecat_import_job')->insert('tx_thuecat_import_job', $values);
    }

    /**
     * @param array<string, int|string> $values
     */
    protected function updateImportConfiguration(int $uid, array $values): void
    {
        $this->getConnectionPool()->getConnectionForTable('tx_thuecat_import_configuration')
            ->update('tx_thuecat_import_configuration', $values, ['uid' => $uid])
        ;
    }

    protected function importConfigurationValue(int $uid, string $column): mixed
    {
        return $this->getConnectionPool()->getConnectionForTable('tx_thuecat_import_configuration')
            ->select([$column], 'tx_thuecat_import_configuration', ['uid' => $uid])
            ->fetchOne()
        ;
    }

    protected function fetchImportConfiguration(int $uid): ImportConfiguration
    {
        $this->workaroundExtbaseConfiguration();
        $configuration = $this->get(ImportConfigurationRepository::class)->findOneByUid($uid);
        $this->assertInstanceOf(ImportConfiguration::class, $configuration, 'Fixture configuration uid=' . $uid . ' not found');

        return $configuration;
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $dataMap
     */
    protected function processDataMap(array $dataMap, string $operation = 'process the data map'): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->bypassAccessCheckForRecords = true;
        $dataHandler->start($dataMap, []);
        $dataHandler->process_datamap();

        $this->assertDataHandlerSucceeded($dataHandler, $operation);
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $cmdMap
     */
    protected function processCmdMap(array $cmdMap, string $operation = 'process the command map'): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->bypassAccessCheckForRecords = true;
        $dataHandler->start([], $cmdMap);
        $dataHandler->process_cmdmap();

        $this->assertDataHandlerSucceeded($dataHandler, $operation);
    }

    protected function assertDataHandlerSucceeded(DataHandler $dataHandler, string $operation): void
    {
        $this->assertSame([], $dataHandler->errorLog, 'DataHandler must ' . $operation . ' cleanly: ' . implode(', ', $dataHandler->errorLog));
    }
}
