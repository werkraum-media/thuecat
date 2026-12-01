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

namespace WerkraumMedia\ThueCat\Import\Parser\Entity;

use WerkraumMedia\ThueCat\Import\Parser\Entity\Category\SysCategoryMapper;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\CurieExpander;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\FreeTextKeyword;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\KeywordReader;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\LocalisedValueReader;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\QuantityNormaliser;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;

abstract class AbstractEntity implements EntityInterface
{
    protected int $priority = 10;

    /**
     * Image fields keyed by source slot. Empty means no media; entities that
     * import media name their own — inheriting another table's columns would
     * be silently wrong. A constant, not a property: it is a class-level fact
     * and stays out of get_object_vars().
     *
     * @var array<string, string>
     */
    public const MEDIA_FIELDS = [];

    /** Transient bucket carrying keyword URIs the resolver must fetch. */
    public const KEYWORD_BUCKET = 'keywords';

    /**
     * Category relations wired by the resolver; not DB columns.
     *
     * @var list<array{field: string, remoteId: string, title: string}>
     */
    protected array $_categories = [];

    /**
     * Feeds the import report; not DB columns.
     *
     * @var list<array{kind: string, sourcePrefix: string, matched: array<string, string>, unmatched: list<string>}>
     */
    protected array $_matchReports = [];

    /**
     * Media supplied inline rather than by reference. Not a transient: these
     * need no fetch, so they are consumed where the owner row is already in
     * hand instead of through the drain loop.
     *
     * @var list<array{kind: string, node: array<string, mixed>}>
     */
    protected array $_inlineMedia = [];

    /**
     * Enum values to relate as vocabulary terms, in upstream order; not DB columns.
     *
     * @var list<array{property: string, value: string, reference: bool, field?: string}>
     */
    protected array $_terms = [];

    /**
     * Per-record side channel for unresolved references (e.g. schema:containedInPlace).
     *
     * The parser cannot decide the target table for a bare {"@id": "…"} stub — the
     * JSON-LD node only holds the id, not the type. The resolver runs post-parse,
     * looks each id up via API + DB cache, and writes the real relation field on
     * this record. Keeping the bucket on the entity guarantees it stays bound to
     * its owning (table, remote_id) pair even when an import contains many records
     * that share similar raw refs.
     *
     * Keys match the JSON-LD field name with the schema:/thuecat: prefix stripped.
     *
     * Most buckets are plain lists of @id strings. The `media` bucket is a
     * `list<array{kind, id}>` because the resolver needs to know whether a
     * ref came from schema:photo (mainImage:true), schema:image, or
     * schema:video to shape the output correctly. The `keywords` bucket
     * likewise carries the usage type a term was referenced with, plus a title
     * for entries that need no fetch.
     *
     * @var array<string, list<string>|list<array{kind: string, id: string}>|list<array{id: string, title?: string, usageType: string|null, field: string}>>
     */
    protected array $transients = [];

    /**
     * Translated scalar values for fields that carry an `@language: <code>`
     * entry in the JSON-LD. Keyed by sys_language_uid → field → translated
     * string. The parser hands the entity a `[code => sysLanguageUid]` map
     * during parse() and recordTranslation() fills this bucket.
     *
     *
     * @var array<int, array<string, string>>
     */
    protected array $translations = [];

    /**
     * Inline child entities manufactured during parse().
     *
     * @var list<EntityInterface>
     */
    protected array $children = [];

    /**
     * Declared property defaults, captured before the first record.
     *
     * @var array<string, mixed>
     */
    protected array $_pristineState = [];

    /**
     * Restore every property to its declared default.
     *
     * Entities are shared instances and writers return early when a record
     * declares nothing, so a record silent about a value would keep its
     * predecessor's. Read off the class, not a maintained list — a property
     * added later is covered without being registered anywhere.
     */
    public function resetPerRecordState(): void
    {
        if ($this->_pristineState === []) {
            /** @var array<string, mixed> $defaults */
            $defaults = get_class_vars(static::class);
            unset($defaults['_pristineState']);
            $this->_pristineState = $defaults;
        }

        foreach ($this->_pristineState as $name => $default) {
            $this->{$name} = $default;
        }
    }

