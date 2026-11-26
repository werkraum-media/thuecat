<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS extension "thuecat".
 *
 * Copyright (C) werkraum-media <https://werkraum-media.de/>
 *
 * This program is free software; you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by the Free
 * Software Foundation; either version 2 of the License, or (at your option)
 * any later version.
 *
 * For the full license text, see the LICENSE file distributed with this
 * extension.
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace WerkraumMedia\ThueCat\Import;

use Doctrine\DBAL\ArrayParameterType;
use Exception;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\TableColumnType;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Core\Utility\StringUtility;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLogEntry\EventPlaceMatch;
use WerkraumMedia\ThueCat\Import\Importer\FetchData;
use WerkraumMedia\ThueCat\Import\Importer\FetchData\ResourceNotFoundException;
use WerkraumMedia\ThueCat\Import\Parser\DataHandlerPayload;
use WerkraumMedia\ThueCat\Import\Parser\Entity\AbstractEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\AccommodationUnitEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\AdditionalDescriptionEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\AddressEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\CertificationEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\ChargingPointEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Events\EventEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Events\LocationEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Events\OrganizerEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Events\Support\StaleDateReaper;
use WerkraumMedia\ThueCat\Import\Parser\Entity\KeywordTermEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\MeetingRoomEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\MeetingVenueEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\ParkingEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\ParkingFacilityEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\ParkingSpaceEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PlaceEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PlaceFactEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PlaceOfferEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PriceSpecificationEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PublicTransportDistanceEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\CurieExpander;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\LocalisedValueReader;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\MediaFieldMap;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\VocabularyLabelResolver;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TrailConditionEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TrailLocationEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TrailWayTypeEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TransientEntity\AccessibilitySpecificationEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TransientEntity\MediaEntity;
use WerkraumMedia\ThueCat\Import\Parser\Parser;
use WerkraumMedia\ThueCat\Import\Repositories\SysCategoryRepository;
use WerkraumMedia\ThueCat\Import\Settings\AnchorKind;
use WerkraumMedia\ThueCat\Import\Settings\AnchorPair;
use WerkraumMedia\ThueCat\Import\Settings\CategoryAnchorResolver;
use WerkraumMedia\ThueCat\Import\SysCategory\ChainBuilder;
use WerkraumMedia\ThueCat\Import\SysCategory\ParentStrategies;
use WerkraumMedia\ThueCat\Import\SysCategory\SysCategoryAnchor;
use WerkraumMedia\ThueCat\Import\SysCategory\SysCategoryProvisioner;
use WerkraumMedia\ThueCat\Import\SysCategory\SysCategoryProvisioningState;
use WerkraumMedia\ThueCat\Import\SysCategory\SysCategoryTerm;
use WerkraumMedia\ThueCat\Import\SysCategory\TitleResolver;
use WerkraumMedia\ThueCat\Import\Vocabulary\VocabularyIndex;
use WerkraumMedia\ThueCat\Import\Vocabulary\VocabularyProvider;
use WerkraumMedia\ThueCat\Import\Watchdog\MessageBudgetExhaustedException;

#[Autoconfigure(public: true)]
class Resolver
{
    /** Destination relation column for keyword categories. */
    protected const KEYWORD_FIELD = 'keywords';

    /** Marks a sys_category identifier as this run's keyword tree. */
    protected const KEYWORD_IDENTIFIER_PREFIX = 'keyword:';

    /** Marks a sys_category identifier as this run's `@type` tree. */
    protected const TYPE_IDENTIFIER_PREFIX = 'type:';

    protected const TERM_TABLE = 'tx_thuecat_vocabulary_term';

    /** Relation column vocabulary terms occupy on their owner's table, unless a term names its own. */
    protected const TERM_FIELD = 'terms';

    /**
     * Transient bucket → [target table → relation field on the owning row].
     *
     * Every target table gets its own field, because Extbase resolves a
     * relation through one concrete class. Most buckets name exactly one
     * table; containedInPlace names several, since upstream puts whatever
     * contains a record behind that one property.
     *
     * The field is chosen by the table the referenced record ACTUALLY imported
     * into. A reference whose table has no entry for its bucket is reported
     * unrelatable rather than silently dropped, so this map doubles as the
     * allowlist — adding a target table means adding it here AND adding its
     * field to the TCA of every owner table.
     *
     * Order matters: the pre-fetch lookup probes a bucket's tables in
     * sequence and takes the first hit, and the first entry is the default
     * used while a reference's table is still unknown. Commonest kind first.
     */
    public const BUCKET_MAP = [
        'managedBy' => [
            'tx_thuecat_organisation' => 'managed_by',
        ],
        'containedInPlace' => [
            'tx_thuecat_town' => 'town',
            'tx_thuecat_organisation' => 'contained_in_organisation',
            'tx_thuecat_tourist_attraction' => 'contained_in_attraction',
            'tx_thuecat_tourist_information' => 'contained_in_tourist_information',
            'tx_thuecat_parking_facility' => 'contained_in_parking_facility',
            'tx_thuecat_trail' => 'contained_in_trail',
            'tx_thuecat_place' => 'contained_in_place',
        ],
        'parkingFacilityNearBy' => [
            'tx_thuecat_parking_facility' => 'parking_facility_near_by',
        ],
        'operatedBy' => [
            'tx_thuecat_organisation' => 'operated_by',
        ],
        'geoTouches' => [
            'tx_thuecat_trail' => 'geo_touches_trail',
        ],
        'managedObjects' => [
            'tx_thuecat_tourist_attraction' => 'managed_objects',
        ],
        MeetingVenueEntity::ROOMS_BUCKET => [
            MeetingRoomEntity::TABLE => 'meeting_rooms',
        ],
        MeetingRoomEntity::ROOMS_BUCKET => [
            MeetingRoomEntity::TABLE => 'contained_rooms',
        ],
        // Date → Event back-reference: child Date rows manufactured by
        // EventEntity stage the parent's remote_id under this bucket; the
        // Resolver dereferences it to the parent uid (which is in the same
        // payload) and writes the `event` FK on each Date row.
        'event' => [
            'tx_events_domain_model_event' => 'event',
        ],
    ];

    /**
     * Inline IRRE children that the parent entity manufactures locally (the
     * child row and its parent are in the same payload — no fetch). Unlike the
     * generic BUCKET_MAP (which writes an FK onto the owner row), inline IRRE
     * needs the PARENT to list the child in an inline field; DataHandler then
     * fills the child's parentid + parenttable. The parent's remote_id is the
     * prefix of the child's own remote_id, split on `separator`. `fieldByValue`
     * picks the inline field from a column on the child row (e.g. opening hours
     * route regular vs special to different fields); `field` names one target
     * field unconditionally, for children that have only one. Keyed by child
     * table.
     */
    protected const INLINE_CHILD_PARENTS = [
        'tx_thuecat_opening_hours' => [
            'separator' => '::oh::',
            'column' => 'specification_type',
            'fieldByValue' => [
                'regular' => 'opening_hours_inline',
                'special' => 'special_opening_hours_inline',
            ],
        ],
        'tx_thuecat_address' => [
            'separator' => AddressEntity::SEPARATOR,
            'field' => 'address_inline',
        ],
        PlaceFactEntity::TABLE => [
            'separator' => PlaceFactEntity::SEPARATOR,
            'field' => 'facts_inline',
        ],
        PublicTransportDistanceEntity::TABLE => [
            'separator' => PublicTransportDistanceEntity::SEPARATOR,
            'field' => 'public_transport_distances_inline',
        ],
        PlaceOfferEntity::TABLE => [
            'separator' => PlaceOfferEntity::SEPARATOR,
            'field' => 'offers_inline',
        ],
        PriceSpecificationEntity::TABLE => [
            'separator' => PriceSpecificationEntity::SEPARATOR,
            'field' => 'price_specifications_inline',
        ],
        ParkingEntity::TABLE => [
            'separator' => ParkingEntity::SEPARATOR,
            'field' => 'parking_inline',
        ],
        ParkingSpaceEntity::TABLE => [
            'separator' => ParkingSpaceEntity::SEPARATOR,
            'field' => 'parking_spaces_inline',
        ],
        AccommodationUnitEntity::TABLE => [
            'separator' => AccommodationUnitEntity::SEPARATOR,
            'field' => 'accommodation_units_inline',
        ],
        ChargingPointEntity::TABLE => [
            'separator' => ChargingPointEntity::SEPARATOR,
            'field' => 'charging_points_inline',
        ],
        CertificationEntity::TABLE => [
            'separator' => CertificationEntity::SEPARATOR,
            'field' => 'certifications_inline',
        ],
        AdditionalDescriptionEntity::TABLE => [
            'separator' => AdditionalDescriptionEntity::SEPARATOR,
            'field' => 'additional_descriptions_inline',
        ],
        'tx_thuecat_parking_facility' => [
            'separator' => ParkingFacilityEntity::INLINE_SEPARATOR,
            'field' => 'parking_facilities_inline',
        ],
        'tx_thuecat_trail_way_type' => [
            'separator' => TrailWayTypeEntity::SEPARATOR,
            'field' => 'way_types',
        ],
        'tx_thuecat_trail_condition' => [
            'separator' => TrailConditionEntity::SEPARATOR,
            'field' => 'conditions',
        ],
        'tx_thuecat_trail_location' => [
            'separator' => TrailLocationEntity::SEPARATOR,
            'column' => 'location_type',
            'fieldByValue' => [
                TrailLocationEntity::TYPE_START => 'start_location',
                TrailLocationEntity::TYPE_END => 'end_location',
            ],
        ],
    ];

    /**
     * Tables whose standalone rows carry the origin of the import that first wrote them. A row stored inline under a
     * parent (see INLINE_CHILD_PARENTS) belongs to that parent and carries none. Organizers and locations are the
     * events extension's copies of an organisation or place: they carry an origin, but are no record table of their own.
     */
    protected const ORIGIN_TABLES = [
        ...RecordTables::STANDALONE,
        OrganizerEntity::TABLE,
        LocationEntity::TABLE,
    ];

    /**
     * Buckets naming any contained place, of which only meeting rooms are related. The reference carries no type,
     * so other places are discarded after the fetch, unreported: they relate from their own containedInPlace.
     */
    protected const ROOM_BUCKETS = [
        MeetingVenueEntity::ROOMS_BUCKET,
        MeetingRoomEntity::ROOMS_BUCKET,
    ];

    /**
     * Buckets whose targets no record kind imports, so the owner stores their names, one per line and language.
     */
    protected const NAMED_REFERENCE_FIELDS = [
        'touristType' => 'tourist_types',
        'whoWasHere' => 'who_was_here',
        'architect' => 'architects',
    ];

    /** Address columns whose value may arrive as a CURIE instead of a literal. */
    protected const ADDRESS_VOCABULARY_FIELDS = ['country', 'region'];

    /**
     * Tables whose rows are identified by a column other than `remote_id`.
     */
    protected const IDENTITY_COLUMN = [
        LocationEntity::TABLE => 'global_id',
    ];

    protected const PARENT_RELATION_FIELD = [
        LocationEntity::TABLE => [
            'tx_events_domain_model_event' => 'location',
        ],
        OrganizerEntity::TABLE => [
            'tx_events_domain_model_event' => 'organizer',
        ],
    ];

    protected const IDENTITY_REQUIRED_TABLES = [
        OrganizerEntity::TABLE,
    ];

    public function __construct(
        protected readonly ConnectionPool $connectionPool,
        protected readonly FetchData $fetchData,
        protected readonly Parser $parser,
        protected readonly TcaSchemaFactory $tcaSchemaFactory,
        protected readonly MediaFileDownloader $mediaFileDownloader,
        protected readonly SysCategoryRepository $sysCategoryRepository,
        protected readonly ImportLogger $importLogger,
        protected readonly StaleDateReaper $staleDateReaper,
        protected readonly MediaFieldMap $mediaFieldMap,
        protected readonly FetchFailureVerdict $fetchFailureVerdict,
        protected readonly SysCategoryProvisioner $sysCategoryProvisioner,
        protected readonly ChainBuilder $chainBuilder,
        protected readonly TitleResolver $titleResolver,
        protected readonly ParentStrategies $parentStrategies,
        protected readonly VocabularyProvider $vocabularyProvider,
        protected readonly EventPlaceMatcher $eventPlaceMatcher,
        protected readonly CategoryAnchorResolver $anchorResolver,
    ) {
    }

    /**
     * Rewrites the payload so each row's outer key becomes either
     * the existing DB uid (as string) or a StringUtility::getUniqueId('NEW')
     * placeholder, injects `pid`, and drains the transient buckets — either
     * against the DB or, for unknown remote_ids, by fetching the resource
     * from ThueCat and merging the parsed rows back into the payload.
     */
    public function resolve(DataHandlerPayload $payload, ResolverContext $context): DataHandlerPayload
    {
        $this->rekeyRowsAndInjectPid($payload, $context, 0);
        // Before the translations are drained into rows and removed.
        $this->resolveAddressVocabularyValues($payload, $context);
        $this->drainTransients($payload, $context, $context->remoteIdToKey);
        $this->relateTerms($payload, $context);
        $this->drainTranslationsUsing($payload, $context, $context->termKeyByIdentity);
        $this->wireCategories($payload, $context);
        $this->drainTranslationsUsing($payload, $context, $context->categoryKeyByRemoteId);
        $this->collectPlaceMatches($payload, $context);
        $this->amendMatchReports($payload, $context);
        $this->preserveEditorRelations($payload, $this->categoryFieldsWritten($payload));
        $this->drainTranslationsAgainstExistingRows($payload, $context);
        $this->staleDateReaper->reap($payload);

        return $payload;
    }

