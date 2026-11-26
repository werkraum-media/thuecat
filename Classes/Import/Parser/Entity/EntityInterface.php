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

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;
use WerkraumMedia\ThueCat\Import\Reconciliation\FieldMechanism;

// Entities are constructed via the ServiceLocator, which cannot supply the node.
// Data extraction therefore happens post-construction through configure().
#[AutoconfigureTag('import.entity')]
interface EntityInterface
{
    /**
     * DB table this entity writes into. A constant, not a property: it is a
     * class-level fact, so callers need no instance and it stays out of
     * get_object_vars().
     */
    /** @var non-empty-string|'' */
    public const TABLE = '';

    /**
     * Relation column keywords occupy on this entity's table.
     *
     * @var non-empty-string
     */
    public const KEYWORD_FIELD = 'keywords';

    /**
     * Fields the import owns on a root of this kind, with how one upstream no longer supplies is removed. Empty means
     * the kind is not reconciled. Each kind names its own: inheriting another table's fields would be silently wrong.
     *
     * @var array<string, FieldMechanism>
     */
    public const RECONCILED_FIELDS = [];

    /**
     * @param array<string, int> $translationLanguages Two-letter language
     *        code → target sys_language_uid. The default-language row goes
     *        into the entity's data; for each entry here, fields whose
     *        JSON-LD source carries a matching `@language` tag are recorded
     *        into the translations bucket via recordTranslation().
     */
    public function parse(array $node, string $language, ParserContext $parserContext, array $translationLanguages): void;

    /**
     * Drop the previous record's values. Instances are shared, so the parser
     * calls this before each parse().
     */
    public function resetPerRecordState(): void;

    public function getRemoteId(array $node): string;

    /** @return array<string, string|int|float> */
    public function toArray(): array;

    /**
     * Unresolved references captured during configure() for the resolver to
     * swap into real relation fields post-parse. Keyed by JSON-LD field name
     * with the schema:/thuecat: prefix stripped.
     *
     * Most buckets carry list<string> (ref→uid lookups). Two carry arrays so
     * the resolver keeps per-entry context the id alone cannot express: `media`
     * tags each ref with its source slot, and `keywords` carries the usage type
     * a term was referenced with, plus a title for entries needing no fetch.
     *
     * @return array<string, list<string>|list<array{kind: string, id: string}>|list<array{id: string, title?: string, usageType: string|null, field: string}>>
     */
    public function getTransients(): array;

    /**
     * Field an imported image occupies on this entity's table, given the
     * source slot it came from. Empty when the entity stores no media.
     */
    public function getMediaFieldFor(string $kind): string;

    /**
     * Media supplied inline rather than by reference. Carries its own data, so
     * it is consumed without a fetch and never enters the transient buckets.
     *
     * @return list<array{kind: string, node: array<string, mixed>}>
     */
    public function getInlineMedia(): array;

    /**
     * Translated scalar values gathered during parse(), keyed by
     * sys_language_uid → field → translated string. Only fields whose
     * JSON-LD source actually carries a matching `@language` entry are
     * recorded; empty extractions are dropped.
     *
     * @return array<int, array<string, string>>
     */
    public function getTranslations(): array;

    /**
     * Enum values the resolver relates as vocabulary terms, each with the property it was delivered under, in upstream
     * order. A reference names a resource the resolver fetches for the term's title. Default: none.
     *
     * @return list<array{property: string, value: string, reference: bool, field?: string}>
     */
    public function getTerms(): array;

    public function handlesTypes(): array;

    public function getPriority(): int;

    /**
     * Side entities the parent manufactured during parse() — typically inline
     * 1:n children (e.g. Date rows for an Event) that don't have their own
     * JSON-LD nodes in the @graph but still need to flow through the same
     * Resolver/DataHandler pipeline as top-level entities. The Parser flushes
     * each child into the DataHandlerPayload right after the parent.
     *
     * Default: no children. Override in entities that synthesize side rows.
     *
     * @return list<EntityInterface>
     */
    public function getChildren(): array;

    /**
     * Categories the parent derived during parse(), for the resolver to wire.
     * field is the destination relation column; remoteId is prefixed by source
     * field to avoid collisions; title seeds a new category. Default: none.
     *
     * @return list<array{field: string, remoteId: string, title: string}>
     */
    public function getCategories(): array;

    /**
     * Match reports for the import report, one per field ('kind'). Default: none.
     *
     * @return list<array{kind: string, sourcePrefix: string, matched: array<string, string>, unmatched: list<string>}>
     */
    public function getMatchReports(): array;
}
