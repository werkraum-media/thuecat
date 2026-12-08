<?php

declare(strict_types=1);

use WerkraumMedia\ThueCat\Import\Parser\Entity\OpeningHourSpecificationEntity;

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
            'entry_height' => [
                'label' => $languagePath . '.entry_height',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'number',
                    'format' => 'decimal',
                ],
            ],
            'opening_hours_inline' => [
                'label' => $languagePath . '.opening_hours_inline',
                'config' => [
                    'type' => 'inline',
                    'foreign_table' => 'tx_thuecat_opening_hours',
                    'foreign_field' => 'parentid',
                    'foreign_table_field' => 'parenttable',
                    'foreign_match_fields' => [
                        'specification_type' => OpeningHourSpecificationEntity::TYPE_REGULAR,
                    ],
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
            'special_opening_hours_inline' => [
                'label' => $languagePath . '.special_opening_hours_inline',
                'config' => [
                    'type' => 'inline',
                    'foreign_table' => 'tx_thuecat_opening_hours',
                    'foreign_field' => 'parentid',
                    'foreign_table_field' => 'parenttable',
                    'foreign_match_fields' => [
                        'specification_type' => OpeningHourSpecificationEntity::TYPE_SPECIAL,
                    ],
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
            'parking_spaces_inline' => [
                'label' => $languagePath . '.parking_spaces_inline',
                'config' => [
                    'type' => 'inline',
                    'foreign_table' => 'tx_thuecat_parking_space',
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
                'showitem' => 'title, description, entry_height, opening_hours_inline, special_opening_hours_inline, parking_spaces_inline, remote_id, --palette--;;language',
            ],
        ],
    ];
})('tx_thuecat_parking');