    /**
     * Runs after the root is resolved: a keyword staged by one owner must not
     * be reaped by another. Parents are created before their children so the
     * tree exists top-down.
     */
    public function flushCollectedKeywords(DataHandlerPayload $payload, ResolverContext $context): void
    {
        if ($context->collectedKeywords === []) {
            return;
        }

        $sitePageIds = $context->sitePageIds;

        // Ancestors first: a term collected before its set would otherwise be
        // created while the set has no key yet and silently hang off the anchor.
        $byRemoteId = [];
        foreach ($context->collectedKeywords as $keyword) {
            $byRemoteId[$keyword->remoteId] = $keyword;
        }

        foreach ($context->collectedKeywords as $keyword) {
            $anchor = $this->keywordAnchor($context, $keyword->ownerTable);
            if (!$anchor->isConfigured()) {
                continue;
            }

            $this->createKeywordAncestors($payload, $context, $sitePageIds, $keyword, $byRemoteId, [], $anchor);
        }

        foreach ($context->collectedKeywords as $keyword) {
            // Ancestors are created above; relating them too would make every
            // record look like it carries each group above its keywords.
            if (!$keyword->isCited) {
                continue;
            }

            $ownerKey = $context->remoteIdToKey[$keyword->ownerKey] ?? $keyword->ownerKey;
            if (!$this->tableHasField($keyword->ownerTable, $keyword->targetField)) {
                $context->categoriesFieldMissing[$keyword->ownerTable . '.' . $keyword->targetField] = true;
                continue;
            }

            $anchor = $this->keywordAnchor($context, $keyword->ownerTable);
            if (!$anchor->isConfigured()) {
                continue;
            }

            $categoryKey = $this->keywordCategoryKey($payload, $context, $sitePageIds, $keyword, $anchor);
            $payload->setRelationField(
                $keyword->ownerTable,
                $ownerKey,
                $keyword->targetField,
                $categoryKey
            );
        }

        $keywordFields = [];
        foreach ($context->collectedKeywords as $keyword) {
            $keywordFields[$keyword->targetField] = true;
        }

        $this->preserveEditorRelations($payload, array_keys($keywordFields));

        $this->preserveKeywordsBehindFailures($payload, $context);
        // Keywords are staged after the last root, so their translations miss
        // the per-root drain entirely.
        $this->drainTranslationsUsing($payload, $context, $context->keywordKeyByRemoteId);
    }

    /**
     * Category relation fields this payload writes into. Taken from the staged
     * categories rather than a constant: the destination column comes from the
     * mapper's kind() and differs per record kind.
     *
     * @return list<string>
     */
    protected function categoryFieldsWritten(DataHandlerPayload $payload): array
    {
        $fields = [];
        foreach ($payload->getCategories() as $categoriesByOwner) {
            foreach ($categoriesByOwner as $categories) {
                foreach ($categories as $category) {
                    $fields[$category['field']] = true;
                }
            }
        }

        return array_keys($fields);
    }

    /**
     * Resolve each referenced place against the stored records of this site.
     * The relation itself is written by the matcher's flush, once the persist
     * loop has turned the events' NEW keys into uids.
     */
    protected function collectPlaceMatches(DataHandlerPayload $payload, ResolverContext $context): void
    {
        foreach ($payload->getPlaceReferences() as $rowsByRemoteId) {
            foreach ($rowsByRemoteId as $eventRemoteId => $references) {
                foreach ($references as $field => $reference) {
                    $claim = $eventRemoteId . '|' . $field;
                    if (isset($context->claimedPlaceMatch[$claim])) {
                        continue;
                    }

                    $context->claimedPlaceMatch[$claim] = true;

                    $place = $this->matchPlaceReference(
                        $eventRemoteId,
                        $field,
                        $reference,
                        $context
                    );

                    if ($place === null) {
                        continue;
                    }

                    $context->collectedPlaceMatches[] = new CollectedPlaceMatch(
                        $eventRemoteId,
                        $place['table'],
                        $place['uid'],
                        $field
                    );
                }
            }
        }
    }

    /**
     * The place one reference names, recording the attempt with its outcome so
     * an editor can see what was related and what was not.
     *
     * @param array<string, string> $reference
     *
     * @return array{table: string, uid: int}|null
     */
    protected function matchPlaceReference(
        string $eventRemoteId,
        string $field,
        array $reference,
        ResolverContext $context
    ): ?array {
        $remoteId = $reference['remoteId'] ?? '';

        if ($remoteId !== '') {
            $place = $this->eventPlaceMatcher->findPlaceByRemoteId(
                $remoteId,
                $context->sitePageIds,
                $field
            );

            $this->importLogger->recordEventPlaceMatch(
                $eventRemoteId,
                $field,
                $place === null
                    ? EventPlaceMatch::OUTCOME_UNRESOLVED_REFERENCE
                    : EventPlaceMatch::OUTCOME_BY_REFERENCE,
                $place['table'] ?? '',
                $place['uid'] ?? 0,
                ['remoteId' => $remoteId]
            );

            return $place;
        }

        $name = $reference['name'] ?? '';
        $postalCode = $reference['postalCode'] ?? '';
        $candidates = $this->eventPlaceMatcher->findCandidatesByNameAndPostalCode(
            $name,
            $postalCode,
            $context->sitePageIds,
            $field
        );

        $attempt = ['name' => $name, 'postalCode' => $postalCode];

        if (count($candidates) === 1) {
            $this->importLogger->recordEventPlaceMatch(
                $eventRemoteId,
                $field,
                EventPlaceMatch::OUTCOME_BY_NAME_AND_POSTAL_CODE,
                $candidates[0]['table'],
                $candidates[0]['uid'],
                $attempt
            );

            return $candidates[0];
        }

        if ($candidates === []) {
            $this->importLogger->recordEventPlaceMatch(
                $eventRemoteId,
                $field,
                EventPlaceMatch::OUTCOME_UNMATCHED,
                '',
                0,
                $attempt
            );

            return null;
        }

        // Every candidate is named: which ones collided is the thing to fix.
        $this->importLogger->recordEventPlaceMatch(
            $eventRemoteId,
            $field,
            EventPlaceMatch::OUTCOME_AMBIGUOUS,
            '',
            0,
            $attempt + ['candidates' => array_map(
                static fn (array $candidate): string => $candidate['table'] . ':' . $candidate['uid'],
                $candidates
            )]
        );

        return null;
    }

    /**
     * Runs once the owners have keys. A term is shared by every owner delivering the same value under the same
     * property, so it is looked up before it is created.
     */
    protected function relateTerms(DataHandlerPayload $payload, ResolverContext $context): void
    {
        $termsByTable = $payload->getTerms();
        if ($termsByTable === []) {
            return;
        }

        $labels = new VocabularyLabelResolver($this->vocabularyProvider);
        foreach ($termsByTable as $table => $termsByOwner) {
            foreach ($termsByOwner as $ownerRemoteId => $terms) {
                $ownerKey = $context->remoteIdToKey[$ownerRemoteId] ?? $ownerRemoteId;
                foreach ($terms as $term) {
                    $titles = $term['reference']
                        ? $this->referencedTermTitles($context, $table, $ownerRemoteId, $term['property'], $term['value'])
                        : $this->vocabularyTermTitles($context, $labels, $term['value']);
                    if ($titles === null) {
                        continue;
                    }

                    $payload->setRelationField(
                        $table,
                        $ownerKey,
                        $term['field'] ?? self::TERM_FIELD,
                        $this->termKey($payload, $context, $term['property'], $term['value'], $titles)
                    );
                }

                $payload->clearTerms($table, $ownerRemoteId);
            }
        }
    }

    /**
     * One term per property, value and storage folder. Its translations are staged under the identity rather than a
     * key, as the drain resolves them through the term key map once the row has a uid.
     *
     * @param array<string, string> $titles language code => title, one per site language
     */
    protected function termKey(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $property,
        string $value,
        array $titles
    ): string {
        $identity = $property . ' ' . $value;
        $known = $context->termKeyByIdentity[$identity] ?? null;
        if ($known !== null) {
            return $known;
        }

        $uid = $this->findUidByColumn(self::TERM_TABLE, 'remote_id', $value, [$context->storagePid], ['property' => $property]);
        $key = $uid > 0 ? (string)$uid : StringUtility::getUniqueId('NEW');
        if ($uid === 0) {
            $payload->addRow(self::TERM_TABLE, $key, [
                'pid' => $context->storagePid,
                'property' => $property,
                'remote_id' => $value,
                'title' => $titles[$context->language],
            ]);
        }

        foreach ($context->translationLanguages as $language => $sysLanguageUid) {
            $payload->addTranslationField(self::TERM_TABLE, $identity, $sysLanguageUid, 'title', $titles[$language]);
        }

        $context->termKeyByIdentity[$identity] = $key;

        return $key;
    }

    /**
     * Every site language gets a title: a strict language shows no term it has no row for. The label resolver hands
     * back a CURIE it cannot expand unchanged; a term reads with its local name instead.
     *
     * @return array<string, string>
     */
    protected function vocabularyTermTitles(ResolverContext $context, VocabularyLabelResolver $labels, string $value): array
    {
        $titles = [];
        foreach ([$context->language, ...array_keys($context->translationLanguages)] as $language) {
            $title = $labels->resolve($value, $language, $context->apiKey);
            $titles[$language] = $title === $value ? substr($value, (int)strpos($value, ':') + 1) : $title;
        }

        return $titles;
    }

    /**
     * The referenced resource's name per site language, the default language's where it has none. Fetched once per
     * root; null when it cannot be fetched, which is reported per owner.
     *
     * @return array<string, string>|null
     */
    protected function referencedTermTitles(
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        string $property,
        string $reference
    ): ?array {
        $node = $this->fetchNamedReference($context, $ownerTable, $ownerRemoteId, $property, $reference);
        if ($node === null) {
            return null;
        }

        $reader = new LocalisedValueReader();
        $default = $reader->read($node['schema:name'] ?? null, $context->language);
        $titles = [$context->language => $default];
        foreach (array_keys($context->translationLanguages) as $language) {
            $title = $reader->read($node['schema:name'] ?? null, $language);
            $titles[$language] = $title !== '' ? $title : $default;
        }

        return $titles;
    }

    /**
     * Country and region arrive either as a literal or as a CURIE naming an
     * ontology class.
     *
     * The index is read once per run.
     */
    protected function resolveAddressVocabularyValues(
        DataHandlerPayload $payload,
        ResolverContext $context
    ): void {
        $rows = $payload->getDataMap()[AddressEntity::TABLE] ?? [];
        $translations = $payload->getTranslations()[AddressEntity::TABLE] ?? [];
        if ($rows === [] && $translations === []) {
            return;
        }

        $labels = new VocabularyLabelResolver($this->vocabularyProvider);

        foreach ($rows as $key => $row) {
            foreach (self::ADDRESS_VOCABULARY_FIELDS as $field) {
                $value = (string)($row[$field] ?? '');
                if ($value === '') {
                    continue;
                }

                $payload->setField(
                    AddressEntity::TABLE,
                    (string)$key,
                    $field,
                    $labels->resolve($value, $context->language, $context->apiKey)
                );
            }
        }

        $languageByUid = array_flip($context->translationLanguages);
        foreach ($translations as $remoteId => $perLanguage) {
            foreach ($perLanguage as $sysLanguageUid => $fields) {
                $language = $languageByUid[$sysLanguageUid] ?? null;
                if ($language === null) {
                    continue;
                }

                foreach (self::ADDRESS_VOCABULARY_FIELDS as $field) {
                    $value = (string)($fields[$field] ?? '');
                    if ($value === '') {
                        continue;
                    }

                    $payload->addTranslationField(
                        AddressEntity::TABLE,
                        (string)$remoteId,
                        $sysLanguageUid,
                        $field,
                        $labels->resolve($value, $language, $context->apiKey)
                    );
                }
            }
        }
    }

    /**
     * Carry an owner's editor-added categories into every relation list this
     * run submits. Submitting a list replaces the stored one, so a category the
     * import never created is removed unless it is put back — silently, since
     * nothing distinguishes it at the point of writing.
     *
     * Runs over the datamap rather than a register of writes: the fields worth
     * examining are exactly the ones a value was written into.
     *
     * @param list<string> $fields
     */
    protected function preserveEditorRelations(DataHandlerPayload $payload, array $fields): void
    {
        foreach ($payload->getDataMap() as $table => $rows) {
            foreach ($rows as $key => $row) {
                $key = (string)$key;
                // A NEW… owner has no stored relations to lose.
                if (!MathUtility::canBeInterpretedAsInteger($key)) {
                    continue;
                }

                foreach ($fields as $field) {
                    if (!isset($row[$field]) || !$this->tableHasField($table, $field)) {
                        continue;
                    }

                    foreach ($this->sysCategoryRepository->findRelatedUidsWithoutRemoteId(
                        $table,
                        (int)$key,
                        $field
                    ) as $uid) {
                        $payload->setRelationField($table, $key, $field, (string)$uid);
                    }
                }
            }
        }
    }