    public function getRemoteId(array $node): string
    {
        return (string)$node['@id'];
    }

    /** Stateless, so instantiated per call like the other Support collaborators. */
    protected function extractValue(mixed $value, string $language): string
    {
        return new LocalisedValueReader()->read($value, $language);
    }

    /**
     * A description as HTML, for a richtext field. It arrives as a plain literal beside a thuecat:Html entry,
     * or as a schema:TextObject carrying tourism:html and schema:text. Where no HTML exists the plain text is
     * better than an empty field, but it is escaped so it stays text.
     */
    protected function extractDescription(mixed $value, string $language): string
    {
        if (!is_array($value)) {
            return '';
        }

        $html = '';
        $plain = '';
        foreach (array_is_list($value) ? $value : [$value] as $item) {
            if (!is_array($item)) {
                continue;
            }

            $types = (array)($item['@type'] ?? []);
            if (in_array('thuecat:Html', $types, true)) {
                $html = $html !== '' ? $html : $this->extractValue($item['schema:value'] ?? null, $language);
            } elseif (in_array('schema:TextObject', $types, true)) {
                $html = $html !== '' ? $html : $this->extractValue($item['tourism:html'] ?? null, $language);
                $plain = $plain !== '' ? $plain : $this->extractValue($item['schema:text'] ?? null, $language);
            } else {
                $plain = $plain !== '' ? $plain : $this->extractValue($item, $language);
            }
        }

        return $html !== '' ? $html : htmlspecialchars($plain);
    }

    /**
     * Strip the thuecat:/schema: namespace prefix from an enum @value.
     *
     * ThueCat publishes enum members as namespaced URIs (e.g. "thuecat:GothicArt").
     * The DB stores the bare member name for display/query, so we drop the prefix.
     */
    protected function stripNamespacePrefix(string $value): string
    {
        $colon = strpos($value, ':');
        return $colon === false ? $value : substr($value, $colon + 1);
    }

    /**
     * Normalise a single or multi-valued JSON-LD field into a flat list of
     * stripped member names. Accepts the three JSON-LD shapes — single typed
     * {@value}, bare string, or list of either.
     *
     * Language-aware: when an item carries an `@language` tag, only entries
     * matching $language are kept. Items without `@language` (the typical
     * shape for thuecat: namespaced URI values) are accepted regardless so
     * the same set lands in every per-language pass. Callers that want the
     * default-language pass should pass the site's default language code.
     *
     * @return list<string>
     */
    protected function extractConcatenatedMembers(mixed $value, string $language): array
    {
        if (in_array($value, [null, '', []], true)) {
            return [];
        }

        $items = is_array($value) && array_is_list($value) ? $value : [$value];
        $names = [];
        foreach ($items as $item) {
            // A non-matching @language is skipped; untagged items are accepted
            // into every language's pass.
            if (is_array($item) && isset($item['@language']) && $item['@language'] !== $language) {
                continue;
            }

            $raw = $this->extractValue($item, $language);
            if ($raw === '') {
                continue;
            }

            $names[] = $this->stripNamespacePrefix($raw);
        }

        return $names;
    }

    /**
     * Comma-joined variant of extractConcatenatedMembers — the canonical
     * shape stored in scalar columns that hold multi-valued URI lists
     * (slogan, sanitation, paymentAccepted, …). Treated identically to a
     * localised string: callers extract once per language and either feed
     * the default-language value into the row or recordTranslation() it
     * onto a per-language entry.
     */
    protected function extractConcatenatedString(mixed $value, string $language): string
    {
        return implode(',', $this->extractConcatenatedMembers($value, $language));
    }

