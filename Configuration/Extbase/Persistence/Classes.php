<?php

declare(strict_types=1);

use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportConfiguration;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportConfigurationUrl;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLog;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\CategoriesFieldMissing;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\CategoryMatched;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\CategoryParentChosen;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\CategoryParentUnpreferred;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\CategoryUnmatched;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\CategoryWithoutHierarchy;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\DataHandlerError;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\EffectiveSettings;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\EventDateSkipped;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\EventPlaceMatch;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\EventWithoutDates;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\FetchingError;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\ItemDropped;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\ItemFailed;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\MappingError;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\RateLimited;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\RecordReclassification;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\ReferenceSkipped;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\ReferenceUnrelatable;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\RemovedUpstream;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\RetriesRecovered;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\RunAborted;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\RunFailed;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\SavingEntity;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\ScheduleDayDropped;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\ScheduleDaySkipped;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\StorageFolderEmpty;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\UnmappedProperty;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\ValueUnmatched;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\VocabularyStale;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\VocabularyUnavailable;
use WerkraumMedia\ThueCat\Domain\Model\Backend\MeetingRoom;
use WerkraumMedia\ThueCat\Domain\Model\Backend\Organisation;
use WerkraumMedia\ThueCat\Domain\Model\Backend\Town;
use WerkraumMedia\ThueCat\Domain\Model\Backend\Trail;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\AccommodationUnit as FrontendAccommodationUnit;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\AdditionalDescription as FrontendAdditionalDescription;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Address as FrontendAddress;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Category as FrontendCategory;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Certification as FrontendCertification;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\ChargingPoint as FrontendChargingPoint;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\MeetingRoom as FrontendMeetingRoom;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Offer as FrontendOffer;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\OpeningHourSpecification;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Organisation as FrontendOrganisation;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Parking as FrontendParking;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\ParkingSpace as FrontendParkingSpace;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Place as FrontendPlace;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\PlaceFact as FrontendPlaceFact;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\PriceSpecification as FrontendPriceSpecification;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\PublicTransportDistance as FrontendPublicTransportDistance;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Town as FrontendTown;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\Trail as FrontendTrail;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\TrailCondition as FrontendTrailCondition;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\TrailLocation as FrontendTrailLocation;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\TrailWayType as FrontendTrailWayType;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\VocabularyTerm as FrontendVocabularyTerm;