    /**
     * Carry an owner's stored keyword uids into the submitted list where its
     * resolution failed technically. Submitting the list is what removes, so a
     * keyword left out by an outage would be dropped and restored on the next
     * healthy run.
     */
    protected function preserveKeywordsBehindFailures(
        DataHandlerPayload $payload,
        ResolverContext $context
    ): void {
        foreach (array_keys($context->keywordFailureByField) as $failedField) {
            [$ownerTable, $ownerKey, $targetField] = explode('|', (string)$failedField, 3);

            $resolvedOwnerKey = $context->remoteIdToKey[$ownerKey] ?? $ownerKey;
            if (!MathUtility::canBeInterpretedAsInteger($resolvedOwnerKey)) {
                // Never stored, so nothing can be lost.
                continue;
            }

            foreach ($this->sysCategoryRepository->findRelatedUids(
                $ownerTable,
                (int)$resolvedOwnerKey,
                $targetField
            ) as $uid) {
                $payload->setRelationField($ownerTable, $resolvedOwnerKey, $targetField, (string)$uid);
            }
        }
    }

    /**
     * @param list<int> $sitePageIds
     * @param array<string, CollectedKeyword> $byRemoteId
     * @param list<string> $visited
     */
    protected function createKeywordAncestors(
        DataHandlerPayload $payload,
        ResolverContext $context,
        array $sitePageIds,
        CollectedKeyword $keyword,
        array $byRemoteId,
        array $visited,
        SysCategoryAnchor $anchor
    ): void {
        if (in_array($keyword->remoteId, $visited, true)) {
            return;
        }

        $visited[] = $keyword->remoteId;

        $parent = $keyword->parentRemoteId === null ? null : ($byRemoteId[$keyword->parentRemoteId] ?? null);
        if ($parent !== null) {
            $this->createKeywordAncestors($payload, $context, $sitePageIds, $parent, $byRemoteId, $visited, $anchor);
        }

        $this->keywordCategoryKey($payload, $context, $sitePageIds, $keyword, $anchor);
    }

    /**
     * A term's titles keyed by language code. The entity records translations
     * against sys_language_uid, which the run's language map inverts back to
     * the codes a keyword is carried by.
     *
     * @return array<string, string>
     */
    protected function keywordTitles(ResolverContext $context, KeywordTermEntity $term): array
    {
        $titles = [$context->language => $term->getTitle()];

        $translations = $term->getTranslations();
        foreach ($context->translationLanguages as $language => $sysLanguageUid) {
            $title = $translations[$sysLanguageUid]['title'] ?? null;
            if (is_string($title) && $title !== '') {
                $titles[$language] = $title;
            }
        }

        return $titles;
    }

    /**
     * Find-or-create the category for one keyword; assumes its parent exists.
     *
     * @param list<int> $sitePageIds
     */
    protected function keywordCategoryKey(
        DataHandlerPayload $payload,
        ResolverContext $context,
        array $sitePageIds,
        CollectedKeyword $keyword,
        SysCategoryAnchor $anchor
    ): string {
        // The state binds to the context's own map, so keys stay where
        // promoteNewKeys() expects to find them between rounds.
        $state = new SysCategoryProvisioningState($context->keywordKeyByRemoteId);

        $key = $this->sysCategoryProvisioner->provision(
            $payload,
            $state,
            $anchor,
            new SysCategoryTerm(
                self::keywordSourceValue($keyword->remoteId),
                $keyword->titles,
                $keyword->parentRemoteId === null
                    ? null
                    : self::keywordSourceValue($keyword->parentRemoteId)
            ),
            $sitePageIds,
            $context->language,
            $context->translationLanguages
        );

        // A keyword without a usable title never reaches here: the collector
        // skips a husk before it is collected at all.
        return (string)$key;
    }

    /**
     * Resolve keyword URIs to terms and collect them; nothing is staged here.
     * Staging happens once at flush, which is the only point holding an owner's
     * complete set — the precondition for deciding what to reap.
     *
     * @param list<string>|list<array{id: string, title?: string, usageType: string|null, field: string}> $references
     */
    protected function resolveKeywords(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        string $ownerKey,
        array $references
    ): void {
        foreach ($references as $reference) {
            if (!is_array($reference)) {
                continue;
            }

            $uri = $reference['id'];
            $usageType = $reference['usageType'] ?? null;
            $title = $reference['title'] ?? null;
            // The owning entity names its own relation column.
            $targetField = $reference['field'];

            if (is_string($title)) {
                // Free text arrives resolved; there is nothing to fetch, and
                // nothing upstream to translate it with.
                $context->collectKeyword(new CollectedKeyword(
                    $ownerTable,
                    $ownerKey,
                    $targetField,
                    $uri,
                    [$context->language => $title]
                ));
            } else {
                $this->collectKeywordChain(
                    $context,
                    $ownerTable,
                    $ownerKey,
                    $uri,
                    is_string($usageType) ? $usageType : null,
                    [],
                    true,
                    $targetField
                );
            }

            $payload->removeTransient(
                $ownerTable,
                $ownerRemoteId,
                AbstractEntity::KEYWORD_BUCKET,
                $uri
            );
        }
    }

    /**
     * Walk a term and its ancestors upward, collecting each. Terminates on a
     * node without a parent, on a repeat (cycle) or at the depth bound.
     *
     * Skips unusable ancestors.
     *
     * @param list<string> $visited
     */
    protected function collectKeywordChain(
        ResolverContext $context,
        string $ownerTable,
        string $ownerKey,
        string $uri,
        ?string $usageType,
        array $visited,
        bool $isCited = true,
        string $targetField = self::KEYWORD_FIELD
    ): ?string {
        if (in_array($uri, $visited, true) || count($visited) >= ResolverContext::MAX_KEYWORD_DEPTH) {
            return null;
        }

        $visited[] = $uri;

        $term = $this->fetchKeywordTerm($context, $uri, $technicalFailure);
        if (!$term instanceof KeywordTermEntity) {
            if ($technicalFailure === true) {
                $context->keywordFailureByField[
                    $ownerTable . '|' . $ownerKey . '|' . $targetField
                ] = true;
            }

            // Unreachable: nothing to climb from.
            return null;
        }

        if (!$term->isUsable()) {
            // Husk: climb on so the level below adopts a usable ancestor.
            $parentUri = $term->getParentRemoteId();
            if ($parentUri === null) {
                return $usageType === null
                    ? null
                    : $this->collectUsageTypeGroup(
                        $context,
                        $ownerTable,
                        $ownerKey,
                        $usageType,
                        $visited,
                        $targetField
                    );
            }

            return $this->collectKeywordChain(
                $context,
                $ownerTable,
                $ownerKey,
                $parentUri,
                $usageType,
                $visited,
                false,
                $targetField
            );
        }

        $parentRemoteId = null;
        if ($term->getParentRemoteId() !== null) {
            $parentRemoteId = $this->collectKeywordChain(
                $context,
                $ownerTable,
                $ownerKey,
                $term->getParentRemoteId(),
                null,
                $visited,
                false,
                $targetField
            );
        } elseif ($usageType !== null) {
            // Resolving the CURIE is what gives the enum an upstream title.
            $parentRemoteId = $this->collectUsageTypeGroup(
                $context,
                $ownerTable,
                $ownerKey,
                $usageType,
                $visited,
                $targetField
            );
        }

        $context->collectKeyword(new CollectedKeyword(
            $ownerTable,
            $ownerKey,
            $targetField,
            self::keywordRemoteId($uri),
            $this->keywordTitles($context, $term),
            $parentRemoteId,
            $isCited,
        ));

        return self::keywordRemoteId($uri);
    }

    /**
     * Resolve the enum a typed literal was used with (`thuecat:Ambiance`) into
     * its own category, so the literal hangs off a titled group.
     *
     * An unresolvable prefix leaves the literal parentless, placing it under
     * the anchor — better than a title-less group.
     *
     * @param list<string> $visited
     */
    protected function collectUsageTypeGroup(
        ResolverContext $context,
        string $ownerTable,
        string $ownerKey,
        string $usageType,
        array $visited,
        string $targetField = self::KEYWORD_FIELD
    ): ?string {
        $uri = new CurieExpander()->expand($usageType);
        if ($uri === null) {
            $this->importLogger->recordSkippedReference(
                'sys_category',
                $usageType,
                self::KEYWORD_FIELD,
                $usageType,
                'Keyword usage type uses an unknown CURIE prefix.'
            );

            return null;
        }

        // The enum groups the literal; it is never itself a cited keyword.
        return $this->collectKeywordChain(
            $context,
            $ownerTable,
            $ownerKey,
            $uri,
            null,
            $visited,
            false,
            $targetField
        );
    }

    /**
     * Null only when unreachable. A label-less husk is returned parsed so the
     * walk can read its parent and climb past it; callers check isUsable().
     *
     * $technicalFailure is set when the term could not be fetched for a reason
     * that does not mean upstream withdrew it — see meansKeywordIsGone().
     */
    protected function fetchKeywordTerm(
        ResolverContext $context,
        string $uri,
        ?bool &$technicalFailure = null
    ): ?KeywordTermEntity {
        if (!isset($context->keywordTermByUri[$uri])) {
            $term = $this->requestKeywordTerm($context, $uri, $requestFailed);
            $context->keywordTermByUri[$uri] = ['term' => $term, 'technicalFailure' => $requestFailed === true];
        }

        $technicalFailure = $context->keywordTermByUri[$uri]['technicalFailure'];
        return $context->keywordTermByUri[$uri]['term'];
    }

    protected function requestKeywordTerm(
        ResolverContext $context,
        string $uri,
        ?bool &$technicalFailure = null
    ): ?KeywordTermEntity {
        $technicalFailure = false;

        try {
            $response = $this->fetchReference($uri, $context);
        } catch (MessageBudgetExhaustedException $exhausted) {
            throw $exhausted;
        } catch (Exception $e) {
            $technicalFailure = !$this->fetchFailureVerdict->failureMeansGone($e);
            $this->importLogger->recordSkippedReference(
                'sys_category',
                $uri,
                self::KEYWORD_FIELD,
                $uri,
                $e::class . ': ' . $e->getMessage()
            );
            return null;
        }

        // Resource URIs answer with an @graph; ontology terms answer with the
        // bare node.
        $graph = $response['@graph'] ?? null;
        $node = is_array($graph) && isset($graph[0]) && is_array($graph[0]) ? $graph[0] : $response;

        $term = new KeywordTermEntity();
        $term->parse($node, $context->language, $context->parserContext, $context->translationLanguages);

        if (!$term->isUsable()) {
            $this->importLogger->recordSkippedReference(
                'sys_category',
                $uri,
                self::KEYWORD_FIELD,
                $uri,
                'Keyword resource carries no usable label.'
            );
        }

        return $term;
    }

    public static function keywordRemoteId(string $uri): string
    {
        return self::KEYWORD_IDENTIFIER_PREFIX . $uri;
    }

    /**
     * The bare value behind a keyword identifier. Keywords are carried already
     * prefixed, while the provisioner prefixes what it is given.
     */
    protected static function keywordSourceValue(string $remoteId): string
    {
        return str_starts_with($remoteId, self::KEYWORD_IDENTIFIER_PREFIX)
            ? substr($remoteId, strlen(self::KEYWORD_IDENTIFIER_PREFIX))
            : $remoteId;
    }

    protected function keywordAnchor(ResolverContext $context, string $ownerTable): SysCategoryAnchor
    {
        return $this->anchorFor($context, $ownerTable, AnchorKind::Keyword, self::KEYWORD_IDENTIFIER_PREFIX);
    }

    /**
     * The owner table decides the tree, so records of different kinds in one
     * run land under their own anchors.
     */
    protected function anchorFor(
        ResolverContext $context,
        string $ownerTable,
        AnchorKind $kind,
        string $identifierPrefix
    ): SysCategoryAnchor {
        $memoKey = $ownerTable . '|' . $kind->name;
        $context->anchorPairs[$memoKey] ??= $context->site instanceof Site
            ? $this->anchorResolver->resolvePair($context->site, $ownerTable, $kind)
            : new AnchorPair();
        $pair = $context->anchorPairs[$memoKey];

        return new SysCategoryAnchor($pair->parent, $pair->storagePid, $identifierPrefix);
    }