    /**
     * Record a raw JSON-LD relation value for the resolver.
     *
     * Accepts the three shapes JSON-LD emits — a single {"@id": "…"} object, a
     * bare string id, or a list of either — and stores a plain list of @id
     * strings. A null / empty / all-blank input is ignored so the transient map
     * stays truthy-only and easy for the resolver to iterate.
     *
     * $key must be the JSON-LD field name with the schema:/thuecat: prefix
     * stripped (e.g. 'containedInPlace', not 'schema:containedInPlace').
     *
     * Overwrites on repeat calls with the same key. The media bucket carries
     * per-slot kind info so it uses recordMediaTransient() instead.
     */
    protected function recordTransient(string $key, mixed $value): void
    {
        $ids = $this->collectIds($value);
        if ($ids === []) {
            return;
        }

        $this->transients[$key] = $ids;
    }

    /**
     * Record a single translated field value into the entity's translations
     * bucket, keyed by sys_language_uid → field name.
     *
     * Empty strings are dropped — they mean the JSON-LD has no `@language`
     * entry for the requested locale, so there is no translation to store.
     * That keeps the bucket presence-based: only fields that actually carry
     * a translation appear, mirroring how toArray's array_filter drops blank
     * default-language columns.
     */
    protected function recordTranslation(string $fieldName, string $value, int $sysLanguageUid): void
    {
        if ($value === '') {
            return;
        }

        $this->translations[$sysLanguageUid][$fieldName] = $value;
    }

    /**
     * Build the `media` bucket by pairing schema:photo / schema:image /
     * schema:video refs with a `kind` tag the resolver uses to set
     * mainImage + type on the shaped JSON output. Emits photo refs first,
     * then image, then video — mirrors the legacy ordering where the
     * schema:photo ref becomes the mainImage entry at index 0.
     *
     * Duplicates across slots are kept: the same dms_* may legitimately
     * appear as both schema:photo AND schema:image on the source, and
     * the legacy output preserved both entries.
     */
    protected function recordMediaTransient(mixed $photo, mixed $image, mixed $video): void
    {
        $entries = [];
        $inline = [];
        foreach ([['photo', $photo], ['image', $image], ['video', $video]] as [$kind, $value]) {
            foreach ($this->splitMediaByShape($value) as $node) {
                $inline[] = ['kind' => $kind, 'node' => $node];
            }

            foreach ($this->collectIds($this->bareReferencesOnly($value)) as $id) {
                $entries[] = ['kind' => $kind, 'id' => $id];
            }
        }

        if ($inline !== []) {
            $this->_inlineMedia = $inline;
        }

        if ($entries === []) {
            return;
        }

        $this->transients['media'] = $entries;
    }

    /**
     * Media of one further kind, added to what recordMediaTransient() staged. The kind needs a field in
     * MEDIA_FIELDS, or the resolver has nowhere to relate it.
     */
    protected function recordMediaOfKind(string $kind, mixed $value): void
    {
        foreach ($this->splitMediaByShape($value) as $node) {
            $this->_inlineMedia[] = ['kind' => $kind, 'node' => $node];
        }

        $references = $this->collectIds($this->bareReferencesOnly($value));
        if ($references === []) {
            return;
        }

        $entries = $this->transients['media'] ?? [];
        foreach ($references as $id) {
            $entries[] = ['kind' => $kind, 'id' => $id];
        }

        $this->transients['media'] = $entries;
    }

    /**
     * Media nodes that carry their own data rather than only pointing at a
     * separately addressable resource. They need no fetch, so they must not be
     * staged as a transient — and their `@id` is a per-response blank-node
     * label, which collectIds() must not treat as a reference.
     *
     * Judged on shape, not on the `@id` looking like a blank node: a reference
     * is a node with nothing in it but its identity.
     *
     * @return list<array<string, mixed>>
     */
    protected function splitMediaByShape(mixed $value): array
    {
        if (in_array($value, [null, '', []], true)) {
            return [];
        }

        $items = is_array($value) && array_is_list($value) ? $value : [$value];

        $inline = [];
        foreach ($items as $item) {
            if (!is_array($item) || $this->isBareReference($item)) {
                continue;
            }

            /** @var array<string, mixed> $item */
            $inline[] = $item;
        }

        return $inline;
    }

