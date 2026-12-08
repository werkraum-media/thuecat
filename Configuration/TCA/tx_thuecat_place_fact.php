<?php

declare(strict_types=1);

defined('TYPO3') || die();

return (static function (string $tableName): array {
    $languagePath = 'LLL:EXT:thuecat/Resources/Private/Language/locallang_tca.xlf:' . $tableName;

    return [
        'ctrl' => [
            'label' => 'property',
            'iconfile' => 'EXT:thuecat/Resources/Public/Icons/' . $tableName . '.svg',
            'tstamp' => 'tstamp',
            'crdate' => 'crdate',
            'delete' => 'deleted',
            'sortby' => 'sorting',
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
            'remote_id' => [
                'label' => $languagePath . '.remote_id',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'readOnly' => true,
                    'searchable' => false,
                ],
            ],
            'property' => [
                'label' => $languagePath . '.property',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
            'value' => [
                'label' => $languagePath . '.value',
                'config' => [
                    'type' => 'text',
                    'searchable' => false,
                ],
            ],
            'value_number' => [
                'label' => $languagePath . '.value_number',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'number',
                    'format' => 'decimal',
                    'nullable' => true,
                ],
            ],
            'unit' => [
                'label' => $languagePath . '.unit',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
            'datatype' => [
                'label' => $languagePath . '.datatype',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
        ],
        'palettes' => [
            'language' => ['showitem' => 'sys_language_uid, l18n_parent'],
        ],
        'types' => [
            '0' => [
                'showitem' => 'property, value, value_number, unit, datatype, remote_id, --palette--;;language',
            ],
        ],
    ];
})('tx_thuecat_place_fact');