    /**
     * Find-or-create a category per entry and append it to the row's relation,
     * staged into the same payload. Off (both anchors unset) skips wiring; the
     * on-but-invalid cases are rejected up front by ImportConfigurationValidator.
     */
    protected function wireCategories(DataHandlerPayload $payload, ResolverContext $context): void
    {
        $sitePageIds = $context->sitePageIds;
        // Bound to the context's map so keys survive promoteNewKeys() between
        // rounds, as they did before the provisioner took this over.
        $state = new SysCategoryProvisioningState($context->categoryKeyByRemoteId);
        // Fetched only once a table actually maps: an unconfigured run costs no API call.
        $index = null;

        foreach ($payload->getCategories() as $table => $categoriesByOwner) {
            $anchor = $this->anchorFor($context, (string)$table, AnchorKind::Category, self::TYPE_IDENTIFIER_PREFIX);
            if (!$anchor->isConfigured()) {
                continue;
            }

            $index ??= $this->vocabularyProvider->index($context->apiKey);

            foreach ($categoriesByOwner as $ownerRemoteId => $categories) {
                $ownerKey = $context->remoteIdToKey[$ownerRemoteId] ?? null;
                if ($ownerKey === null) {
                    continue;
                }

                foreach ($categories as $category) {
                    $field = $category['field'];
                    // Guard: a mapper produced categories but the table lacks the
                    // destination field. Skip the write (DataHandler would fail on
                    // an unknown column) and flag it for the Importer to log once.
                    if (!$this->tableHasField($table, $field)) {
                        $context->categoriesFieldMissing[$table . '.' . $field] = true;
                        continue;
                    }

                    $categoryKey = $this->provisionTypeChain(
                        $payload,
                        $context,
                        $anchor,
                        $state,
                        $index,
                        $category,
                        $sitePageIds,
                        $table,
                        (string)$ownerRemoteId
                    );
                    if ($categoryKey === null) {
                        continue;
                    }

                    // Only the type the payload names becomes a relation; its
                    // ancestors exist to give the tree its levels.
                    $payload->setRelationField($table, $ownerKey, $field, $categoryKey);
                }
            }
        }
    }

    /**
     * Provision the type's whole ancestor chain and answer the key of the type
     * itself, top-down so each level exists before the one hanging beneath it.
     *
     * A type the vocabulary knows nothing about still gets its own category:
     * losing it would take away structure editors already have, and the missing
     * hierarchy is the lesser degradation.
     *
     * @param array{field: string, remoteId: string, title: string} $category
     * @param list<int>                                             $sitePageIds
     */
    protected function provisionTypeChain(
        DataHandlerPayload $payload,
        ResolverContext $context,
        SysCategoryAnchor $anchor,
        SysCategoryProvisioningState $state,
        VocabularyIndex $index,
        array $category,
        array $sitePageIds,
        string $ownerTable,
        string $ownerRemoteId
    ): ?string {
        $sourceValue = self::typeSourceValue($category['remoteId']);
        $strategy = $this->parentStrategies->forTable($ownerTable);
        $chain = $this->chainBuilder->build(
            $index,
            $sourceValue,
            $strategy,
            function (string $class, string $chosen, array $discarded) use ($context, $strategy): void {
                // Once per class per run: the same branch recurs on every record
                // carrying the type, and the report is about the class.
                if (isset($context->reportedBranches[$class])) {
                    return;
                }

                $context->reportedBranches[$class] = true;
                $this->importLogger->recordDiscardedParents(
                    $class,
                    $chosen,
                    $discarded,
                    $strategy->name()
                );
            }
        );
        if ($chain === []) {
            $chain = [$sourceValue];
            if (!isset($context->reportedMissingHierarchy[$sourceValue])) {
                $context->reportedMissingHierarchy[$sourceValue] = true;
                $this->importLogger->recordMissingHierarchy($sourceValue);
            }
        }

        $key = null;
        $parentValue = null;
        foreach ($chain as $class) {
            $key = $this->sysCategoryProvisioner->provision(
                $payload,
                $state,
                $anchor,
                new SysCategoryTerm(
                    $class,
                    $this->typeTitles($context, $index, $class, $category),
                    $parentValue
                ),
                $sitePageIds,
                $context->language,
                $context->translationLanguages
            );
            $parentValue = $class;
        }

        return $key;
    }

    /**
     * Titles for one class of the chain. The mapper's title applies only to the
     * type the record named; an ancestor is titled from upstream, or from the
     * fallback map under its own source value.
     *
     * @param array{field: string, remoteId: string, title: string} $category
     *
     * @return array<string, string>
     */
    protected function typeTitles(
        ResolverContext $context,
        VocabularyIndex $index,
        string $class,
        array $category
    ): array {
        $languages = array_merge([$context->language], array_keys($context->translationLanguages));
        $named = self::typeSourceValue($category['remoteId']);

        $resolution = $this->titleResolver->resolve(
            $class,
            $index->get($class),
            $languages,
            $class === $named ? [$class => $category['title']] : [],
            $context->language
        );

        // Only the type the record named is reported; an ancestor is nobody's
        // to maintain.
        if ($class === $named) {
            $context->fallbackUsedByType[$named] = $resolution->usedFallback;
        }

        return $resolution->titles;
    }

    /**
     * Drop from the report every type upstream titled by itself. What remains
     * is what the fallback map was consulted for — mapped where it answered,
     * unmatched where it did not — which is what someone still maintains.
     */
    protected function amendMatchReports(DataHandlerPayload $payload, ResolverContext $context): void
    {
        if ($context->fallbackUsedByType === []) {
            return;
        }

        $amended = [];
        foreach ($payload->getMatchReports() as $report) {
            $report['matched'] = array_filter(
                $report['matched'],
                static fn (string $value): bool => $context->fallbackUsedByType[$value] ?? true,
                ARRAY_FILTER_USE_KEY
            );
            $amended[] = $report;
        }

        $payload->setMatchReports($amended);
    }

    /** The bare type behind a category identifier. */
    protected static function typeSourceValue(string $remoteId): string
    {
        return str_starts_with($remoteId, self::TYPE_IDENTIFIER_PREFIX)
            ? substr($remoteId, strlen(self::TYPE_IDENTIFIER_PREFIX))
            : $remoteId;
    }

    /**
     * Existing category matching by remote_id (so it survives renames), accepted
     * only when $parentUid is in its rootline — a match under a different parent
     * is rejected so a fresh one is created under ours.
     *
     * @param list<int> $sitePageIds
     */
    protected function findCategoryUid(int $parentUid, array $sitePageIds, string $remoteId): int
    {
        foreach ($this->sysCategoryRepository->findUidsByRemoteId($remoteId, $sitePageIds) as $uid) {
            if ($this->hasParentInRootline($uid, $parentUid)) {
                return $uid;
            }
        }

        return 0;
    }

    /**
     * Walk parent upward from $uid; true if $ancestorUid is met. Cycle-guarded.
     */
    protected function hasParentInRootline(int $uid, int $ancestorUid): bool
    {
        $seen = [];
        $current = $uid;
        while ($current > 0 && !isset($seen[$current])) {
            $seen[$current] = true;
            $current = $this->sysCategoryRepository->findParent($current);

            if ($current === $ancestorUid) {
                return true;
            }
        }

        return false;
    }

    /**
     * possible scenarios:
     *
     * - parent row resolved to a real DB uid and a translation row already exists for the requested sys_language_uid.
     * - parent row resolves, but no translation row exists
     * - no parent and therefore no translation exists
     *
     * - Languages with no matching translation row stay in the bucket for scenarios 2/3 to handle.
     *
     * Each (remote_id, sys_language_uid) pair is staged at most once per
     * importer run: the translation status map on the context short-circuits
     * any later sighting via isTranslationUpdated().
     */
    protected function drainTranslationsAgainstExistingRows(
        DataHandlerPayload $payload,
        ResolverContext $context
    ): void {
        $this->drainTranslationsUsing($payload, $context, $context->remoteIdToKey);
    }

    /**
     * Categories are keyed by their own identifiers rather than by a record's
     * remote_id, so the map to resolve owners through is an argument: the same
     * staging serves both, only the bookkeeping differs.
     *
     * @param array<string, string> $keyByIdentifier
     */
    protected function drainTranslationsUsing(
        DataHandlerPayload $payload,
        ResolverContext $context,
        array $keyByIdentifier
    ): void {
        foreach ($payload->getTranslations() as $table => $rowsByRemoteId) {
            foreach ($rowsByRemoteId as $remoteId => $perLanguage) {
                $ownerKey = $keyByIdentifier[$remoteId] ?? null;
                if ($ownerKey === null || !ctype_digit($ownerKey)) {
                    continue;
                }

                $existing = $this->findTranslationUidsByParent($table, (int)$ownerKey);

                foreach ($perLanguage as $sysLanguageUid => $fields) {
                    if ($this->isOrphanedInlineTranslation($context, $table, (string)$remoteId, $sysLanguageUid)) {
                        $payload->removeTranslation($table, (string)$remoteId, $sysLanguageUid);
                        continue;
                    }

                    if ($context->isTranslationUpdated($remoteId, $sysLanguageUid)) {
                        // Already staged for this (remote_id, language) earlier, no need to do it again
                        $payload->removeTranslation($table, $remoteId, $sysLanguageUid);
                        continue;
                    }

                    $translationUid = $existing[$sysLanguageUid] ?? null;
                    if ($translationUid === null) {
                        // Scenario 2: parent uid known, translation row
                        // missing. Stage it here for creation, next run will
                        // promote the uid
                        $payload->addCmdMap(
                            $table,
                            $ownerKey,
                            'localize',
                            $sysLanguageUid
                        );
                        $context->markTranslationCreated($remoteId, $sysLanguageUid);
                        continue;
                    }

                    if (($context->translationStatus[$remoteId][$sysLanguageUid] ?? null) === ResolverContext::TRANSLATION_CREATED) {
                        $fields += $this->emptySlugFields($table);
                    }

                    $payload->addTranslationRow($table, (string)$translationUid, $fields);
                    $payload->removeTranslation($table, $remoteId, $sysLanguageUid);
                    $context->markTranslationUpdated($remoteId, $sysLanguageUid);
                }
            }
        }
    }

    /**
     * A translation for an inline child whose parent has no row in that
     * language — neither stored nor staged this run.
     *
     * Untagged values are why this arises at all: a CURIE country carries no
     *
     * @language, so it reads in every language pass and offers a translation
     * the source never published.
     */
    protected function isOrphanedInlineTranslation(
        ResolverContext $context,
        string $childTable,
        string $childRemoteId,
        int $sysLanguageUid
    ): bool {
        $config = self::INLINE_CHILD_PARENTS[$childTable] ?? null;
        if ($config === null) {
            return false;
        }

        $parentRemoteId = explode($config['separator'], $childRemoteId, 2)[0];
        if ($parentRemoteId === $childRemoteId) {
            return false;
        }

        // Staged this run: the parent's own translation is created or updated
        // in the same payload, so the child may follow it.
        if (isset($context->translationStatus[$parentRemoteId][$sysLanguageUid])) {
            return false;
        }

        $parentTable = $context->remoteIdToTable[$parentRemoteId] ?? null;
        $parentKey = $context->remoteIdToKey[$parentRemoteId] ?? null;
        if ($parentTable === null || $parentKey === null || !ctype_digit($parentKey)) {
            // No stored parent to judge against; the pending entry waits for a
            // later round rather than being dropped.
            return false;
        }

        return !isset($this->findTranslationUidsByParent($parentTable, (int)$parentKey)[$sysLanguageUid]);
    }

    /**
     * @return array<int, int> sys_language_uid => translation row uid
     */
    protected function findTranslationUidsByParent(string $table, int $parentUid): array
    {
        $language = $this->languageCapabilityFor($table);
        if ($language === null) {
            return [];
        }

        $parentField = $language['parent'];
        $languageField = $language['languageField'];

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
        ;
        $queryBuilder->select('uid', $languageField)
            ->from($table)
            ->where($queryBuilder->expr()->eq(
                $parentField,
                $queryBuilder->createNamedParameter($parentUid, Connection::PARAM_INT)
            ))
        ;

        $result = [];
        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            $sysLanguageUid = $row[$languageField] ?? null;
            $uid = $row['uid'] ?? null;
            if (!is_numeric($sysLanguageUid) || !is_numeric($uid)) {
                continue;
            }

            $result[(int)$sysLanguageUid] = (int)$uid;
        }

