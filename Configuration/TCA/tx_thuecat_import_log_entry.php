<?php

declare(strict_types=1);

defined('TYPO3') || die();

return (static function (string $extensionKey, string $tableName): array {
    $languagePath = 'LLL:EXT:thuecat/Resources/Private/Language/locallang_tca.xlf:' . $tableName;
    $flexFormConfigurationPath = 'FILE:EXT:thuecat/Configuration/FlexForm/';

    return [
        'ctrl' => [
            'label' => 'type',
            'label_alt' => 'remote_id, table_name, record_uid',
            'label_alt_force' => true,
            'iconfile' => 'EXT:thuecat/Resources/Public/Icons/' . $tableName . '.svg',
            'type' => 'type',
            'default_sortby' => 'crdate',
            'tstamp' => 'tstamp',
            'crdate' => 'crdate',
            'delete' => 'deleted',
            'title' => $languagePath,
            'enablecolumns' => [
                'disabled' => 'disable',
            ],
            'security' => [
                'ignoreRootLevelRestriction' => true,
            ],
            'rootLevel' => 1,
            'hideTable' => true,
        ],
        'columns' => [
            'type' => [
                'label' => $languagePath . '.type',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'items' => [
                        [
                            'label' => $languagePath . '.type.savingEntity',
                            'value' => 'savingEntity',
                        ],
                        [
                            'label' => $languagePath . '.type.mappingError',
                            'value' => 'mappingError',
                        ],
                        [
                            'label' => $languagePath . '.type.fetchingError',
                            'value' => 'fetchingError',
                        ],
                        [
                            'label' => $languagePath . '.type.dataHandlerError',
                            'value' => 'dataHandlerError',
                        ],
                        [
                            'label' => $languagePath . '.type.runAborted',
                            'value' => 'runAborted',
                        ],
                        [
                            'label' => $languagePath . '.type.runFailed',
                            'value' => 'runFailed',
                        ],
                        [
                            'label' => $languagePath . '.type.retriesRecovered',
                            'value' => 'retriesRecovered',
                        ],
                        [
                            'label' => $languagePath . '.type.categoryParentChosen',
                            'value' => 'categoryParentChosen',
                        ],
                        [
                            'label' => $languagePath . '.type.categoryParentUnpreferred',
                            'value' => 'categoryParentUnpreferred',
                        ],
                        [
                            'label' => $languagePath . '.type.categoryWithoutHierarchy',
                            'value' => 'categoryWithoutHierarchy',
                        ],
                        [
                            'label' => $languagePath . '.type.vocabularyStale',
                            'value' => 'vocabularyStale',
                        ],
                        [
                            'label' => $languagePath . '.type.vocabularyUnavailable',
                            'value' => 'vocabularyUnavailable',
                        ],
                        [
                            'label' => $languagePath . '.type.categoriesFieldMissing',
                            'value' => 'categoriesFieldMissing',
                        ],
                        [
                            'label' => $languagePath . '.type.referenceSkipped',
                            'value' => 'referenceSkipped',
                        ],
                        [
                            'label' => $languagePath . '.type.referenceUnrelatable',
                            'value' => 'referenceUnrelatable',
                        ],
                        [
                            'label' => $languagePath . '.type.scheduleDaySkipped',
                            'value' => 'scheduleDaySkipped',
                        ],
                        [
                            'label' => $languagePath . '.type.scheduleDayDropped',
                            'value' => 'scheduleDayDropped',
                        ],
                        [
                            'label' => $languagePath . '.type.eventWithoutDates',
                            'value' => 'eventWithoutDates',
                        ],
                        [
                            'label' => $languagePath . '.type.eventDateSkipped',
                            'value' => 'eventDateSkipped',
                        ],
                        [
                            'label' => $languagePath . '.type.storageFolderEmpty',
                            'value' => 'storageFolderEmpty',
                        ],
                        [
                            'label' => $languagePath . '.type.rateLimited',
                            'value' => 'rateLimited',
                        ],
                        [
                            'label' => $languagePath . '.type.itemFailed',
                            'value' => 'itemFailed',
                        ],
                        [
                            'label' => $languagePath . '.type.itemDropped',
                            'value' => 'itemDropped',
                        ],
                        [
                            'label' => $languagePath . '.type.removedUpstream',
                            'value' => 'removedUpstream',
                        ],
                        [
                            'label' => $languagePath . '.type.categoryMatched',
                            'value' => 'categoryMatched',
                        ],
                        [
                            'label' => $languagePath . '.type.effectiveSettings',
                            'value' => 'effectiveSettings',
                        ],
                        [
                            'label' => $languagePath . '.type.categoryUnmatched',
                            'value' => 'categoryUnmatched',
                        ],
                        [
                            'label' => $languagePath . '.type.eventPlaceMatch',
                            'value' => 'eventPlaceMatch',
                        ],
                        [
                            'label' => $languagePath . '.type.recordReclassification',
                            'value' => 'recordReclassification',
                        ],
                        [
                            'label' => $languagePath . '.type.valueUnmatched',
                            'value' => 'valueUnmatched',
                        ],
                        [
                            'label' => $languagePath . '.type.unmappedProperty',
                            'value' => 'unmappedProperty',
                        ],
                    ],
                ],
            ],
            'kind' => [
                'label' => $languagePath . '.kind',
                'config' => [
                    'type' => 'input',
                    'readOnly' => true,
                ],
            ],
            'remote_id' => [
                'label' => $languagePath . '.remote_id',
                'config' => [
                    'type' => 'input',
                    'readOnly' => true,
                ],
            ],
            'insertion' => [
                'label' => $languagePath . '.insertion',
                'config' => [
                    'type' => 'check',
                    'readOnly' => true,
                ],
            ],
            'table_name' => [
                'label' => $languagePath . '.table_name',
                'config' => [
                    'type' => 'input',
                    'readOnly' => true,
                ],
            ],
            'record_uid' => [
                'label' => $languagePath . '.record_uid',
                'config' => [
                    'type' => 'input',
                    'readOnly' => true,
                ],
            ],
            'errors' => [
                'label' => $languagePath . '.errors',
                'config' => [
                    'type' => 'text',
                    'readOnly' => true,
                ],
            ],
            'import_log' => [
                'label' => $languagePath . '.import_log',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'foreign_table' => 'tx_thuecat_import_log',
                    'readOnly' => true,
                ],
            ],
            'crdate' => [
                'label' => $languagePath . '.crdate',
                'config' => [
                    'type' => 'datetime',
                    'format' => 'datetime',
                    'readOnly' => true,
                ],
            ],
            'severity' => [
                'label' => $languagePath . '.severity',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'items' => [
                        ['label' => $languagePath . '.severity.debug', 'value' => 'debug'],
                        ['label' => $languagePath . '.severity.info', 'value' => 'info'],
                        ['label' => $languagePath . '.severity.notice', 'value' => 'notice'],
                        ['label' => $languagePath . '.severity.warning', 'value' => 'warning'],
                        ['label' => $languagePath . '.severity.error', 'value' => 'error'],
                        ['label' => $languagePath . '.severity.critical', 'value' => 'critical'],
                        ['label' => $languagePath . '.severity.alert', 'value' => 'alert'],
                        ['label' => $languagePath . '.severity.emergency', 'value' => 'emergency'],
                    ],
                    'readOnly' => true,
                ],
            ],
            'message' => [
                'label' => $languagePath . '.message',
                'config' => [
                    'type' => 'text',
                    'readOnly' => true,
                ],
            ],
            'context' => [
                'label' => $languagePath . '.context',
                'config' => [
                    'type' => 'text',
                    'readOnly' => true,
                ],
            ],
        ],
        'palettes' => [
            'always' => [
                'label' => $languagePath . '.palette.always',
                'showitem' => 'type, severity, remote_id, import_log, crdate',
            ],
        ],
        'types' => [
            'savingEntity' => [
                'showitem' => '--palette--;;always, table_name, record_uid, insertion, errors',
            ],
            'mappingError' => [
                'showitem' => '--palette--;;always, errors, message, context',
            ],
            'fetchingError' => [
                'showitem' => '--palette--;;always, errors, message, context',
            ],
            'dataHandlerError' => [
                'showitem' => '--palette--;;always, table_name, record_uid, message, context',
            ],
            'referenceSkipped' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'referenceUnrelatable' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'scheduleDaySkipped' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'scheduleDayDropped' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'eventWithoutDates' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'eventDateSkipped' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'storageFolderEmpty' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'rateLimited' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'runAborted' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'runFailed' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'itemFailed' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'itemDropped' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'removedUpstream' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'retriesRecovered' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'categoryMatched' => [
                'showitem' => '--palette--;;always, kind, table_name, record_uid, context',
            ],
            'categoryUnmatched' => [
                'showitem' => '--palette--;;always, kind, context',
            ],
            'effectiveSettings' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'categoryParentChosen' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'categoryParentUnpreferred' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'categoryWithoutHierarchy' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'vocabularyStale' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'vocabularyUnavailable' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'categoriesFieldMissing' => [
                'showitem' => '--palette--;;always, message, context',
            ],
            'eventPlaceMatch' => [
                'showitem' => '--palette--;;always, kind, table_name, record_uid, message, context',
            ],
            'recordReclassification' => [
                'showitem' => '--palette--;;always, kind, table_name, record_uid, message, context',
            ],
            'valueUnmatched' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
            'unmappedProperty' => [
                'showitem' => '--palette--;;always, table_name, message, context',
            ],
        ],
    ];
})('thuecat', 'tx_thuecat_import_log_entry');
