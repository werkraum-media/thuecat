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

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\Parser\Entity\TransientEntity;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TransientEntity\MediaEntity;

/** URL shapes from the -oatour fixtures and live cdb data. */
final class MediaEntityTest extends TestCase
{
    #[Test]
    public function prefersTheContentUrlOverTheSizedRendition(): void
    {
        $this->assertSame('http://img.oastatic.com/img/16864060/.jpg', $this->urlOf([
            'schema:url' => $this->value('http://img.oastatic.com/img/1250/625/16864060/.jpg'),
            'schema:contentUrl' => $this->value('http://img.oastatic.com/img/16864060/.jpg'),
        ]));
    }

    // www.kulturcarre.de: the pair differs by format, not size.
    #[Test]
    public function prefersTheContentUrlWhenTheUrlsDifferByFormat(): void
    {
        $this->assertSame('https://www.kulturcarre.de/media/a1b2c3d4e5f6/ansicht.webp', $this->urlOf([
            'schema:url' => $this->value('https://www.kulturcarre.de/media/a1b2c3d4e5f6/ansicht.jpg'),
            'schema:contentUrl' => $this->value('https://www.kulturcarre.de/media/a1b2c3d4e5f6/ansicht.webp'),
        ]));
    }

    // The fallback is load-bearing: this shape occurs upstream.
    #[Test]
    public function fallsBackToTheUrlWhenNoContentUrlIsOffered(): void
    {
        $this->assertSame('http://img.oastatic.com/img/22900410/.jpg', $this->urlOf(['schema:url' => $this->value('http://img.oastatic.com/img/22900410/.jpg')]));
    }

    // Referenced nodes never carry contentUrl (measured 347/347).
    #[Test]
    public function usesTheUrlOfAReferencedMediaResource(): void
    {
        $this->assertSame('https://cms.thuecat.org/o/adaptive-media/image/5099196/Preview-1280x0/image', $this->urlOf([
            'schema:url' => $this->value('https://cms.thuecat.org/o/adaptive-media/image/5099196/Preview-1280x0/image'),
        ]));
    }

    #[Test]
    public function usesTheContentUrlWhenItIsTheOnlyOneOffered(): void
    {
        $this->assertSame('https://cdb.thuecat.org/assets/ttg/m-tdm/original/foo/bar.jpg', $this->urlOf([
            'schema:contentUrl' => $this->value('https://cdb.thuecat.org/assets/ttg/m-tdm/original/foo/bar.jpg'),
        ]));
    }

    #[Test]
    public function hasNoUrlWhenNeitherIsOffered(): void
    {
        $this->assertSame('', $this->urlOf(['schema:name' => $this->localised('Ohne URL')]));
    }

    // sys_file_reference.title and sys_file_metadata.title are tinytext: 255 bytes, not characters.
    #[Test]
    public function cutsATitleLongerThanItsColumnOnAWholeCharacter(): void
    {
        $entity = new MediaEntity();
        $entity->configure(['schema:name' => $this->localised(str_repeat('a', 254) . 'ä und mehr')], 'image', 'de');

        $this->assertSame(str_repeat('a', 254), $entity->getOriginalFileName());
    }

    #[Test]
    public function keepsTheFullCutTitleAsDescriptionWhenThereIsNone(): void
    {
        $title = str_repeat('Am Waldrand bei Craula ', 13);
        $entity = new MediaEntity();
        $entity->configure(['schema:name' => $this->localised($title)], 'image', 'de');

        $this->assertSame($title, $entity->getDescription());
    }

    #[Test]
    public function keepsItsOwnDescriptionWhenTheTitleIsCut(): void
    {
        $entity = new MediaEntity();
        $entity->configure([
            'schema:name' => $this->localised(str_repeat('Am Waldrand bei Craula ', 13)),
            'schema:description' => $this->localised('Blick auf den Nationalpark'),
        ], 'image', 'de');

        $this->assertSame('Blick auf den Nationalpark', $entity->getDescription());
    }

    #[Test]
    public function keepsATitleThatFitsItsColumn(): void
    {
        $title = str_repeat('a', 255);
        $entity = new MediaEntity();
        $entity->configure(['schema:name' => $this->localised($title)], 'image', 'de');

        $this->assertSame($title, $entity->getOriginalFileName());
        $this->assertSame('', $entity->getDescription());
    }

    /**
     * @param array<string, mixed> $node
     */
    private function urlOf(array $node): string
    {
        $entity = new MediaEntity();
        $entity->configure($node, 'image', 'de');

        return $entity->getUrl();
    }

    /**
     * @return array{'@type': string, '@value': string}
     */
    private function value(string $url): array
    {
        return ['@type' => 'schema:URL', '@value' => $url];
    }

    /**
     * @return array{'@language': string, '@value': string}
     */
    private function localised(string $text): array
    {
        return ['@language' => 'de', '@value' => $text];
    }
}
