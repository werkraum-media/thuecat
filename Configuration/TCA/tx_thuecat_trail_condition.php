<?php

declare(strict_types=1);

defined('TYPO3') || die();

return (static function (string $tableName): array {
    $languagePath = 'LLL:EXT:thuecat/Resources/Private/Language/locallang_tca.xlf:' . $tableName;

    return [
        'ctrl' => [
            'label' => 'title',
            'iconfile' => 'EXT:thuecat/Resources/Public/Icons/' . $tableName . '.svg',
            'default_sortby' => 'valid_from',
            'tstamp' => 'tstamp',
            'crdate' => 'crdate',
            'delete' => 'deleted',
            'title' => $languagePath,
            'hideTable' => true,
            'enablecolumns' => [
                'disabled' => 'disable',
            ],
            'transOrigPointerField' => 'l18n_parent',
            'transOrigDiffSourceField' => 'l18n_diffsource',
            'languageField' => 'sys_language_uid',
            'translationSource' => 'l18n_source',
        ],
        'columns' => [
            'title' => [
                'label' => $languagePath . '.title',
                'config' => [
                    'type' => 'input',
                ],
            ],
            'description' => [
                'label' => $languagePath . '.description',
                'config' => [
                    'type' => 'text',
                ],
            ],
            'valid_from' => [
                'label' => $languagePath . '.valid_from',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'datetime',
                    'format' => 'date',
                    'dbType' => 'date',
                    'nullable' => true,
                ],
            ],
            // stored as text to preserve precision
            'latitude' => [
                'label' => $languagePath . '.latitude',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'size' => 20,
                ],
            ],
            'longitude' => [
                'label' => $languagePath . '.longitude',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'size' => 20,
                ],
            ],
            'remote_id' => [
                'label' => $languagePath . '.remote_id',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'readOnly' => true,
                    'searchable' => false,
                ],
            ],
        ],
        'types' => [
            '0' => [
                'showitem' => 'title, description, valid_from, latitude, longitude, remote_id',
            ],
        ],
    ];
})('tx_thuecat_trail_condition');
