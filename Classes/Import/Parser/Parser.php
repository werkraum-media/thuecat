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

namespace WerkraumMedia\ThueCat\Import\Parser;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;
use WerkraumMedia\ThueCat\Import\Parser\Entity\DecliningEntityInterface;
use WerkraumMedia\ThueCat\Import\Parser\Entity\EntityInterface;

#[Autoconfigure(public: true)]
class Parser
{
    protected DataHandlerPayload $dataHandlerPayload;

    protected string $language = 'de';

    /** @var array<string, int> */
    protected array $translationLanguages = [];

    public function __construct(
        // this finds and instantiates all Classes implementing the EntityInterface (which contains the service tag)
        #[AutowireLocator(services: 'import.entity')]
        protected readonly ServiceLocator $entities,
    ) {
    }

    /**
     * @param string $language Site-language tag used to pick the default row for
     *                         multi-locale JSON-LD fields (defaults to German).
     *                         The ImporterCommand will derive this from the
     *                         target folder's site configuration.
     * @param array<string, int> $translationLanguages Map of two-letter
     *        language code → target sys_language_uid for every additional
     *        site language. The Parser forwards this to each entity, which
     *        records translated values into the payload's translations bucket
     *        alongside the default-language row.
     */
    public function parse(array $graph, ParserContext $parserContext, string $language = 'de', array $translationLanguages = []): void
    {
        // Fresh payload per parse() call so repeated imports don't accumulate state.
        $this->dataHandlerPayload = new DataHandlerPayload();
        $this->language = $language;
        $this->translationLanguages = $translationLanguages;

        foreach ($graph as $node) {
            if (!is_array($node)) {
                continue;
            }

            /** @var array<string, mixed> $node A JSON-LD node is an object. */
            $this->parseNode($node, $parserContext);
        }
    }

    public function getDataHandlerPayload(): DataHandlerPayload
    {
        return $this->dataHandlerPayload;
    }

    /**
     * Parse a graph and return its own payload without touching any payload
     * the caller may have built via prior parse() calls. Used by the resolver
     * when a transient reference triggers a follow-up fetch.
     *
     * @param array<string, int> $translationLanguages
     */
    public function parseFresh(array $graph, ParserContext $parserContext, string $language = 'de', array $translationLanguages = []): DataHandlerPayload
    {
        $this->parse($graph, $parserContext, $language, $translationLanguages);
        return $this->dataHandlerPayload;
    }

    /**
     * @param array<string, mixed> $node
     */
    public function parseNode(array $node, ParserContext $parserContext): void
    {
        $entity = $this->resolveEntityClass($node['@type'] ?? []);
        if (!$entity instanceof EntityInterface) {
            return;
        }

        $entity->resetPerRecordState();
        $entity->parse($node, $this->language, $parserContext, $this->translationLanguages);

        $this->dataHandlerPayload->addEntity($entity);

        // Inline side rows the parent manufactured (e.g. per-occurrence Date
        // rows under an Event). They flow through the same payload so the
        // Resolver wires their FK back to the parent via a transient bucket
        // entry on the child pointing at the parent's remote_id.
        foreach ($entity->getChildren() as $child) {
            $this->dataHandlerPayload->addEntity($child);
        }
    }

    /**
     * Based on @type, the correct Entity class for the node is determined and returned.
     */
    protected function resolveEntityClass(mixed $types): ?EntityInterface
    {
        // @todo check the mixed type here. This is always an array of strings if I am not very much mistaken
        $types = is_array($types) ? $types : [];
        if ($types === []) {
            return null;
        }

        // A JSON-LD node usually carries multiple @types (e.g. a TouristAttraction
        // is also Place, Thing, CivicStructure…). Collect every entity that claims
        // any of them, then let priority break ties — more specific entities
        // (TouristInformation, say) win over generic ones.
        $candidates = [];
        foreach ($this->entities as $candidate) {
            if (!$candidate instanceof EntityInterface) {
                continue;
            }

            if ($candidate instanceof DecliningEntityInterface
                && array_filter($types, static fn (mixed $type): bool => in_array($type, $candidate->declinesTypes(), true)) !== []
            ) {
                continue;
            }

            foreach ($types as $type) {
                if (in_array($type, $candidate->handlesTypes(), true)) {
                    $candidates[] = $candidate;
                    break;
                }
            }
        }

        if ($candidates === []) {
            return null;
        }

        usort(
            $candidates,
            static fn (EntityInterface $a, EntityInterface $b): int => $b->getPriority() <=> $a->getPriority()
        );

        return $candidates[0];
    }
}