    /**
     * @param array<mixed> $node
     */
    protected function isBareReference(array $node): bool
    {
        return array_keys($node) === ['@id'];
    }

    /**
     * Counterpart to splitMediaByShape(): the entries that ARE references, so
     * collectIds() sees only what it can resolve.
     *
     * @return list<array<string, mixed>>
     */
    protected function bareReferencesOnly(mixed $value): array
    {
        if (in_array($value, [null, '', []], true)) {
            return [];
        }

        $items = is_array($value) && array_is_list($value) ? $value : [$value];

        $references = [];
        foreach ($items as $item) {
            if (is_array($item) && $this->isBareReference($item)) {
                /** @var array<string, mixed> $item */
                $references[] = $item;
            }
        }

        return $references;
    }

    /**
     * Flatten a single {"@id": "…"} node, a bare id string, or a list of either
     * into a plain list of id strings. Shared building block for
     * recordTransient and for owners that need to pre-aggregate ids from
     * several JSON-LD slots into a single transient bucket.
     *
     * @return list<string>
     */
    protected function collectIds(mixed $value): array
    {
        if (in_array($value, [null, '', []], true)) {
            return [];
        }

        $items = is_array($value) && array_is_list($value) ? $value : [$value];
        $ids = [];
        foreach ($items as $item) {
            $id = is_array($item) ? ($item['@id'] ?? '') : (string)$item;
            if ($id === '') {
                continue;
            }

            $ids[] = (string)$id;
        }

        return $ids;
    }

    /**
     * @return array<string, list<string>|list<array{kind: string, id: string}>|list<array{id: string, title?: string, usageType: string|null, field: string}>>
     */
    public function getTransients(): array
    {
        return $this->transients;
    }

    /** @return list<array{kind: string, node: array<string, mixed>}> */
    public function getInlineMedia(): array
    {
        return $this->_inlineMedia;
    }

    public function getMediaFieldFor(string $kind): string
    {
        return static::MEDIA_FIELDS[$kind] ?? '';
    }

    public function getKeywordField(): string
    {
        return static::KEYWORD_FIELD;
    }

    /** @return array<int, array<string, string>> */
    public function getTranslations(): array
    {
        return $this->translations;
    }

    /** @return array<string, string|int|float> */
    public function toArray(): array
    {
        $array = get_object_vars($this);
        // Framework metadata, not DB columns. Underscore-prefixed properties
        // are per-parse side output and never columns.
        unset(
            $array['transients'],
            $array['priority'],
            $array['translations'],
            $array['children'],
        );
        foreach (array_keys($array) as $name) {
            if (str_starts_with($name, '_')) {
                unset($array[$name]);
            }
        }

        /** @var array<string, string|int|float> $filtered */
        $filtered = array_filter($array);
        return $filtered;
    }

