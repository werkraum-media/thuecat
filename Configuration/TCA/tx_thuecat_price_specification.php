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
                    'type' => 'text',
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
            'price' => [
                'label' => $languagePath . '.price',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'number',
                    'format' => 'decimal',
                ],
            ],
            'currency' => [
                'label' => $languagePath . '.currency',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
            'calculation_rule' => [
                'label' => $languagePath . '.calculation_rule',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
            'price_type' => [
                'label' => $languagePath . '.price_type',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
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
            'valid_through' => [
                'label' => $languagePath . '.valid_through',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'datetime',
                    'format' => 'date',
                    'dbType' => 'date',
                    'nullable' => true,
                ],
            ],
        ],
        'palettes' => [
            'language' => ['showitem' => 'sys_language_uid, l18n_parent'],
        ],
        'types' => [
            '0' => [
                'showitem' => 'title, description, price, currency, calculation_rule, price_type, valid_from, valid_through, remote_id, --palette--;;language',
            ],
        ],
    ];
})('tx_thuecat_price_specification');
