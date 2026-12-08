<?php

declare(strict_types=1);

use WerkraumMedia\ThueCat\Import\Parser\Entity\TrailLocationEntity;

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
            'location_type' => [
                'label' => $languagePath . '.location_type',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'items' => [
                        [
                            'label' => $languagePath . '.location_type.start',
                            'value' => TrailLocationEntity::TYPE_START,
                        ],
                        [
                            'label' => $languagePath . '.location_type.end',
                            'value' => TrailLocationEntity::TYPE_END,
                        ],
                    ],
                    'default' => TrailLocationEntity::TYPE_START,
                ],
            ],
            'title' => [
                'label' => $languagePath . '.title',
                'config' => [
                    'type' => 'input',
                ],
            ],
            // stored as string to preserve precision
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
                'showitem' => 'location_type, title, latitude, longitude, remote_id',
            ],
        ],
    ];
})('tx_thuecat_trail_location');