return [
    Organisation::class => [
        'tableName' => 'tx_thuecat_organisation',
    ],
    Town::class => [
        'tableName' => 'tx_thuecat_town',
    ],
    MeetingRoom::class => [
        'tableName' => 'tx_thuecat_meeting_room',
    ],
    Trail::class => [
        'tableName' => 'tx_thuecat_trail',
    ],
    ImportConfiguration::class => [
        'tableName' => 'tx_thuecat_import_configuration',
    ],
    ImportConfigurationUrl::class => [
        'tableName' => 'tx_thuecat_import_configuration_url',
    ],
    ImportLog::class => [
        'tableName' => 'tx_thuecat_import_log',
    ],
    ImportLogEntry::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'subclasses' => [
            'savingEntity' => SavingEntity::class,
            'fetchingError' => FetchingError::class,
            'dataHandlerError' => DataHandlerError::class,
            'mappingError' => MappingError::class,
            'categoryMatched' => CategoryMatched::class,
            'categoryUnmatched' => CategoryUnmatched::class,
            'referenceSkipped' => ReferenceSkipped::class,
            'referenceUnrelatable' => ReferenceUnrelatable::class,
            'scheduleDaySkipped' => ScheduleDaySkipped::class,
            'scheduleDayDropped' => ScheduleDayDropped::class,
            'eventWithoutDates' => EventWithoutDates::class,
            'eventDateSkipped' => EventDateSkipped::class,
            'storageFolderEmpty' => StorageFolderEmpty::class,
            'rateLimited' => RateLimited::class,
            'runAborted' => RunAborted::class,
            'runFailed' => RunFailed::class,
            'itemFailed' => ItemFailed::class,
            'itemDropped' => ItemDropped::class,
            'removedUpstream' => RemovedUpstream::class,
            'retriesRecovered' => RetriesRecovered::class,
            'effectiveSettings' => EffectiveSettings::class,
            'categoryParentChosen' => CategoryParentChosen::class,
            'categoryParentUnpreferred' => CategoryParentUnpreferred::class,
            'categoryWithoutHierarchy' => CategoryWithoutHierarchy::class,
            'vocabularyStale' => VocabularyStale::class,
            'vocabularyUnavailable' => VocabularyUnavailable::class,
            'categoriesFieldMissing' => CategoriesFieldMissing::class,
            'eventPlaceMatch' => EventPlaceMatch::class,
            'recordReclassification' => RecordReclassification::class,
            'valueUnmatched' => ValueUnmatched::class,
            'unmappedProperty' => UnmappedProperty::class,
        ],
    ],
    SavingEntity::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'savingEntity',
    ],
    FetchingError::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'fetchingError',
    ],
    DataHandlerError::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'dataHandlerError',
    ],
    MappingError::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'mappingError',
    ],
    CategoryMatched::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'categoryMatched',
    ],
    EffectiveSettings::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'effectiveSettings',
    ],
    CategoryUnmatched::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'categoryUnmatched',
    ],
    ReferenceSkipped::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'referenceSkipped',
    ],
    ReferenceUnrelatable::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'referenceUnrelatable',
    ],
    ScheduleDaySkipped::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'scheduleDaySkipped',
    ],
    EventWithoutDates::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'eventWithoutDates',
    ],
    RunAborted::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'runAborted',
    ],
    RunFailed::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'runFailed',
    ],
    RetriesRecovered::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'retriesRecovered',
    ],
    ScheduleDayDropped::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'scheduleDayDropped',
    ],
    EventDateSkipped::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'eventDateSkipped',
    ],
    StorageFolderEmpty::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'storageFolderEmpty',
    ],
    RateLimited::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'rateLimited',
    ],
    ItemFailed::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'itemFailed',
    ],
    ItemDropped::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'itemDropped',
    ],
    RemovedUpstream::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'removedUpstream',
    ],
    CategoryParentChosen::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'categoryParentChosen',
    ],
    CategoryParentUnpreferred::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'categoryParentUnpreferred',
    ],
    CategoryWithoutHierarchy::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'categoryWithoutHierarchy',
    ],
    VocabularyStale::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'vocabularyStale',
    ],
    VocabularyUnavailable::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'vocabularyUnavailable',
    ],
    CategoriesFieldMissing::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'categoriesFieldMissing',
    ],
    EventPlaceMatch::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'eventPlaceMatch',
    ],
    RecordReclassification::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'recordReclassification',
    ],
    ValueUnmatched::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'valueUnmatched',
    ],
    UnmappedProperty::class => [
        'tableName' => 'tx_thuecat_import_log_entry',
        'recordType' => 'unmappedProperty',
    ],

    FrontendMeetingRoom::class => [
        'tableName' => 'tx_thuecat_meeting_room',
    ],
    FrontendTown::class => [
        'tableName' => 'tx_thuecat_town',
    ],
    FrontendOrganisation::class => [
        'tableName' => 'tx_thuecat_organisation',
    ],
    FrontendPlace::class => [
        'tableName' => 'tx_thuecat_place',
        'properties' => [
            // The property is plural (a place can be in several towns) while
            // the column keeps its historic singular name.
            'towns' => [
                'fieldName' => 'town',
            ],
        ],
    ],
    FrontendVocabularyTerm::class => [
        'tableName' => 'tx_thuecat_vocabulary_term',
    ],
    FrontendPublicTransportDistance::class => [
        'tableName' => 'tx_thuecat_public_transport_distance',
    ],
    FrontendOffer::class => [
        'tableName' => 'tx_thuecat_offer',
    ],
    FrontendPriceSpecification::class => [
        'tableName' => 'tx_thuecat_price_specification',
    ],
    FrontendParking::class => [
        'tableName' => 'tx_thuecat_parking',
    ],
    FrontendParkingSpace::class => [
        'tableName' => 'tx_thuecat_parking_space',
    ],
    FrontendAccommodationUnit::class => [
        'tableName' => 'tx_thuecat_accommodation_unit',
    ],
    FrontendChargingPoint::class => [
        'tableName' => 'tx_thuecat_charging_point',
    ],
    FrontendCertification::class => [
        'tableName' => 'tx_thuecat_certification',
    ],
    FrontendAdditionalDescription::class => [
        'tableName' => 'tx_thuecat_additional_description',
    ],
    FrontendPlaceFact::class => [
        'tableName' => 'tx_thuecat_place_fact',
    ],
    FrontendTrail::class => [
        'tableName' => 'tx_thuecat_trail',
    ],
    FrontendTrailWayType::class => [
        'tableName' => 'tx_thuecat_trail_way_type',
    ],
    FrontendTrailCondition::class => [
        'tableName' => 'tx_thuecat_trail_condition',
    ],
    FrontendTrailLocation::class => [
        'tableName' => 'tx_thuecat_trail_location',
    ],
    OpeningHourSpecification::class => [
        'tableName' => 'tx_thuecat_opening_hours',
    ],
    FrontendAddress::class => [
        'tableName' => 'tx_thuecat_address',
    ],
    FrontendCategory::class => [
        'tableName' => 'sys_category',
    ],
];