        return $result;
    }

    /**
     * replace remote_id with either NEW... placeholder or resolved uid
     */
    protected function rekeyRowsAndInjectPid(
        DataHandlerPayload $payload,
        ResolverContext $context,
        int $depth
    ): void {
        foreach ($payload->getDataMap() as $table => $rows) {
            foreach (array_keys($rows) as $outerKey) {
                $outerKey = (string)$outerKey;
                if ($this->isAlreadyRekeyed($outerKey)) {
                    continue;
                }

                $remoteId = $outerKey;

                if ($context->isUpdated($remoteId)) {
                    $payload->dropRow($table, $remoteId);
                    continue;
                }

                $existingKey = $context->remoteIdToKey[$remoteId] ?? null;
                $knownTable = $context->remoteIdToTable[$remoteId] ?? $table;
                if ($existingKey !== null && $knownTable === $table) {
                    $newKey = $existingKey;
                } else {
                    // A key is a uid of its own table only; another table's row under it is a foreign record.
                    $uid = $this->findOwnRowUid($table, $remoteId, $payload, $context);
                    $newKey = $uid > 0 ? (string)$uid : StringUtility::getUniqueId('NEW');
                    if ($existingKey !== null) {
                        $context->tableMismatches[$remoteId] = ['table' => $knownTable, 'uid' => (int)$existingKey];
                    }
                }

                $payload->rekeyRow($table, $remoteId, $newKey);
                $payload->setField($table, $newKey, 'pid', $context->storagePid);
                if ($context->origin instanceof ImportOrigin
                    && $this->carriesOrigin($table, $remoteId)
                    && (str_starts_with($newKey, 'NEW') || !$this->hasStoredOrigin($table, (int)$newKey))
                ) {
                    foreach ($context->origin->toFields() as $field => $value) {
                        $payload->setField($table, $newKey, $field, $value);
                    }
                }

                $context->remoteIdToKey[$remoteId] = $newKey;
                $context->remoteIdToTable[$remoteId] = $table;
                $context->depthByRemoteId[$remoteId] ??= $depth;

                $context->markUpdated($remoteId);
            }
        }

        $this->wireInlineChildrenToParents($payload, $context);
        $this->wireChildrenOntoParentFields($payload, $context);
        $this->importInlineMedia($payload, $context);
    }

    protected function carriesOrigin(string $table, string $remoteId): bool
    {
        if (!in_array($table, self::ORIGIN_TABLES, true)) {
            return false;
        }

        $separator = self::INLINE_CHILD_PARENTS[$table]['separator'] ?? null;

        return $separator === null || !str_contains($remoteId, $separator);
    }

    /**
     * The origin is written once: a stored configuration uid of 0 marks a row no import has stamped yet. The uid
     * alone decides, as the three fields are only ever written together and an empty sync ID is a stamped value.
     */
    protected function hasStoredOrigin(string $table, int $uid): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        // Scoped as the record lookup, so a hidden record keeps its origin too.
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
        ;

        $originUid = $queryBuilder->select('origin_configuration_uid')
            ->from($table)
            ->where($queryBuilder->expr()->eq(
                'uid',
                $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)
            ))
            ->executeQuery()
            ->fetchOne()
        ;

        return is_numeric($originUid) && (int)$originUid > 0;
    }

    /**
     * An inline child stored under a parent of another table belongs to that
     * parent's row, so a parent written to a new table gets children of its own.
     * Reusing them would hand DataHandler a child it localizes a second time.
     */
    protected function findOwnRowUid(
        string $table,
        string $remoteId,
        DataHandlerPayload $payload,
        ResolverContext $context
    ): int {
        $config = self::INLINE_CHILD_PARENTS[$table] ?? null;
        $parentRemoteId = $config === null ? $remoteId : explode($config['separator'], $remoteId, 2)[0];
        $parentTable = $config === null || $parentRemoteId === $remoteId
            ? null
            : $this->tableParentIsWrittenTo($parentRemoteId, $payload, $context);
        if ($parentTable === null) {
            return $this->findUidByIdentity($table, $remoteId, $context->sitePageIds);
        }

        return $this->findUidByColumn($table, 'remote_id', $remoteId, $context->sitePageIds, ['parenttable' => $parentTable]);
    }

    /**
     * Before the parent is rekeyed, the context holds the table a reference
     * probe found it in, which a reclassified node no longer belongs to; the
     * payload holds the table it is written to. Children may be rekeyed first,
     * since a merged payload keeps the table order of the record that arrived
     * first.
     */
    protected function tableParentIsWrittenTo(
        string $parentRemoteId,
        DataHandlerPayload $payload,
        ResolverContext $context
    ): ?string {
        if ($context->isUpdated($parentRemoteId)) {
            return $context->remoteIdToTable[$parentRemoteId] ?? null;
        }

        foreach ($payload->getDataMap() as $table => $rows) {
            if (isset($rows[$parentRemoteId])) {
                return $table;
            }
        }

        return null;
    }

    protected function isAlreadyRekeyed(string $outerKey): bool
    {
        return ctype_digit($outerKey) || str_starts_with($outerKey, 'NEW');
    }

    /**
     * Write the relation on the field the bucket gives the table the
     * referenced record actually imported into. A record that imported into a
     * table the bucket has no field for is reported: it exists, and the
     * relation to it is what was dropped. A reference with no table at all
     * resolved to no model and was never imported, so there is nothing to
     * report.
     */
    protected function relateOrReport(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerKey,
        string $ownerRemoteId,
        string $bucket,
        string $reference,
        string|int $value
    ): void {
        $actualTable = $context->remoteIdToTable[$reference] ?? '';

        $field = self::BUCKET_MAP[$bucket][$actualTable] ?? null;
        if ($field !== null) {
            $payload->setRelationField($ownerTable, $ownerKey, $field, $value);
            return;
        }

        if ($actualTable === '' || in_array($bucket, self::ROOM_BUCKETS, true)) {
            return;
        }

        // Data drift, not a removal: the record exists, the field cannot hold it.
        $payload->claim($ownerTable, $ownerRemoteId, ...array_values(self::BUCKET_MAP[$bucket]));
        $this->importLogger->recordUnrelatableReference(
            $ownerTable,
            $ownerRemoteId,
            $this->defaultFieldFor($bucket),
            $reference,
            $this->defaultTableFor($bucket),
            $actualTable
        );
    }

    protected function withdrawRelation(
        DataHandlerPayload $payload,
        string $ownerTable,
        string $ownerKey,
        string $field,
        string $value
    ): void {
        $existing = (string)($payload->getDataMap()[$ownerTable][$ownerKey][$field] ?? '');
        $values = array_values(array_diff(explode(',', $existing), [$value, '']));
        $payload->setField($ownerTable, $ownerKey, $field, implode(',', $values));
    }

    /**
     * Room→room references are followed to their own bound; every other bucket keeps the generic cap.
     */
    protected function fetchDepthCapFor(string $bucket): int
    {
        return $bucket === MeetingRoomEntity::ROOMS_BUCKET
            ? ResolverContext::MAX_MEETING_ROOM_DEPTH
            : ResolverContext::MAX_FETCH_DEPTH;
    }

    /**
     * @param array<mixed> $graph
     */
    protected function graphNamesMeetingRoom(array $graph, string $reference): bool
    {
        foreach ($graph as $node) {
            if (is_array($node) && ($node['@id'] ?? null) === $reference) {
                return in_array('schema:MeetingRoom', (array)($node['@type'] ?? []), true);
            }
        }

        return false;
    }

    /**
     * A bucket's first target table, used while a reference's own table is
     * still unknown and as the "expected" table in the unrelatable report.
     */
    protected function defaultTableFor(string $bucket): string
    {
        return (string)(array_key_first(self::BUCKET_MAP[$bucket] ?? []) ?? '');
    }

    protected function defaultFieldFor(string $bucket): string
    {
        $fields = array_values(self::BUCKET_MAP[$bucket] ?? []);
        return (string)($fields[0] ?? '');
    }

    protected function isFetchableUrl(string $reference): bool
    {
        if (filter_var($reference, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = parse_url($reference, PHP_URL_SCHEME);
        return $scheme === 'https' || $scheme === 'http';
    }

    /**
     * Outer loop over remaining transients. Each pass must either drop an @id
     * or bring new rows in via an API fetch, otherwise we'd spin forever —
     * throw instead.
     *
     * @param array<string, string> $remoteIdToKey
     */
    protected function drainTransients(
        DataHandlerPayload $payload,
        ResolverContext $context,
        array &$remoteIdToKey
    ): void {
        while ($payload->getTransients() !== []) {
            $progress = false;

            foreach ($payload->getTransients() as $ownerTable => $rowsByRemoteId) {
                foreach ($rowsByRemoteId as $ownerRemoteId => $buckets) {
                    foreach ($buckets as $bucket => $references) {
                        $ownerKey = $remoteIdToKey[$ownerRemoteId] ?? null;
                        if ($ownerKey === null) {
                            continue;
                        }

                        if ($bucket === 'media') {
                            // Exempt from MAX_FETCH_DEPTH: an asset fetch stages
                            // no rows and follows no references, so it cannot
                            // fan out the way cross-referenced POIs do. Under
                            // the cap a record discovered through a relation
                            // would silently lose its own images.
                            // Emptying the bucket is what makes the drain loop
                            // terminate. Without folders there is nowhere to put
                            // an asset, so the bucket is dropped rather than
                            // drained.
                            if ($context->skipMedia
                                || !$context->targetFolder instanceof Folder
                                || !$context->stagingFolder instanceof Folder
                            ) {
                                foreach ($references as $entry) {
                                    if (is_array($entry)) {
                                        $payload->removeTransient($ownerTable, $ownerRemoteId, 'media', $entry['id']);
                                    } elseif (is_string($entry)) {
                                        $payload->removeTransient($ownerTable, $ownerRemoteId, 'media', $entry);
                                    }
                                }

                                $progress = true;
                                continue;
                            }

                            $this->importMediaFiles(
                                $payload,
                                $context,
                                $ownerTable,
                                $ownerRemoteId,
                                $ownerKey,
                                // @phpstan-ignore argument.type (bucket name implies the shape)
                                $references
                            );
                            $progress = true;
                            continue;
                        }

                        if ($bucket === 'accessibilitySpecification') {
                            // Exempt from MAX_FETCH_DEPTH: shaping the blob
                            // stages no rows and follows no references, so it
                            // cannot fan out the way cross-referenced POIs do.
                            // Under the cap a record discovered through a
                            // relation would silently lose its specification.
                            $this->shapeAccessibilityBlob(
                                $payload,
                                $context,
                                $ownerTable,
                                $ownerRemoteId,
                                $ownerKey,
                                // @phpstan-ignore argument.type (bucket name implies the shape)
                                $references
                            );
                            $progress = true;
                            continue;
                        }

                        if ($bucket === AbstractEntity::KEYWORD_BUCKET) {
                            // Exempt from MAX_FETCH_DEPTH: terms sit at depth 1
                            // and their sets at depth 2, so the generic cap
                            // would drop every intermediate category. Bounded
                            // instead by its own depth limit and cycle guard.
                            $this->resolveKeywords(
                                $payload,
                                $context,
                                $ownerTable,
                                $ownerRemoteId,
                                $ownerKey,
                                // @phpstan-ignore argument.type (bucket name implies the shape)
                                $references
                            );
                            $progress = true;
                            continue;
                        }

                        if ($bucket === EventEntity::LOCATION_BUCKET) {
                            // Exempt from MAX_FETCH_DEPTH: it stages one row
                            // and follows no references, so it cannot fan out.
                            $this->resolveLocationReferences(
                                $payload,
                                $context,
                                $ownerTable,
                                $ownerRemoteId,
                                $ownerKey,
                                // @phpstan-ignore argument.type (bucket name implies the shape)
                                $references
                            );
                            $progress = true;
                            continue;
                        }

                        if ($bucket === MeetingVenueEntity::HOSTED_EVENTS_BUCKET) {
                            // Fetches nothing, so the cap has nothing to bound.
                            $this->collectHostedEvents(
                                $payload,
                                $context,
                                $ownerTable,
                                $ownerRemoteId,
                                // @phpstan-ignore argument.type (bucket name implies the shape)
                                $references
                            );
                            $progress = true;
                            continue;
                        }

                        if (isset(self::NAMED_REFERENCE_FIELDS[$bucket])) {
                            // Exempt from MAX_FETCH_DEPTH: a name stages no rows
                            // and follows no references, so it cannot fan out.
                            $this->resolveNamedReferences(
                                $payload,
                                $context,
                                $ownerTable,
                                $ownerRemoteId,
                                $ownerKey,
                                $bucket,
                                // @phpstan-ignore argument.type (bucket name implies the shape)
                                $references
                            );
                            $progress = true;
                            continue;
                        }

                        if (!isset(self::BUCKET_MAP[$bucket])) {
                            // Unknown bucket — parser emitted something the
                            // resolver has no mapping for.
                            throw new RuntimeException(
                                sprintf(
                                    'Unknown transient bucket "%s" on %s[%s].',
                                    $bucket,
                                    $ownerTable,
                                    $ownerRemoteId
                                ),
                                1745100005
                            );
                        }

                        foreach ($references as $reference) {
                            if (!is_string($reference)) {
                                throw new InvalidTransientReferenceException(
                                    sprintf(
                                        'Transient bucket "%s" on %s[%s] is not a list of @ids.',
                                        $bucket,
                                        $ownerTable,
                                        $ownerRemoteId
                                    ),
                                    1745100004
                                );
                            }

                            if (!$this->isFetchableUrl($reference)) {
                                throw new InvalidTransientReferenceException(
                                    sprintf(
                                        'Transient reference "%s" in bucket "%s" on %s[%s] is not a fetchable URL.',
                                        $reference,
                                        $bucket,
                                        $ownerTable,
                                        $ownerRemoteId
                                    ),
                                    1745100000
                                );
                            }

                            if ($context->isUpdated($reference)) {
                                $this->relateOrReport(
                                    $payload,
                                    $context,
                                    $ownerTable,
                                    $ownerKey,
                                    $ownerRemoteId,
                                    $bucket,
                                    $reference,
                                    $remoteIdToKey[$reference]
                                );
                                $payload->removeTransient($ownerTable, $ownerRemoteId, $bucket, $reference);
                                $progress = true;
                                continue;
                            }

                            [$foundTable, $uid] = $this->findExistingRecord(
                                $bucket,
                                $reference,
                                $context->sitePageIds
                            );
                            if ($uid > 0) {
                                $foundField = self::BUCKET_MAP[$bucket][$foundTable] ?? $this->defaultFieldFor($bucket);
                                $payload->setRelationField($ownerTable, $ownerKey, $foundField, $uid);
                                $remoteIdToKey[$reference] = (string)$uid;
                                $context->remoteIdToTable[$reference] = $foundTable;
                                $context->markFound($reference);

                                if (($context->depthByRemoteId[$ownerRemoteId] ?? 0) >= $this->fetchDepthCapFor($bucket)) {
                                    $payload->removeTransient($ownerTable, $ownerRemoteId, $bucket, $reference);
                                    $progress = true;
                                    continue;
                                }

                                $this->resolveReferenceOrSkip(
                                    $payload,
                                    $context,
                                    $ownerTable,
                                    $ownerKey,
                                    $ownerRemoteId,
                                    $bucket,
                                    $reference,
                                    $remoteIdToKey
                                );
                                if (($context->remoteIdToTable[$reference] ?? $foundTable) !== $foundTable) {
                                    $this->withdrawRelation($payload, $ownerTable, $ownerKey, $foundField, (string)$uid);
                                }

                                $payload->removeTransient($ownerTable, $ownerRemoteId, $bucket, $reference);
                                $progress = true;
                                continue;
                            }

                            if (isset($remoteIdToKey[$reference])) {
                                $this->relateOrReport(
                                    $payload,
                                    $context,
                                    $ownerTable,
                                    $ownerKey,
                                    $ownerRemoteId,
                                    $bucket,
                                    $reference,
                                    $remoteIdToKey[$reference]
                                );
                                $payload->removeTransient($ownerTable, $ownerRemoteId, $bucket, $reference);
                                $progress = true;
                                continue;
                            }

                            if (($context->depthByRemoteId[$ownerRemoteId] ?? 0) >= $this->fetchDepthCapFor($bucket)) {
                                $payload->removeTransient($ownerTable, $ownerRemoteId, $bucket, $reference);
                                $progress = true;
                                continue;
                            }

                            $this->resolveReferenceOrSkip(
                                $payload,
                                $context,
                                $ownerTable,
                                $ownerKey,
                                $ownerRemoteId,
                                $bucket,
                                $reference,
                                $remoteIdToKey
                            );
                            $payload->removeTransient($ownerTable, $ownerRemoteId, $bucket, $reference);
                            $progress = true;
                        }
                    }
                }
            }

            if (!$progress) {
                throw new RuntimeException(
                    'Resolver made no progress draining transients; remaining: '
                    . json_encode($payload->getTransients()),
                    1745000000
                );
            }
        }
    }

    /**
     * Only events already stored in the importing site are related; an unknown
     * one arrives through an event import of its own.
     *
     * @param list<string> $references
     */
    protected function collectHostedEvents(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        array $references
    ): void {
        foreach ($references as $reference) {
            $payload->removeTransient($ownerTable, $ownerRemoteId, MeetingVenueEntity::HOSTED_EVENTS_BUCKET, $reference);

            $eventUid = $this->findUidByRemoteId(EventEntity::TABLE, $reference, $context->sitePageIds);
            if ($eventUid > 0) {
                $context->collectedHostedEvents[] = new CollectedHostedEvent($ownerRemoteId, $ownerTable, $eventUid);
            }
        }
    }

    /**
     * A language the referenced record names nothing in stays empty; no other
     * language's name stands in.
     *
     * @param list<string> $references
     */
    protected function resolveNamedReferences(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        string $ownerKey,
        string $bucket,
        array $references
    ): void {
        if ($ownerTable === PlaceEntity::TABLE) {
            $this->stageNameFacts($payload, $context, $ownerRemoteId, $bucket, $references);
            return;
        }

        $languages = [$context->language, ...array_keys($context->translationLanguages)];
        $reader = new LocalisedValueReader();
        $names = [];
        foreach ($references as $reference) {
            $payload->removeTransient($ownerTable, $ownerRemoteId, $bucket, $reference);

            $node = $this->fetchNamedReference($context, $ownerTable, $ownerRemoteId, self::NAMED_REFERENCE_FIELDS[$bucket], $reference);
            if ($node === null) {
                continue;
            }

            foreach ($languages as $language) {
                $name = $reader->read($node['schema:name'] ?? null, $language);
                if ($name !== '') {
                    $names[$language][] = $name;
                }
            }
        }

        $field = self::NAMED_REFERENCE_FIELDS[$bucket];
        $payload->setField($ownerTable, $ownerKey, $field, implode("\n", $names[$context->language] ?? []));

        // Only languages the parser staged a translation for, or this would create translation rows.
        $translations = $payload->getTranslations()[$ownerTable][$ownerRemoteId] ?? [];
        foreach ($context->translationLanguages as $language => $sysLanguageUid) {
            if (isset($translations[$sysLanguageUid])) {
                $payload->addTranslationField(
                    $ownerTable,
                    $ownerRemoteId,
                    $sysLanguageUid,
                    $field,
                    implode("\n", $names[$language] ?? [])
                );
            }
        }
    }

    /**
     * A name is identified by its property and its reference's position, as the referenced person is no record of
     * ours. The rows are staged after the payload was keyed, so they are keyed and wired to their place here.
     *
     * @param list<string> $references
     */
    protected function stageNameFacts(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerRemoteId,
        string $bucket,
        array $references
    ): void {
        $property = PlaceEntity::NAME_FACT_BUCKETS[$bucket];
        $reader = new LocalisedValueReader();
        foreach ($references as $position => $reference) {
            $payload->removeTransient(PlaceEntity::TABLE, $ownerRemoteId, $bucket, $reference);

            $node = $this->fetchNamedReference($context, PlaceEntity::TABLE, $ownerRemoteId, $property, $reference);
            if ($node === null) {
                continue;
            }

            $remoteId = $ownerRemoteId . PlaceFactEntity::SEPARATOR . $property . '::' . $position;
            $payload->addRow(PlaceFactEntity::TABLE, $remoteId, [
                'remote_id' => $remoteId,
                'property' => $property,
                'value' => $reader->read($node['schema:name'] ?? null, $context->language),
            ]);
            foreach ($context->translationLanguages as $language => $sysLanguageUid) {
                $name = $reader->read($node['schema:name'] ?? null, $language);
                if ($name !== '') {
                    $payload->addTranslationField(PlaceFactEntity::TABLE, $remoteId, $sysLanguageUid, 'value', $name);
                }
            }
        }

        $this->rekeyRowsAndInjectPid($payload, $context, $context->depthByRemoteId[$ownerRemoteId] ?? 0);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function fetchNamedReference(
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        string $field,
        string $reference
    ): ?array {
        if ($context->hasReferenceFailed($reference)) {
            $this->importLogger->recordSkippedReference(
                $ownerTable,
                $ownerRemoteId,
                $field,
                $reference,
                (string)$context->getReferenceFailureReason($reference)
            );
            return null;
        }

        if (!isset($context->namedReferenceNodes[$reference])) {
            try {
                $context->namedReferenceNodes[$reference] = $this->fetchGraphNode($reference, $context, $reference);
            } catch (MessageBudgetExhaustedException $exhausted) {
                throw $exhausted;
            } catch (Exception $e) {
                $reason = $e::class . ': ' . $e->getMessage();
                $context->markReferenceFailed($reference, $reason);
                $this->importLogger->recordSkippedReference(
                    $ownerTable,
                    $ownerRemoteId,
                    $field,
                    $reference,
                    $reason
                );
                return null;
            }
        }

        return $context->namedReferenceNodes[$reference];
    }

    /**
     * Point the owning event at the location row built from each referenced
     * place. The key is written directly: wiring by global_id would run again
     * on every later rekey pass.
     *
     * @param list<string> $references
     */
    protected function resolveLocationReferences(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        string $ownerKey,
        array $references
    ): void {
        foreach ($references as $reference) {
            $payload->removeTransient($ownerTable, $ownerRemoteId, EventEntity::LOCATION_BUCKET, $reference);

            $globalId = $this->stageReferencedLocation($payload, $context, $ownerTable, $ownerRemoteId, $reference);
            if ($globalId !== '') {
                $payload->setField($ownerTable, $ownerKey, 'location', $context->remoteIdToKey[$globalId]);
            }
        }
    }

    /**
     * Fetches the place once per root. A failure drops only the location, like
     * any other reference.
     *
     * @return string global_id of the location row, empty if there is none
     */
    protected function stageReferencedLocation(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        string $reference
    ): string {
        if ($context->hasReferenceFailed($reference)) {
            $this->skipReference(
                $payload,
                $ownerTable,
                $ownerRemoteId,
                ['location'],
                $reference,
                (string)$context->getReferenceFailureReason($reference)
            );
            return '';
        }

        if (isset($context->locationGlobalIdByReference[$reference])) {
            return $context->locationGlobalIdByReference[$reference];
        }

        try {
            $node = $this->fetchGraphNode($reference, $context, $reference);
        } catch (MessageBudgetExhaustedException $exhausted) {
            throw $exhausted;
        } catch (Exception $e) {
            $reason = $e::class . ': ' . $e->getMessage();
            $context->markReferenceFailed($reference, $reason);
            $this->skipReference($payload, $ownerTable, $ownerRemoteId, ['location'], $reference, $reason);
            return '';
        }

        $location = new LocationEntity();
        $location->configure($node, $context->language);

        $globalId = $location->isValid() ? $location->getGlobalId() : '';
        $context->locationGlobalIdByReference[$reference] = $globalId;

        if ($globalId !== '' && !isset($context->remoteIdToKey[$globalId])) {
            $payload->addEntity($location);
            $this->rekeyRowsAndInjectPid($payload, $context, 1);
        }

        return $globalId;
    }

    /**
     * Fetch + parse a transient reference and merge it into the payload, or
     * skip the reference if any of that fails. Catches Exception, not
     * Throwable: an Error is our own defect and must still fail the run.
     * The caller drains the transient either way.
     *
     * @param array<string, string> $remoteIdToKey
     */
    protected function resolveReferenceOrSkip(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerKey,
        string $ownerRemoteId,
        string $bucket,
        string $reference,
        array &$remoteIdToKey
    ): void {
        if ($context->hasReferenceFailed($reference)) {
            $this->skipReference(
                $payload,
                $ownerTable,
                $ownerRemoteId,
                array_values(self::BUCKET_MAP[$bucket]),
                $reference,
                (string)$context->getReferenceFailureReason($reference)
            );
            return;
        }

        try {
            $response = $this->fetchReference($reference, $context);
            $graph = $response['@graph'] ?? [];
            if (!is_array($graph)) {
                $graph = [];
            }

            if (in_array($bucket, self::ROOM_BUCKETS, true) && !$this->graphNamesMeetingRoom($graph, $reference)) {
                return;
            }

            $fetchedPayload = $this->parser->parseFresh(
                $graph,
                $context->parserContext,
                $context->language,
                $context->translationLanguages
            );
            $payload->mergeFrom($fetchedPayload);

            $childDepth = ($context->depthByRemoteId[$ownerRemoteId] ?? 0) + 1;
            $this->rekeyRowsAndInjectPid($payload, $context, $childDepth);

            $this->relateOrReport(
                $payload,
                $context,
                $ownerTable,
                $ownerKey,
                $ownerRemoteId,
                $bucket,
                $reference,
                $remoteIdToKey[$reference] ?? ''
            );
        } catch (MessageBudgetExhaustedException $exhausted) {
            // An abort of the item, not a failure of the reference.
            throw $exhausted;
        } catch (Exception $e) {
            $reason = $e::class . ': ' . $e->getMessage();
            $context->markReferenceFailed($reference, $reason);
            $this->skipReference($payload, $ownerTable, $ownerRemoteId, array_values(self::BUCKET_MAP[$bucket]), $reference, $reason);
        }
    }

    /**
     * A reference that could not be followed says nothing about what upstream supplies, so the root keeps every
     * field the reference could have filled.
     *
     * @param non-empty-list<string> $fields
     */
    protected function skipReference(
        DataHandlerPayload $payload,
        string $ownerTable,
        string $ownerRemoteId,
        array $fields,
        string $reference,
        string $reason
    ): void {
        $payload->claim($ownerTable, $ownerRemoteId, ...$fields);
        $this->importLogger->recordSkippedReference($ownerTable, $ownerRemoteId, $fields[0], $reference, $reason);
    }

    /**
     * Download each media entry's file and stage a sys_file_reference on the
     * owner, in the field that owner declares for the entry's slot. Video is
     * skipped (no file).
     *
     * @param list<string>|list<array{kind: string, id: string}> $entries
     */
    protected function importMediaFiles(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        string $ownerKey,
        array $entries
    ): void {
        $target = $context->targetFolder;
        $staging = $context->stagingFolder;
        if (!$target instanceof Folder || !$staging instanceof Folder) {
            throw new InvalidTransientReferenceException(
                sprintf(
                    'Media bucket on %s[%s] cannot be drained without resolved '
                    . 'target/staging folders on the context.',
                    $ownerTable,
                    $ownerRemoteId
                ),
                1748520004
            );
        }

        foreach ($entries as $entry) {
            // An entry we cannot interpret costs that entry only: upstream
            // authoring is data drift, like an image that will not download.
            if (!is_array($entry)) {
                $this->importLogger->recordSkippedReference(
                    $ownerTable,
                    $ownerRemoteId,
                    '',
                    $entry,
                    'Media entry is not a {kind,id} tuple.'
                );
                continue;
            }

            $reference = $entry['id'];
            if (!$this->isFetchableUrl($reference)) {
                $this->importLogger->recordSkippedReference(
                    $ownerTable,
                    $ownerRemoteId,
                    $this->mediaFieldMap->fieldFor($ownerTable, $entry['kind']),
                    $reference,
                    'Media reference is neither a fetchable URL nor an inline node.'
                );
                continue;
            }

            if ($entry['kind'] === 'video') {
                continue;
            }

            try {
                $mediaNode = $this->fetchGraphNode($reference, $context, $reference);
            } catch (ResourceNotFoundException) {
                // Upstream removed the media — drop the reference
                continue;
            } catch (MessageBudgetExhaustedException $exhausted) {
                throw $exhausted;
            } catch (Exception $e) {
                $failedField = $this->mediaFieldMap->fieldFor($ownerTable, $entry['kind']);
                if (!$this->fetchFailureVerdict->failureMeansGone($e)) {
                    $context->mediaFailureByField[$ownerTable . '|' . $ownerKey . '|' . $failedField] = true;
                }

                $this->importLogger->recordSkippedReference(
                    $ownerTable,
                    $ownerRemoteId,
                    $failedField,
                    $reference,
                    $e::class . ': ' . $e->getMessage()
                );
                continue;
            }

            $resolvedAuthor = $this->resolveMediaAuthor($mediaNode, $context);

            $mediaEntity = new MediaEntity();
            $mediaEntity->configure($mediaNode, $entry['kind'], $context->language, $resolvedAuthor);

            $downloadUrl = $mediaEntity->getUrl();
            if ($downloadUrl === '') {
                continue;
            }

            // Derived before the download so the skip below can name the field.
            $targetField = $this->mediaFieldMap->fieldFor($ownerTable, $entry['kind']);

            $this->downloadAndCollect(
                $context,
                $target,
                $staging,
                $mediaEntity,
                $downloadUrl,
                $ownerTable,
                $ownerRemoteId,
                $ownerKey,
                $targetField,
            );
        }

        // Skipped entries reach here too, so both shapes must drain — a
        // survivor would spin drainTransients() forever.
        foreach ($entries as $entry) {
            $payload->removeTransient(
                $ownerTable,
                $ownerRemoteId,
                'media',
                is_array($entry) ? $entry['id'] : $entry
            );
        }
    }

    /**
     * A blank node identifier means nothing outside its response, so such an
     * author is read from the node as supplied. An author that cannot be
     * fetched costs the media its author only.
     *
     * @param array<string, mixed> $mediaNode
     */
    protected function resolveMediaAuthor(array $mediaNode, ResolverContext $context): ?string
    {
        $authorRef = MediaEntity::authorReference($mediaNode);
        if ($authorRef === null) {
            return null;
        }

        if (!$this->isFetchableUrl($authorRef)) {
            /** @var array<string, mixed> $authorNode authorReference() found its @id */
            $authorNode = $mediaNode['schema:author'];
            return MediaEntity::shapePersonName($authorNode, $context->language);
        }

        try {
            $personNode = $this->fetchGraphNode($authorRef, $context, $authorRef);
        } catch (MessageBudgetExhaustedException $exhausted) {
            throw $exhausted;
        } catch (Exception) {
            return null;
        }

        return MediaEntity::shapePersonName($personNode, $context->language);
    }

    /**
     * Runs after the root is resolved: an asset shared by two owners must not
     * be reaped by one and recreated by the other. Entries keep collection order;
     * schema:position is not consulted.
     */
    public function flushCollectedMedia(DataHandlerPayload $payload, ResolverContext $context): void
    {
        $entriesByOwnerField = [];
        foreach ($context->collectedMedia as $media) {
            $entriesByOwnerField[$media->ownerTable][$media->ownerKey][$media->targetField][] = $media;
        }

        foreach ($entriesByOwnerField as $ownerTable => $byOwnerKey) {
            foreach ($byOwnerKey as $ownerKey => $byField) {
                $ownerKey = (string)$ownerKey;
                // A NEW… owner has never been stored: nothing to reuse.
                $isStored = MathUtility::canBeInterpretedAsInteger($ownerKey);

                foreach ($byField as $targetField => $entries) {
                    $existing = $isStored
                        ? $this->findExistingReferences($ownerTable, (int)$ownerKey, (string)$targetField)
                        : [];

                    foreach ($entries as $media) {
                        $this->stageFileReference(
                            $payload,
                            $ownerTable,
                            $ownerKey,
                            (string)$targetField,
                            $media,
                            $context->storagePid,
                            $existing[$media->fileUid] ?? null,
                        );
                        unset($existing[$media->fileUid]);
                    }

                    // A technical failure cannot be told from a removal, so keep.
                    if (isset($context->mediaFailureByField[$ownerTable . '|' . $ownerKey . '|' . $targetField])) {
                        continue;
                    }

                    // A type:file relation appends, so unsubmitted references
                    // survive unless deleted explicitly.
                    foreach ($existing as $staleRefUid) {
                        $payload->addCmdMap('sys_file_reference', (string)$staleRefUid, 'delete', 1);
                    }
                }
            }
        }
    }

    /** Reusing the stored uid keeps a re-import from stacking a second row. */
    protected function stageFileReference(
        DataHandlerPayload $payload,
        string $ownerTable,
        string $ownerKey,
        string $targetField,
        CollectedMedia $media,
        int $pid,
        ?int $existingRefUid = null
    ): void {
        $referenceKey = $existingRefUid !== null
            ? (string)$existingRefUid
            : StringUtility::getUniqueId('NEW');
        $payload->addRow('sys_file_reference', $referenceKey, [
            'pid' => $pid,
            'uid_local' => $media->fileUid,
            'title' => $media->title,
            'description' => $media->description,
        ]);
        $payload->setRelationField($ownerTable, $ownerKey, $targetField, $referenceKey);
    }

    /** Shared by both media shapes; the URL cache is what removes repeat downloads. */
    protected function downloadAndCollect(
        ResolverContext $context,
        Folder $target,
        Folder $staging,
        MediaEntity $mediaEntity,
        string $downloadUrl,
        string $ownerTable,
        string $ownerRemoteId,
        string $ownerKey,
        string $targetField,
    ): void {
        $fileUid = $context->fileUidByDownloadUrl[$downloadUrl] ?? null;

        if ($fileUid === null) {
            if (isset($context->failedReferenceUrls[$downloadUrl])) {
                // Marked from the first attempt's verdict, since this owner
                // never retried. Unclassified = not a media download, so keep.
                if (($context->assetGoneByUrl[$downloadUrl] ?? false) !== true) {
                    $context->mediaFailureByField[$ownerTable . '|' . $ownerKey . '|' . $targetField] = true;
                }

                $this->importLogger->recordSkippedReference(
                    $ownerTable,
                    $ownerRemoteId,
                    $targetField,
                    $downloadUrl,
                    $context->failedReferenceUrls[$downloadUrl]
                );
                return;
            }

            $failureDetail = null;
            $failureStatus = null;
            $file = $this->mediaFileDownloader->download(
                $target,
                $staging,
                $downloadUrl,
                (string)$context->apiKey,
                $context->mediaKeyedHosts,
                $failureDetail,
                $failureStatus,
            );
            if (!$file instanceof File) {
                $assetIsGone = $this->meansAssetIsGone($failureStatus);
                $context->assetGoneByUrl[$downloadUrl] = $assetIsGone;
                if (!$assetIsGone) {
                    $context->mediaFailureByField[$ownerTable . '|' . $ownerKey . '|' . $targetField] = true;
                }

                $reason = $this->downloadFailureReason($failureDetail);
                $context->markReferenceFailed($downloadUrl, $reason);
                $this->importLogger->recordSkippedReference(
                    $ownerTable,
                    $ownerRemoteId,
                    $targetField,
                    $downloadUrl,
                    $reason
                );
                return;
            }

            // Several owners may claim one file; the last title written wins.
            $file->getMetaData()->add(array_filter([
                'title' => $mediaEntity->getOriginalFileName(),
                'description' => $mediaEntity->getDescription(),
                'creator' => $mediaEntity->getAuthor(),
                'copyright' => $mediaEntity->getCopyright(),
            ], static fn (string $value): bool => $value !== ''));

            $fileUid = $file->getUid();
            $context->fileUidByDownloadUrl[$downloadUrl] = $fileUid;
        }

        $context->collectMedia(new CollectedMedia(
            $ownerTable,
            $ownerKey,
            $targetField,
            $fileUid,
            $mediaEntity->getOriginalFileName(),
            $mediaEntity->getDescription(),
        ));
    }

    /**
     * Download inline media and relate it to its owner. Runs where the owner
     * row is already in hand: an inline node carries its own data, so it needs
     * no fetch and must not go through the drain loop.
     */
    protected function importInlineMedia(DataHandlerPayload $payload, ResolverContext $context): void
    {
        if ($context->skipMedia) {
            foreach ($payload->getInlineMedia() as $ownerTable => $rowsByRemoteId) {
                foreach (array_keys($rowsByRemoteId) as $ownerRemoteId) {
                    $payload->clearInlineMedia($ownerTable, (string)$ownerRemoteId);
                }
            }

            return;
        }

        $target = $context->targetFolder;
        $staging = $context->stagingFolder;
        if (!$target instanceof Folder || !$staging instanceof Folder) {
            return;
        }

        foreach ($payload->getInlineMedia() as $ownerTable => $rowsByRemoteId) {
            foreach ($rowsByRemoteId as $ownerRemoteId => $entries) {
                $ownerKey = $context->remoteIdToKey[$ownerRemoteId] ?? null;
                if ($ownerKey === null) {
                    continue;
                }

                foreach ($entries as $entry) {
                    if ($entry['kind'] === 'video') {
                        continue;
                    }

                    $mediaEntity = new MediaEntity();
                    $mediaEntity->configure($entry['node'], $entry['kind'], $context->language);

                    $downloadUrl = $mediaEntity->getUrl();
                    if ($downloadUrl === '') {
                        continue;
                    }

                    // The node's @id is a per-response blank-node label, so the
                    // download URL is the stable identity.
                    $this->downloadAndCollect(
                        $context,
                        $target,
                        $staging,
                        $mediaEntity,
                        $downloadUrl,
                        $ownerTable,
                        (string)$ownerRemoteId,
                        $ownerKey,
                        $this->mediaFieldMap->fieldFor($ownerTable, $entry['kind']),
                    );
                }

                $payload->clearInlineMedia($ownerTable, $ownerRemoteId);
            }
        }
    }

    protected function wireInlineChildrenToParents(
        DataHandlerPayload $payload,
        ResolverContext $context
    ): void {
        foreach (self::INLINE_CHILD_PARENTS as $childTable => $config) {
            // Survivor set the reaping below is judged against.
            $stagedByParent = [];

            foreach ($payload->getDataMap()[$childTable] ?? [] as $childKey => $childRow) {
                $childKey = (string)$childKey;
                $childRemoteId = (string)($childRow['remote_id'] ?? '');
                $parentRemoteId = explode($config['separator'], $childRemoteId, 2)[0];
                // A table holding top-level records as well: those have no parent.
                if ($parentRemoteId === $childRemoteId) {
                    continue;
                }

                $parentKey = $context->remoteIdToKey[$parentRemoteId] ?? null;
                $parentTable = $context->remoteIdToTable[$parentRemoteId] ?? null;
                if ($parentKey === null || $parentTable === null) {
                    continue;
                }

                // One target field, or one chosen by a column on the child row.
                $inlineField = $config['field'] ?? null;
                if ($inlineField === null) {
                    $columnValue = (string)($childRow[$config['column'] ?? ''] ?? '');
                    $inlineField = $config['fieldByValue'][$columnValue] ?? null;
                }

                if ($inlineField === null) {
                    continue;
                }

                $payload->setRelationField($parentTable, $parentKey, $inlineField, $childKey);
                $payload->claimChild($parentTable, $parentRemoteId, $childRemoteId);
                // A root's children are judged once all of it is persisted, by RootReconciliation.
                if (!$payload->isRoot($parentTable, $parentRemoteId)) {
                    $stagedByParent[$parentTable][$parentKey][$childRemoteId] = true;
                }
            }

            $this->reapOrphanedInlineChildren($payload, $childTable, $stagedByParent);
        }
    }

    /**
     * Write a keyed child's uid onto the field its parent carries it in — the
     * reverse of wireInlineChildrenToParents, which lists the child on an
     * inline field of the parent.
     */
    protected function wireChildrenOntoParentFields(
        DataHandlerPayload $payload,
        ResolverContext $context
    ): void {
        foreach (self::PARENT_RELATION_FIELD as $childTable => $byParentTable) {
            foreach ($byParentTable as $parentTable => $field) {
                foreach ($payload->getDataMap()[$parentTable] ?? [] as $parentKey => $parentRow) {
                    $staged = (string)($parentRow[$field] ?? '');
                    if ($staged === '' || $this->isAlreadyRekeyed($staged)) {
                        continue;
                    }

                    $childKey = $context->remoteIdToKey[$staged] ?? '';
                    $payload->setField($parentTable, (string)$parentKey, $field, $childKey);
                }
            }

            if (!isset(self::IDENTITY_COLUMN[$childTable])) {
                continue;
            }

            foreach (array_keys($payload->getDataMap()[$childTable] ?? []) as $childKey) {
                $payload->unsetField($childTable, (string)$childKey, 'remote_id');
            }
        }
    }

    /**
     * Delete stored children the upstream record no longer carries.
     *
     * Judged only for parents whose payload carried children this round: a
     * round staging nothing for a parent says nothing about upstream, and
     * later rounds of the importer loop fill only translation rows.
     *
     * Child nodes ride inside the parent's payload rather than being fetched
     * separately, so within such a round an absent child means upstream
     * dropped it and no technical-failure guard is needed.
     *
     * @param array<string, array<string, array<string, true>>> $stagedByParent parentTable => parentKey => remoteId => true
     */
    protected function reapOrphanedInlineChildren(
        DataHandlerPayload $payload,
        string $childTable,
        array $stagedByParent
    ): void {
        foreach ($stagedByParent as $parentTable => $byParentKey) {
            foreach ($byParentKey as $parentKey => $survivors) {
                $parentKey = (string)$parentKey;
                // A NEW… parent has no stored children to reap.
                if (!MathUtility::canBeInterpretedAsInteger($parentKey)) {
                    continue;
                }

                foreach ($this->findStoredInlineChildren($childTable, $parentTable, (int)$parentKey) as $uid => $remoteId) {
                    if (isset($survivors[$remoteId])) {
                        continue;
                    }

                    $payload->addCmdMap($childTable, (string)$uid, 'delete', 1);
                }
            }
        }
    }

    /**
     * Stored children of one parent row, as uid => remote_id. Translations are
     * excluded: they follow their default-language row and are removed with it.
     *
     * @return array<int, string>
     */
    protected function findStoredInlineChildren(string $childTable, string $parentTable, int $parentUid): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($childTable);
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
        ;
        $queryBuilder->select('uid', 'remote_id')
            ->from($childTable)
            ->where(
                $queryBuilder->expr()->eq('parentid', $queryBuilder->createNamedParameter($parentUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('parenttable', $queryBuilder->createNamedParameter($parentTable))
            )
        ;

        $language = $this->languageCapabilityFor($childTable);
        if ($language !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq(
                $language['languageField'],
                $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
            ));
        }

        $rows = $queryBuilder->executeQuery()->fetchAllAssociative();

        $children = [];
        foreach ($rows as $row) {
            $uid = $row['uid'] ?? null;
            $remoteId = $row['remote_id'] ?? null;
            if (!is_numeric($uid) || !is_string($remoteId)) {
                continue;
            }

            $children[(int)$uid] = $remoteId;
        }

        return $children;
    }

    /**
     * Only "the asset is gone" may cost a stored reference. 401/403 and 429
     * arrive for every asset on a host at once, so treating them as removals
     * would wipe one provider's media on a single fault.
     */
    protected function meansAssetIsGone(?int $failureStatus): bool
    {
        return $this->fetchFailureVerdict->statusMeansGone($failureStatus);
    }

    // Appends only what the downloader could add, so a plain rejection keeps
    // the message it has always had.
    protected function downloadFailureReason(?string $failureDetail): string
    {
        if ($failureDetail === null || $failureDetail === '') {
            return 'Image could not be downloaded.';
        }

        return sprintf('Image could not be downloaded, %s.', $failureDetail);
    }

    /**
     * @param list<string>|list<array{kind: string, id: string}> $references
     */
    protected function shapeAccessibilityBlob(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        string $ownerKey,
        array $references
    ): void {
        foreach ($references as $reference) {
            if (!is_string($reference)) {
                throw new InvalidTransientReferenceException(
                    sprintf(
                        'accessibilitySpecification bucket on %s[%s] must carry string @ids.',
                        $ownerTable,
                        $ownerRemoteId
                    ),
                    1745100006
                );
            }

            if (!$this->isFetchableUrl($reference)) {
                throw new InvalidTransientReferenceException(
                    sprintf(
                        'accessibilitySpecification reference "%s" on %s[%s] is not a fetchable URL.',
                        $reference,
                        $ownerTable,
                        $ownerRemoteId
                    ),
                    1745100007
                );
            }

            try {
                $node = $this->fetchGraphNode($reference, $context, $reference);
            } catch (ResourceNotFoundException) {
                // Upstream removed the spec
                $payload->removeTransient($ownerTable, $ownerRemoteId, 'accessibilitySpecification', $reference);
                continue;
            }

            $entity = new AccessibilitySpecificationEntity();
            $entity->configure($node, $context->language);

            $payload->setField(
                $ownerTable,
                $ownerKey,
                'accessibility_specification',
                json_encode($entity->toArray()) ?: '{}'
            );

            // The blob is built by the resolver (not the parser), so per-
            // language translation rows would otherwise inherit the default-
            // language text. Re-shape per translation language and stage each
            // blob into the translations bucket so drainTranslationsAgainstExistingRows
            // writes them onto the existing translation rows. Only languages
            // the parser already staged a translation for (i.e. the source
            // graph carries text in that language) get a blob — otherwise we'd
            // create an empty translation row for site languages the upstream
            // doesn't cover.
            $existingTranslations = $payload->getTranslations()[$ownerTable][$ownerRemoteId] ?? [];
            foreach ($context->translationLanguages as $languageCode => $sysLanguageUid) {
                if (!isset($existingTranslations[$sysLanguageUid])) {
                    continue;
                }

                $translatedEntity = new AccessibilitySpecificationEntity();
                $translatedEntity->configure($node, $languageCode);
                $payload->addTranslationField(
                    $ownerTable,
                    $ownerRemoteId,
                    $sysLanguageUid,
                    'accessibility_specification',
                    json_encode($translatedEntity->toArray()) ?: '{}'
                );
            }

            $payload->removeTransient($ownerTable, $ownerRemoteId, 'accessibilitySpecification', $reference);
        }
    }

    /**
     * On a sync channel run the channel is asked first: its node carries the
     * private image the resource host withholds. The reference URL stays the
     * identity either way; only the source of the payload changes.
     *
     * @return array<mixed>
     */
    protected function fetchReference(string $reference, ResolverContext $context): array
    {
        $channelUrl = $context->channelRecordUrlFor($reference);
        if ($channelUrl !== null) {
            if (!array_key_exists($reference, $context->channelResponseByReference)) {
                try {
                    $context->channelResponseByReference[$reference] = $this->fetchData->jsonLDFromUrl($channelUrl, $context->apiKey);
                } catch (ResourceNotFoundException) {
                    // Not in the channel: the expected answer for most references, so not logged.
                    $context->channelResponseByReference[$reference] = null;
                }
            }

            if ($context->channelResponseByReference[$reference] !== null) {
                return $context->channelResponseByReference[$reference];
            }
        }

        return $this->fetchData->jsonLDFromUrl($reference, $context->apiKey);
    }

    /**
     * Fetch a single JSON-LD resource and return the node whose @id matches.
     * Falls back to the first graph node for resources that publish a single
     * anonymous node. Throws if nothing matches so a broken upstream response
     * surfaces loudly instead of silently writing empty values into the field.
     *
     * @return array<string, mixed>
     */
    protected function fetchGraphNode(string $url, ResolverContext $context, string $expectedId): array
    {
        $response = $this->fetchReference($url, $context);
        $graph = $response['@graph'] ?? [];
        if (!is_array($graph)) {
            $graph = [];
        }

        $fallback = null;
        foreach ($graph as $node) {
            if (!is_array($node)) {
                continue;
            }

            /** @var array<string, mixed> $node */
            if (($node['@id'] ?? null) === $expectedId) {
                return $node;
            }

            $fallback ??= $node;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        throw new MalformedGraphException(
            sprintf('Fetched graph for "%s" is empty or malformed.', $url),
            1745100003
        );
    }

    /**
     * @return array<int, int> uid_local => sys_file_reference.uid
     */
    protected function findExistingReferences(
        string $ownerTable,
        int $ownerUid,
        string $ownerField
    ): array {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_reference');
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
        ;
        $rows = $queryBuilder->select('uid', 'uid_local')
            ->from('sys_file_reference')
            ->where(
                $queryBuilder->expr()->eq(
                    'tablenames',
                    $queryBuilder->createNamedParameter($ownerTable)
                ),
                $queryBuilder->expr()->eq(
                    'fieldname',
                    $queryBuilder->createNamedParameter($ownerField)
                ),
                $queryBuilder->expr()->eq(
                    'uid_foreign',
                    $queryBuilder->createNamedParameter($ownerUid, Connection::PARAM_INT)
                ),
                $queryBuilder->expr()->eq(
                    'sys_language_uid',
                    $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
                )
            )
            ->executeQuery()
            ->fetchAllAssociative()
        ;

        $byFile = [];
        foreach ($rows as $row) {
            $byFile[(int)(is_numeric($row['uid_local']) ? $row['uid_local'] : 0)]
                = (int)(is_numeric($row['uid']) ? $row['uid'] : 0);
        }

        return $byFile;
    }

    /**
     * Locate an already-imported record for a reference by probing the
     * bucket's target tables in map order, taking the first hit — remote_id is
     * unique per record, so one hit settles the question and the order only
     * decides how many queries run before it. Most buckets have one table.
     *
     * @param list<int> $sitePageIds
     *
     * @return array{0: string, 1: int} table the record was found in, and its
     *         uid; uid 0 means no table holds it
     */
    protected function findExistingRecord(
        string $bucket,
        string $reference,
        array $sitePageIds
    ): array {
        foreach (array_keys(self::BUCKET_MAP[$bucket] ?? []) as $candidate) {
            $uid = $this->findUidByRemoteId($candidate, $reference, $sitePageIds);
            if ($uid > 0) {
                return [$candidate, $uid];
            }
        }

        return [$this->defaultTableFor($bucket), 0];
    }

    /**
     * Like findUidByRemoteId, but matching whichever column identifies the
     * table. Most tables are keyed by `remote_id`; IDENTITY_COLUMN names the
     * exceptions.
     *
     * @param list<int> $sitePageIds
     */
    protected function findUidByIdentity(string $table, string $identity, array $sitePageIds): int
    {
        if ($identity === '' && in_array($table, self::IDENTITY_REQUIRED_TABLES, true)) {
            return 0;
        }

        return $this->findUidByColumn(
            $table,
            self::IDENTITY_COLUMN[$table] ?? 'remote_id',
            $identity,
            $sitePageIds
        );
    }

    /**
     * Look up the default-language row for a given remote_id, within the
     * importing site.
     *
     * @param list<int> $sitePageIds Pages of the importing site; empty means
     *        no scope is known and the match stays instance-wide.
     */
    protected function findUidByRemoteId(string $table, string $remoteId, array $sitePageIds): int
    {
        return $this->findUidByColumn($table, 'remote_id', $remoteId, $sitePageIds);
    }

    /**
     * @param list<int> $sitePageIds
     * @param array<string, string> $alsoMatching column => value
     */
    protected function findUidByColumn(
        string $table,
        string $column,
        string $value,
        array $sitePageIds,
        array $alsoMatching = []
    ): int {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
        ;
        $queryBuilder->select('uid')
            ->from($table)
            ->where($queryBuilder->expr()->eq(
                $column,
                $queryBuilder->createNamedParameter($value)
            ))
        ;
        foreach ($alsoMatching as $matchColumn => $matchValue) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq(
                $matchColumn,
                $queryBuilder->createNamedParameter($matchValue)
            ));
        }

        // A record of another site is not ours to read or update; treated as
        // absent so the import creates its own within its own site. Empty
        // means no scope is known (a context built outside the Importer), and
        // the lookup stays instance-wide as it was before scoping.
        if ($sitePageIds !== []) {
            $queryBuilder->andWhere($queryBuilder->expr()->in(
                'pid',
                $queryBuilder->createNamedParameter($sitePageIds, ArrayParameterType::INTEGER)
            ));
        }

        $language = $this->languageCapabilityFor($table);
        if ($language !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq(
                $language['languageField'],
                $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
            ));
        }

        $result = $queryBuilder->executeQuery()->fetchOne();
        return is_numeric($result) ? (int)$result : 0;
    }

    protected function tableHasField(string $table, string $field): bool
    {
        if (!$this->tcaSchemaFactory->has($table)) {
            return false;
        }

        return $this->tcaSchemaFactory->get($table)->hasField($field);
    }

    /**
     * `localize` copies the default row's slug into the translation. Sent
     * empty with the first write of the translated fields, DataHandler
     * generates it from the translated title instead. Existing translations
     * never get this, so their slugs stay stable across re-imports.
     *
     * @return array<string, string>
     */
    protected function emptySlugFields(string $table): array
    {
        if (!$this->tcaSchemaFactory->has($table)) {
            return [];
        }

        $fields = [];
        foreach ($this->tcaSchemaFactory->get($table)->getFieldsOfType(TableColumnType::SLUG) as $field) {
            $fields[$field->getName()] = '';
        }

        return $fields;
    }

    /**
     * @return array{languageField: string, parent: string}|null
     */
    protected function languageCapabilityFor(string $table): ?array
    {
        if (!$this->tcaSchemaFactory->has($table)) {
            return null;
        }

        $schema = $this->tcaSchemaFactory->get($table);
        if (!$schema->hasCapability(TcaSchemaCapability::Language)) {
            return null;
        }

        $capability = $schema->getCapability(TcaSchemaCapability::Language);
        return [
            'languageField' => $capability->getLanguageField()->getName(),
            'parent' => $capability->getTranslationOriginPointerField()->getName(),
        ];
    }
}