    /** @return list<array{property: string, value: string, reference: bool, field?: string}> */
    public function getTerms(): array
    {
        return $this->_terms;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    /**
     * Default: no children. Subclasses that synthesize inline 1:n side rows
     * (e.g. EventEntity → DateEntity per occurrence) override this and return
     * a freshly built list of EntityInterface instances.
     *
     * @return list<EntityInterface>
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    /** @return list<array{field: string, remoteId: string, title: string}> */
    public function getCategories(): array
    {
        return $this->_categories;
    }

    /**
     * Free text resolves here and now; referenced terms and ontology CURIEs go
     * into the transient bucket for the resolver to fetch. Each entry carries the
     * entity's own target field, since the resolver sees only the payload.
     *
     * @param array<string, mixed> $node
     */
    protected function recordKeywords(array $node): void
    {
        $references = [];

        foreach (new KeywordReader()->read($node) as $entry) {
            // Free text needs no fetch, but still rides the bucket: the
            // resolver never sees entity objects, only the payload.
            if ($entry->shape === KeywordEntry::SHAPE_FREE_TEXT) {
                $references[] = [
                    'id' => FreeTextKeyword::remoteId($entry->value),
                    'title' => FreeTextKeyword::title($entry->value),
                    'usageType' => null,
                    'field' => $this->getKeywordField(),
                ];
                continue;
            }

            $uri = $entry->shape === KeywordEntry::SHAPE_ONTOLOGY
                ? new CurieExpander()->expand($entry->value)
                : $entry->value;
            if ($uri === null) {
                continue;
            }

            // Like the media bucket, entries are arrays: the usage type travels
            // with its reference, because the fetched term cannot say which of
            // its enums a given usage meant.
            $references[] = [
                'id' => $uri,
                'usageType' => $entry->usageType,
                'field' => $this->getKeywordField(),
            ];
        }

        if ($references !== []) {
            $this->transients[self::KEYWORD_BUCKET] = $references;
        }
    }

    /** @return list<array{kind: string, sourcePrefix: string, matched: array<string, string>, unmatched: list<string>}> */
    public function getMatchReports(): array
    {
        return $this->_matchReports;
    }

    /**
     * Derive category relations + a match report from the node's @type list.
     * Prefixed remote_ids keep values from different sources from colliding.
     * Each entry carries its destination field (the mapper's kind) so the
     * resolver stays generic over which relation column it writes.
     *
     * @param array<string, mixed> $node
     */
    protected function applyCategoryMapper(SysCategoryMapper $mapper, array $node): void
    {
        $types = $node['@type'] ?? [];
        $types = is_array($types) ? array_values(array_filter($types, is_string(...))) : [];

        $this->_categories = array_map(
            static fn (array $category): array => [
                'field' => $mapper->kind(),
                'remoteId' => $mapper->prefixed($category['remoteId']),
                'title' => $category['title'],
            ],
            $mapper->categoriesFor($types)
        );

        $report = $mapper->reportMatchStatus($types);
        $this->_matchReports = [
            [
                'kind' => $mapper->kind(),
                'sourcePrefix' => $mapper->sourcePrefix(),
                'matched' => $report['matched'],
                'unmatched' => $report['unmatched'],
            ],
        ];
    }

    /**
     * Manufacture one AddressEntity child per schema:address node
     *
     * @param array<string, mixed> $node                 owning JSON-LD node
     * @param array<string, int>   $translationLanguages code => sys_language_uid
     */
    protected function buildAddress(array $node, string $remoteId, string $language, array $translationLanguages = []): void
    {
        $value = $node['schema:address'] ?? null;
        if (!is_array($value) || $value === []) {
            return;
        }

        $addressNodes = array_is_list($value) ? $value : [$value];

        // One geo node describes the record's location, so it can only belong
        // to the first address.
        $geo = $node['schema:geo'] ?? [];
        /** @var array<string, mixed> $geo JSON-LD nodes are string-keyed. */
        $geo = is_array($geo) ? $geo : [];

        $ordinal = 0;
        foreach ($addressNodes as $addressNode) {
            if (!is_array($addressNode) || $addressNode === []) {
                continue;
            }

            /** @var array<string, mixed> $addressNode JSON-LD nodes are string-keyed. */
            $child = new AddressEntity();
            $child->configure($addressNode, $language, $ordinal === 0 ? $geo : [], $remoteId, $ordinal);

            foreach ($translationLanguages as $code => $sysLanguageUid) {
                $child->configureTranslation($addressNode, $code, $sysLanguageUid);
            }

            $this->children[] = $child;
            $ordinal++;
        }
    }

    /**
     * Manufacture one OpeningHourSpecificationEntity child per
     * schema:OpeningHoursSpecification node
     *
     * @param array<string, mixed> $node owning JSON-LD node
     */
    protected function buildOpeningHourSpecifications(array $node, string $remoteId): void
    {
        $this->collectOpeningHourSpecifications(
            $node['schema:openingHoursSpecification'] ?? null,
            $remoteId,
            OpeningHourSpecificationEntity::TYPE_REGULAR
        );
        $this->collectOpeningHourSpecifications(
            $node['schema:specialOpeningHoursSpecification'] ?? null,
            $remoteId,
            OpeningHourSpecificationEntity::TYPE_SPECIAL
        );
    }

    protected function collectOpeningHourSpecifications(mixed $value, string $remoteId, string $specificationType): void
    {
        if (!is_array($value)) {
            return;
        }

        $items = array_is_list($value) ? $value : [$value];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            /** @var array<string, mixed> $item JSON-LD nodes are string-keyed. */
            $days = $this->extractDaysOfWeek($item['schema:dayOfWeek'] ?? null);
            foreach ($days === [] ? [''] : $days as $day) {
                $child = new OpeningHourSpecificationEntity();
                $child->configure($remoteId, $specificationType, $day, $item);
                $this->children[] = $child;
            }
        }
    }

