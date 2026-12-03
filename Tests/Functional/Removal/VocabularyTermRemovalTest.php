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

namespace WerkraumMedia\ThueCat\Tests\Functional\Removal;

use PHPUnit\Framework\Attributes\Test;

final class VocabularyTermRemovalTest extends AbstractRemovalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/Fixtures/Roots.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/Terms.csv');
    }

    #[Test]
    public function removingTheLastPlaceOfAFolderDeletesItsUnusedTerms(): void
    {
        $this->removeRoot('tx_thuecat_place', 200);

        $this->assertTrue($this->isDeleted('tx_thuecat_vocabulary_term', 200));
        $this->assertTrue($this->isDeleted('tx_thuecat_vocabulary_term', 199));
        $this->assertTrue($this->isDeleted('tx_thuecat_vocabulary_term', 202));
    }

    #[Test]
    public function aTermStillRelatedIsKept(): void
    {
        $this->removeRoot('tx_thuecat_place', 200);

        $this->assertFalse($this->isDeleted('tx_thuecat_vocabulary_term', 203));
    }

    #[Test]
    public function theTermsOfAFolderThatKeepsPlacesAreKept(): void
    {
        $this->removeRoot('tx_thuecat_place', 201);

        $this->assertFalse($this->isDeleted('tx_thuecat_vocabulary_term', 210));
        $this->assertFalse($this->isDeleted('tx_thuecat_vocabulary_term', 211));
    }

    #[Test]
    public function removingAHiddenPlaceDeletesTheHiddenTermsOfItsFolder(): void
    {
        $this->removeRoot('tx_thuecat_place', 203);

        $this->assertTrue($this->isDeleted('tx_thuecat_vocabulary_term', 220));
    }

    #[Test]
    public function theTermsOfAFolderThatKeepsAHiddenPlaceAreKept(): void
    {
        $this->removeRoot('tx_thuecat_place', 204);

        $this->assertFalse($this->isDeleted('tx_thuecat_vocabulary_term', 221));
    }

    #[Test]
    public function theJobCountsTheRemovedTermsAsRelations(): void
    {
        $job = $this->removeRoot('tx_thuecat_place', 200);

        $this->assertEquals(2, $this->jobRow($job)['removed_relations']);
        $this->assertEquals(0, $this->jobRow($job)['errors']);
    }
}
