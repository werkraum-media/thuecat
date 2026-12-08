<?php

declare(strict_types=1);

use WerkraumMedia\ThueCat\Import\Parser\Entity\OpeningHourSpecificationEntity;

defined('TYPO3') || die();

return (static function (string $tableName): array {
    $languagePath = 'LLL:EXT:thuecat/Resources/Private/Language/locallang_tca.xlf:' . $tableName;

    // Booleans keep "not delivered" apart from "no".
    $triState = static fn (string $field): array => [
        'label' => $languagePath . '.' . $field,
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
    ];
    $number = static fn (string $field): array => [
        'label' => $languagePath . '.' . $field,
        'l10n_mode' => 'exclude',
        'config' => [
            'type' => 'number',
        ],
    ];
    $input = static fn (string $field, string $l10nMode = 'exclude'): array => [
        'label' => $languagePath . '.' . $field,
        'l10n_mode' => $l10nMode,
        'config' => [
            'type' => 'input',
            'searchable' => false,
        ],
    ];
    $child = static fn (string $field, string $foreignTable, array $matchFields = []): array => [
        'label' => $languagePath . '.' . $field,
        'config' => array_filter([
            'type' => 'inline',
            'foreign_table' => $foreignTable,
            'foreign_field' => 'parentid',
            'foreign_table_field' => 'parenttable',
            'foreign_match_fields' => $matchFields,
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
        ]),
    ];

    $relationList = static fn (string $field, string $foreignTable): array => [
        'label' => $languagePath . '.' . $field,
        'l10n_mode' => 'exclude',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectMultipleSideBySide',
            'foreign_table' => $foreignTable,
            'readOnly' => true,
        ],
    ];
    $relationSingle = static fn (string $field, string $foreignTable): array => [
        'label' => $languagePath . '.' . $field,
        'l10n_mode' => 'exclude',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'foreign_table' => $foreignTable,
            'default' => 0,
            'items' => [
                ['label' => $languagePath . '.relation.none', 'value' => 0],
            ],
            'readOnly' => true,
        ],
    ];

    $columns = [
        'title' => $input('title', ''),
        'slug' => [
            'label' => $languagePath . '.slug',
            'config' => [
                'type' => 'slug',
                'generatorOptions' => [
                    'fields' => ['title'],
                    'prefixParentPageSlug' => false,
                    'replacements' => ['/' => '-'],
                ],
                'fallbackCharacter' => '-',
                'eval' => 'uniqueInSite',
                'prependSlash' => false,
            ],
        ],
        'description' => [
            'label' => $languagePath . '.description',
            'config' => [
                'type' => 'text',
                'searchable' => false,
            ],
        ],
        'remote_id' => $input('remote_id'),

        // Written by the import from the node's @type on every run; one bit per facet.
        'facets' => [
            'label' => $languagePath . '.facets',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'check',
                'items' => [
                    ['label' => $languagePath . '.facets.tourist_attraction'],
                    ['label' => $languagePath . '.facets.gastronomy'],
                    ['label' => $languagePath . '.facets.lodging'],
                    ['label' => $languagePath . '.facets.shopping'],
                    ['label' => $languagePath . '.facets.meeting_venue'],
                ],
                'cols' => 'inline',
            ],
        ],

        // Coordinates keep the source's full precision as text.
        'latitude' => $input('latitude'),
        'longitude' => $input('longitude'),
        'elevation' => $input('elevation'),
        'url' => $input('url'),
        'has_map' => $input('has_map'),
        'tour_booking_page' => $input('tour_booking_page'),
        'checkin_time' => $input('checkin_time'),
        'checkout_time' => $input('checkout_time'),
        'third_party_source' => $input('third_party_source'),
        'third_party_id' => $input('third_party_id'),
    ];

    foreach ([
        'smoking_allowed',
        'pets_allowed',
        'is_accessible_for_free',
        'public_access',
        'is_ruin',
        'open_air_museum',
        'bookable',
        'has_drive_through_service',
        'beer_garden',
        'catering',
        'delivery_service',
        'hot_cuisine_throughout',
        'late_kitchen',
        'self_service',
        'take_away',
        'accepts_reservations',
        'charging_in_operation',
    ] as $field) {
        $columns[$field] = $triState($field);
    }

    foreach ([
        'maximum_attendee_capacity',
        'number_of_rooms',
        'single_rooms',
        'double_rooms',
        'twin_rooms',
        'three_bed_rooms',
        'suites',
        'seats_inside',
        'seats_outside',
        'pitches_tents',
        'pitches_motorhomes',
        'pitches_caravans_or_motorhomes',
        'distance_city_center',
        'distance_freeway',
        'distance_ice_station',
        'distance_airport',
        'distance_fair',
        'number_of_charging_points',
    ] as $field) {
        $columns[$field] = $number($field);
    }

    $columns += [
        'charging_rated_power' => [
            'label' => $languagePath . '.charging_rated_power',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'number',
                'format' => 'decimal',
            ],
        ],
        'charging_commissioning_date' => [
            'label' => $languagePath . '.charging_commissioning_date',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'datetime',
                'format' => 'date',
                'dbType' => 'date',
                'nullable' => true,
            ],
        ],

        // Each term carries the property it was delivered under.
        'terms' => [
            'label' => $languagePath . '.terms',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectMultipleSideBySide',
                'foreign_table' => 'tx_thuecat_vocabulary_term',
                'MM' => 'tx_thuecat_place_term_mm',
                'readOnly' => true,
            ],
        ],
        'hosts_events' => [
            'label' => $languagePath . '.hosts_events',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectMultipleSideBySide',
                'foreign_table' => 'tx_events_domain_model_event',
                'MM' => 'tx_thuecat_place_hosts_events_mm',
                'readOnly' => true,
            ],
        ],
        'town' => $relationList('town', 'tx_thuecat_town'),
        'contained_in_organisation' => $relationList('contained_in_organisation', 'tx_thuecat_organisation'),
        'contained_in_place' => $relationList('contained_in_place', 'tx_thuecat_place'),
        'contained_in_trail' => $relationList('contained_in_trail', 'tx_thuecat_trail'),
        'managed_by' => $relationSingle('managed_by', 'tx_thuecat_organisation'),
        'managed_by_place' => $relationSingle('managed_by_place', 'tx_thuecat_place'),
        'operated_by' => $relationList('operated_by', 'tx_thuecat_organisation'),
        'operated_by_place' => $relationList('operated_by_place', 'tx_thuecat_place'),
        'parking_facility_near_by' => $relationList('parking_facility_near_by', 'tx_thuecat_place'),
        'objects_near_by' => $relationList('objects_near_by', 'tx_thuecat_place'),
        'managed_objects' => $relationList('managed_objects', 'tx_thuecat_place'),
        'departments' => $relationList('departments', 'tx_thuecat_place'),
        'geo_touches_trail' => $relationList('geo_touches_trail', 'tx_thuecat_trail'),
        'geo_touches_place' => $relationList('geo_touches_place', 'tx_thuecat_place'),
        'meeting_rooms' => [
            'label' => $languagePath . '.meeting_rooms',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectMultipleSideBySide',
                'foreign_table' => 'tx_thuecat_meeting_room',
                'MM' => 'tx_thuecat_place_meeting_rooms_mm',
                'readOnly' => true,
            ],
        ],
        'main_image' => [
            'label' => $languagePath . '.main_image',
            'config' => [
                'type' => 'file',
                'allowed' => 'common-image-types',
                'maxitems' => 1,
                'behaviour' => [
                    'allowLanguageSynchronization' => true,
                ],
            ],
        ],
        'media_files' => [
            'label' => $languagePath . '.media_files',
            'config' => [
                'type' => 'file',
                'allowed' => 'common-image-types',
                'behaviour' => [
                    'allowLanguageSynchronization' => true,
                ],
            ],
        ],
        'editorial_images' => [
            'label' => $languagePath . '.editorial_images',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'file',
                'allowed' => 'common-image-types',
            ],
        ],

        // The import writes beneath these anchors.
        'categories' => [
            'label' => $languagePath . '.categories',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'category',
                'treeConfig' => [
                    'startingPoints' => '###THUECAT_ANCHOR:tx_thuecat_place:category###',
                ],
            ],
        ],
        'keywords' => [
            'label' => $languagePath . '.keywords',
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'category',
                'treeConfig' => [
                    'startingPoints' => '###THUECAT_ANCHOR:tx_thuecat_place:keywords###',
                ],
            ],
        ],

        'address_inline' => $child('address_inline', 'tx_thuecat_address'),
        'opening_hours_inline' => $child('opening_hours_inline', 'tx_thuecat_opening_hours', [
            'specification_type' => OpeningHourSpecificationEntity::TYPE_REGULAR,
        ]),
        'special_opening_hours_inline' => $child('special_opening_hours_inline', 'tx_thuecat_opening_hours', [
            'specification_type' => OpeningHourSpecificationEntity::TYPE_SPECIAL,
        ]),
        'public_transport_distances_inline' => $child('public_transport_distances_inline', 'tx_thuecat_public_transport_distance'),
        'offers_inline' => $child('offers_inline', 'tx_thuecat_offer'),
        'parking_inline' => $child('parking_inline', 'tx_thuecat_parking'),
        'parking_spaces_inline' => $child('parking_spaces_inline', 'tx_thuecat_parking_space'),
        'accommodation_units_inline' => $child('accommodation_units_inline', 'tx_thuecat_accommodation_unit'),
        'charging_points_inline' => $child('charging_points_inline', 'tx_thuecat_charging_point'),
        'certifications_inline' => $child('certifications_inline', 'tx_thuecat_certification'),
        'additional_descriptions_inline' => $child('additional_descriptions_inline', 'tx_thuecat_additional_description'),
        'facts_inline' => $child('facts_inline', 'tx_thuecat_place_fact'),

        'tstamp' => [
            'label' => $languagePath . '.tstamp',
            'config' => [
                'type' => 'datetime',
                'format' => 'datetime',
                'readOnly' => true,
                'searchable' => false,
            ],
        ],
    ];

    $facetFields = [
        1 => ['is_ruin', 'open_air_museum', 'public_access'],
        2 => [
            'seats_inside',
            'seats_outside',
            'has_drive_through_service',
            'beer_garden',
            'catering',
            'delivery_service',
            'hot_cuisine_throughout',
            'late_kitchen',
            'self_service',
            'take_away',
            'accepts_reservations',
        ],
        4 => [
            'checkin_time',
            'checkout_time',
            'number_of_rooms',
            'single_rooms',
            'double_rooms',
            'twin_rooms',
            'three_bed_rooms',
            'suites',
            'accommodation_units_inline',
        ],
    ];
    foreach ($facetFields as $bit => $fields) {
        foreach ($fields as $field) {
            $columns[$field]['displayCond'] = 'FIELD:facets:BIT:' . $bit;
        }
    }

    // Filled by @type, not by facet: a station always delivers its number of charging points.
    foreach ([
        'charging_in_operation',
        'number_of_charging_points',
        'charging_rated_power',
        'charging_commissioning_date',
        'third_party_source',
        'third_party_id',
        'charging_points_inline',
    ] as $field) {
        $columns[$field]['displayCond'] = 'FIELD:number_of_charging_points:REQ:true';
    }

    foreach (['pitches_tents', 'pitches_motorhomes', 'pitches_caravans_or_motorhomes'] as $field) {
        $columns[$field]['displayCond'] = 'FIELD:' . $field . ':REQ:true';
    }

    $columns['facets']['config']['readOnly'] = true;

    return [
        'ctrl' => [
            'label' => 'title',
            'iconfile' => 'EXT:thuecat/Resources/Public/Icons/' . $tableName . '.svg',
            'sortby' => 'sorting',
            'tstamp' => 'tstamp',
            'crdate' => 'crdate',
            'title' => $languagePath,
            'delete' => 'deleted',
            'languageField' => 'sys_language_uid',
            'transOrigPointerField' => 'l10n_parent',
            'transOrigDiffSourceField' => 'l10n_diffsource',
            'translationSource' => 'l10n_source',
            'enablecolumns' => [
                'disabled' => 'disable',
            ],
        ],
        'palettes' => [
            'language' => ['showitem' => 'sys_language_uid, l10n_parent'],
            'geo' => [
                'label' => $languagePath . '.palette.geo',
                'showitem' => 'latitude, longitude, elevation',
            ],
        ],
        'columns' => $columns,
        'types' => [
            '0' => [
                'showitem' => 'title, slug, facets, description, main_image, media_files, --palette--;;geo, url, has_map,'
                    . ' tour_booking_page, address_inline, opening_hours_inline, special_opening_hours_inline,'
                    . ' public_transport_distances_inline, remote_id, tstamp'
                    . ',--div--;' . $languagePath . '.tab.details'
                    . ', terms, facts_inline, additional_descriptions_inline, certifications_inline,'
                    . ' smoking_allowed, pets_allowed, is_accessible_for_free, public_access, is_ruin, open_air_museum,'
                    . ' bookable, maximum_attendee_capacity, distance_city_center, distance_freeway,'
                    . ' distance_ice_station, distance_airport, distance_fair, offers_inline'
                    . ',--div--;' . $languagePath . '.tab.gastronomy'
                    . ', seats_inside, seats_outside, has_drive_through_service, beer_garden, catering,'
                    . ' delivery_service, hot_cuisine_throughout, late_kitchen, self_service, take_away,'
                    . ' accepts_reservations'
                    . ',--div--;' . $languagePath . '.tab.lodging'
                    . ', checkin_time, checkout_time, number_of_rooms, single_rooms, double_rooms, twin_rooms,'
                    . ' three_bed_rooms, suites, accommodation_units_inline, pitches_tents, pitches_motorhomes,'
                    . ' pitches_caravans_or_motorhomes'
                    . ',--div--;' . $languagePath . '.tab.mobility'
                    . ', parking_inline, parking_spaces_inline, charging_in_operation, number_of_charging_points,'
                    . ' charging_rated_power, charging_commissioning_date, third_party_source, third_party_id,'
                    . ' charging_points_inline'
                    . ',--div--;' . $languagePath . '.tab.relations'
                    . ', town, contained_in_place, contained_in_organisation, contained_in_trail, managed_by,'
                    . ' managed_by_place, operated_by, operated_by_place, managed_objects, departments,'
                    . ' parking_facility_near_by, objects_near_by, geo_touches_trail, geo_touches_place, meeting_rooms'
                    . ',--div--;' . $languagePath . '.tab.events'
                    . ', hosts_events'
                    . ',--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:categories'
                    . ', categories, keywords'
                    . ',--div--;' . $languagePath . '.tab.editorial_additions'
                    . ', editorial_images'
                    . ',--div--;LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.language'
                    . ', --palette--;;language',
            ],
        ],
    ];
})('tx_thuecat_place');
