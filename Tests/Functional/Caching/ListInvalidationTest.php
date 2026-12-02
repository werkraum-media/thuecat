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

namespace WerkraumMedia\ThueCat\Tests\Functional\Caching;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use WerkraumMedia\ThueCat\Frontend\Cache\FrontendCacheRegistration;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractCachingTestCase;

/**
 * A stored list is discarded when any record it displays changes, and only
 * then.
 *
 * 25 attractions at 10 per page (`PaginationRendering.typoscript`), so page 1
 * holds uids 1-10, page 2 holds 11-20 and page 3 holds 21-25.
 */
final class ListInvalidationTest extends AbstractCachingTestCase
{
    protected function getDataSetFileName(): string
    {
        $this->markTestSkipped('Place lists, teasers and their caches arrive with 12.5.');
    }

    protected function getRenderingTypoScript(): string
    {
        return 'PaginationRendering.typoscript';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBackendUserForDataHandler();
    }

    /**
     * A record visible only on page 2 discards page 2 and leaves page 1.
     */
    #[Test]
    public function changingARecordDiscardsOnlyThePagesShowingIt(): void
    {
        $this->requestPage(1);
        $this->requestPage(2);
        $this->assertCount(2, $this->listIdentifiers(), 'Both pages stored.');

        $pageOneBefore = $this->identifiersForRecords(FrontendCacheRegistration::LIST, [1]);
        $this->assertCount(1, $pageOneBefore, 'Page 1 shows attraction 1.');

        $this->saveRecord(15, ['title' => 'Attraction 15, neu benannt']);

        $this->assertSame($pageOneBefore, $this->identifiersForRecords(FrontendCacheRegistration::LIST, [1]), 'Page 1 does not show attraction 15, so it survives.');
        $this->assertSame([], $this->identifiersForRecords(FrontendCacheRegistration::LIST, [15]), 'Page 2 shows attraction 15, so it is discarded.');
    }

    #[Test]
    public function theNextRequestRendersTheSavedValue(): void
    {
        $this->requestPage(2);
        $this->saveRecord(15, ['title' => 'Attraction 15, neu benannt']);

        $body = (string)$this->requestPage(2)->getBody();

        $this->assertStringContainsString('Attraction 15, neu benannt', $body);
    }

    /** A list matching nothing carries its table tag. */
    #[Test]
    public function anEmptyListIsDiscardedWhenTheTableChanges(): void
    {
        $this->request(10, ['demand' => ['searchword' => 'Nichts trifft zu']]);
        $this->assertCount(1, $this->cacheIdentifiersTaggedWith(FrontendCacheRegistration::LIST, 'tx_thuecat_tourist_attraction'), 'The empty result is stored.');

        $this->saveRecord(1, ['title' => 'Attraction 01, neu benannt']);

        $this->assertSame([], $this->cacheIdentifiersTaggedWith(FrontendCacheRegistration::LIST, 'tx_thuecat_tourist_attraction'), 'Any change to the table discards a list that matched nothing.');
    }

    protected function requestPage(int $currentPage): ResponseInterface
    {
        return $this->request(10, ['currentPage' => (string)$currentPage]);
    }

    /**
     * @return list<string>
     */
    protected function listIdentifiers(): array
    {
        return $this->identifiersForRecords(FrontendCacheRegistration::LIST, range(1, 25));
    }
}