    /**
     * schema:dayOfWeek is a single typed @value object or a list of them. Returns
     * the bare day names, e.g. ["Monday"].
     *
     * @return list<string>
     */
    protected function extractDaysOfWeek(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $items = array_is_list($value) ? $value : [$value];
        $days = [];
        foreach ($items as $item) {
            $raw = is_array($item) && is_string($item['@value'] ?? null) ? $item['@value'] : '';
            if ($raw === '') {
                continue;
            }

            $days[] = $this->stripNamespacePrefix($raw);
        }

        return $days;
    }

    /**
     * One child per inline node of each property, numbered per property. A bare reference names a record of its
     * own, never a child. The parser adds one level of children, so a child's own children are handed on.
     *
     * @param array<string, mixed> $node
     * @param array<string, class-string<AbstractPlaceChildEntity>> $childClasses property => child class
     * @param array<string, int> $translationLanguages
     */
    protected function buildInlineChildren(array $node, string $remoteId, array $childClasses, string $language, array $translationLanguages): void
    {
        foreach ($childClasses as $property => $childClass) {
            $ordinal = 0;
            foreach ($this->nodesOf($node[$property] ?? null) as $childNode) {
                if ($this->isBareReference($childNode)) {
                    continue;
                }

                $child = new $childClass();
                $child->configure($childNode, $language, $translationLanguages, $remoteId, $ordinal++);
                $this->children[] = $child;
                array_push($this->children, ...$child->getChildren());
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function nodesOf(mixed $value): array
    {
        if (!is_array($value) || $value === []) {
            return [];
        }

        $nodes = [];
        foreach (array_is_list($value) ? $value : [$value] as $node) {
            if (is_array($node)) {
                /** @var array<string, mixed> $node */
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    protected function reportUnmatched(ParserContext $parserContext, string $remoteId, string $property, string $value): void
    {
        $parserContext->unmatchedValues[] = [
            'table' => static::TABLE,
            'remoteId' => $remoteId,
            'property' => $property,
            'value' => $value,
        ];
    }

    /**
     * @param array<string, mixed> $node
     */
    protected function normalisedQuantity(array $node, string $remoteId, string $property, ParserContext $parserContext): int
    {
        $quantity = $this->nodesOf($node[$property] ?? null)[0] ?? null;
        if ($quantity === null) {
            return 0;
        }

        $normaliser = new QuantityNormaliser();
        $value = $normaliser->normalise($quantity);
        if ($value === null) {
            $this->reportUnmatched($parserContext, $remoteId, $property, $normaliser->unitOf($quantity));
            return 0;
        }

        return (int)round($value);
    }

    /**
     * URLs keep their colon, which the enum lists strip as a namespace prefix.
     *
     * @return list<string>
     */
    protected function extractUrls(mixed $value, string $language): array
    {
        if (in_array($value, [null, '', []], true)) {
            return [];
        }

        $items = is_array($value) && array_is_list($value) ? $value : [$value];

        return array_values(array_filter(array_map(
            fn (mixed $item): string => $this->extractValue($item, $language),
            $items
        )));
    }

    abstract public function handlesTypes(): array;
}
