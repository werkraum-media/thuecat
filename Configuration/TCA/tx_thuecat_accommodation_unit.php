<?php

declare(strict_types=1);

defined('TYPO3') || die();

return (static function (string $tableName): array {
    $languagePath = 'LLL:EXT:thuecat/Resources/Private/Language/locallang_tca.xlf:' . $tableName;

    return [
        'ctrl' => [
            'label' => 'title',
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
            'title' => [
                'label' => $languagePath . '.title',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
            'description' => [
                'label' => $languagePath . '.description',
                'config' => [
                    'type' => 'text',
                    'searchable' => false,
                ],
            ],
            'number_of_rooms' => [
                'label' => $languagePath . '.number_of_rooms',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'number',
                ],
            ],
            'number_of_bedrooms' => [
                'label' => $languagePath . '.number_of_bedrooms',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'number',
                ],
            ],
            'floor_size' => [
                'label' => $languagePath . '.floor_size',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'number',
                    'format' => 'decimal',
                ],
            ],
            'floor_level' => [
                'label' => $languagePath . '.floor_level',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
            'bookable' => [
                'label' => $languagePath . '.bookable',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'items' => [
                        ['label' => '', 'value' => ''],
                        ['label' => $languagePath . '.boolean.true', 'value' => 'true'],
                        ['label' => $languagePath . '.boolean.false', 'value' => 'false'],
                    ],
                ],
            ],
            'pets_allowed' => [
                'label' => $languagePath . '.pets_allowed',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'items' => [
                        ['label' => '', 'value' => ''],
                        ['label' => $languagePath . '.boolean.true', 'value' => 'true'],
                        ['label' => $languagePath . '.boolean.false', 'value' => 'false'],
                    ],
                ],
            ],
            'amenities' => [
                'label' => $languagePath . '.amenities',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectMultipleSideBySide',
                    'foreign_table' => 'tx_thuecat_vocabulary_term',
                    'MM' => 'tx_thuecat_accommodation_unit_term_mm',
                    'readOnly' => true,
                ],
            ],
        ],
        'palettes' => [
            'language' => ['showitem' => 'sys_language_uid, l18n_parent'],
        ],
        'types' => [
            '0' => [
                'showitem' => 'title, description, number_of_rooms, number_of_bedrooms, floor_size, floor_level, bookable, pets_allowed, amenities, remote_id, --palette--;;language',
            ],
        ],
    ];
})('tx_thuecat_accommodation_unit');
