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
            'offer_type' => [
                'label' => $languagePath . '.offer_type',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
            'availability' => [
                'label' => $languagePath . '.availability',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
            'url' => [
                'label' => $languagePath . '.url',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'input',
                    'searchable' => false,
                ],
            ],
            'price_specifications_inline' => [
                'label' => $languagePath . '.price_specifications_inline',
                'config' => [
                    'type' => 'inline',
                    'foreign_table' => 'tx_thuecat_price_specification',
                    'foreign_field' => 'parentid',
                    'foreign_table_field' => 'parenttable',
                    'appearance' => [
                        'enabledControls' => [
                            'new' => false,
                            'delete' => false,
                        ],
                        'collapseAll' => true,
                        'expandSingle' => true,
                    ],
                    'behaviour' => [
                        'allowLanguageSynchronization' => true,
                    ],
                ],
            ],
        ],
        'palettes' => [
            'language' => ['showitem' => 'sys_language_uid, l18n_parent'],
        ],
        'types' => [
            '0' => [
                'showitem' => 'title, description, offer_type, availability, url, price_specifications_inline, remote_id, --palette--;;language',
            ],
        ],
    ];
})('tx_thuecat_offer');
