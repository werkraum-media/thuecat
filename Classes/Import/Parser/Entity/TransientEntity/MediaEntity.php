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

namespace WerkraumMedia\ThueCat\Import\Parser\Entity\TransientEntity;

// Transient: never registered as `import.entity`, never dispatched by the
// Parser. The resolver constructs one per fetched dms_* media node and
// collects toArray() outputs into the owning entity's `media` JSON blob.
//
// Output shape matches the legacy Media frontend model's `data` item shape:
//   {mainImage, type, title, description, url, author, copyrightYear,
//    license: {type, author}}
//
// Author resolution has two sources in JSON-LD:
//   - schema:author as a literal {@value: "Full Name"} → use directly
//   - schema:author as {@id: "…"} pointing at a Person node → resolver must
//     fetch that node and pass the shaped name in via configure()'s
//     $resolvedAuthor argument.
class MediaEntity extends AbstractTransientEntity
{
    protected const int TITLE_BYTES = 255;

    protected bool $mainImage = false;

    protected string $type = 'image';

    protected string $title = '';

    protected string $description = '';

    protected string $url = '';

    protected string $author = '';

    protected int $copyrightYear = 0;

    /** @var array{type: string, author: string} */
    protected array $license = ['type' => '', 'author' => ''];

    /**
     * @param array<string, mixed> $node       the fetched dms_* media node
     * @param string               $kind       'photo' | 'image' | 'video' — drives mainImage + type
     * @param string|null          $resolvedAuthor  pre-shaped author string when schema:author was an @id ref;
     *                                              null when schema:author was a literal string (or absent)
     */
    public function configure(array $node, string $kind, string $language, ?string $resolvedAuthor = null): void
    {
        $this->mainImage = $kind === 'photo';
        $this->type = $kind === 'video' ? 'video' : 'image';

        $this->title = $this->extractValue($node['schema:name'] ?? null, $language);
        $this->description = $this->extractValue($node['schema:description'] ?? null, $language);
        // contentUrl is the asset as delivered, url a rendition of it; the
        // fallback is load-bearing, referenced nodes carry url only.
        $this->url = $this->extractValue($node['schema:contentUrl'] ?? $node['schema:url'] ?? null, $language);
        $this->author = $resolvedAuthor ?? $this->extractAuthorString($node['schema:author'] ?? null, $language);
        $this->copyrightYear = (int)$this->extractValue($node['schema:copyrightYear'] ?? null, $language);
        $this->license = [
            'type' => $this->extractValue($node['schema:license'] ?? null, $language),
            'author' => $this->extractValue($node['thuecat:licenseAuthor'] ?? null, $language),
        ];
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function isMainImage(): bool
    {
        return $this->mainImage;
    }

    /** The FAL title columns are tinytext, which counts bytes; ThueCat sometimes sends a caption as the name. */
    public function getOriginalFileName(): string
    {
        return mb_strcut($this->title, 0, self::TITLE_BYTES, 'UTF-8');
    }

    public function getDescription(): string
    {
        if ($this->description === '' && strlen($this->title) > self::TITLE_BYTES) {
            return $this->title;
        }

        return $this->description;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getCopyright(): string
    {
        $parts = array_filter([
            $this->license['type'],
            $this->license['author'],
            $this->copyrightYear > 0 ? (string)$this->copyrightYear : '',
        ], static fn (string $part): bool => $part !== '');

        return implode(', ', $parts);
    }

    public function toArray(): array
    {
        return [
            'mainImage' => $this->mainImage,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'url' => $this->url,
            'author' => $this->author,
            'copyrightYear' => $this->copyrightYear,
            'license' => $this->license,
        ];
    }

    /**
     * schema:author can be a literal string typed @value. When it's an @id
     * ref instead, the resolver has pre-fetched the Person node and passes
     * the shaped name in through configure(); this helper only handles the
     * literal-string case.
     */
    protected function extractAuthorString(mixed $value, string $language): string
    {
        if (!is_array($value)) {
            return '';
        }

        if (isset($value['@id'])) {
            return '';
        }

        return $this->extractValue($value, $language);
    }

    /**
     * Return the author @id when schema:author is a ref, null otherwise.
     * Call before configure() so the resolver knows whether to fetch a Person
     * node and shape a name.
     *
     * @param array<string, mixed> $node
     */
    public static function authorReference(array $node): ?string
    {
        $author = $node['schema:author'] ?? null;
        if (is_array($author) && isset($author['@id']) && is_scalar($author['@id'])) {
            return (string)$author['@id'];
        }

        return null;
    }

    /**
     * Shape a Person node into "givenName familyName" (German takes language
     * precedence via $language); fall back to schema:name; then to ''.
     *
     * @param array<string, mixed> $personNode
     */
    public static function shapePersonName(array $personNode, string $language): string
    {
        $given = self::pickLocalised($personNode['schema:givenName'] ?? null, $language);
        $family = self::pickLocalised($personNode['schema:familyName'] ?? null, $language);

        $parts = array_filter([$given, $family], static fn (string $part): bool => $part !== '');
        if ($parts !== []) {
            return implode(' ', $parts);
        }

        return self::pickLocalised($personNode['schema:name'] ?? null, $language);
    }

    protected static function pickLocalised(mixed $value, string $language): string
    {
        if (!is_array($value)) {
            return '';
        }

        if (array_is_list($value)) {
            foreach ($value as $item) {
                if (
                    is_array($item)
                    && ($item['@language'] ?? null) === $language
                    && isset($item['@value'])
                    && is_scalar($item['@value'])
                ) {
                    return (string)$item['@value'];
                }
            }

            return '';
        }

        if (
            ($value['@language'] ?? null) === $language
            && isset($value['@value'])
            && is_scalar($value['@value'])
        ) {
            return (string)$value['@value'];
        }

        return '';
    }
}
