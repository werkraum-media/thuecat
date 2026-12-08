<?php

declare(strict_types=1);

defined('TYPO3') || die();

return (static function (string $tableName): array {
    $languagePath = 'LLL:EXT:thuecat/Resources/Private/Language/locallang_tca.xlf:' . $tableName;

    return [
        'ctrl' => [
            'label' => 'street',
            'iconfile' => 'EXT:thuecat/Resources/Public/Icons/' . $tableName . '.svg',
            'label_alt' => 'zip,city',
            'label_alt_force' => true,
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
            'street' => [
                'label' => $languagePath . '.street',
                'config' => [
                    'type' => 'input',
                ],
            ],
            'zip' => [
                'label' => $languagePath . '.zip',
                'config' => [
                    'type' => 'input',
                    'size' => 10,
                ],
            ],
            'city' => [
                'label' => $languagePath . '.city',
                'config' => [
                    'type' => 'input',
                ],
            ],
            'region' => [
                'label' => $languagePath . '.region',
                'config' => [
                    'type' => 'input',
                ],
            ],
            'country' => [
                'label' => $languagePath . '.country',
                'config' => [
                    'type' => 'input',
                ],
            ],
            'email' => [
                'label' => $languagePath . '.email',
                'config' => [
                    'type' => 'email',
                ],
            ],
            'phone' => [
                'label' => $languagePath . '.phone',
                'config' => [
                    'type' => 'input',
                ],
            ],
            'fax' => [
                'label' => $languagePath . '.fax',
                'config' => [
                    'type' => 'input',
                ],
            ],
            // Not type=number/decimal: DataHandler rounds those on write,
            // which moves a coordinate by kilometres. Stored verbatim instead.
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
                ],
            ],
        ],
        'types' => [
            '0' => [
                'showitem' => 'street, zip, city, region, country, email, phone, fax, latitude, longitude, remote_id',
            ],
        ],
    ];
})('tx_thuecat_address');
