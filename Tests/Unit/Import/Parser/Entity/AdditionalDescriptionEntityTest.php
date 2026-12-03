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

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\Parser\Entity;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WerkraumMedia\ThueCat\Import\Parser\Entity\AdditionalDescriptionEntity;

final class AdditionalDescriptionEntityTest extends TestCase
{
    // DEFENSIVE: not observed upstream.
    #[Test]
    public function anAdditionalTypeWithoutIdFallsBackToTheMostSpecificType(): void
    {
        $entity = new AdditionalDescriptionEntity();
        $entity->configure(
            [
                '@type' => ['thuecat:Description', 'thuecat:DescriptionCulturePortal'],
                'schema:additionalType' => ['@value' => 'test:UnmappedByConstruction'],
            ],
            'de',
            [],
            'test:place',
            0
        );

        $this->assertSame('thuecat:DescriptionCulturePortal', $entity->toArray()['description_type'] ?? null);
    }

    // DEFENSIVE: not observed upstream.
    #[Test]
    public function storesASingleTypeThatIsNoList(): void
    {
        $entity = new AdditionalDescriptionEntity();
        $entity->configure(['@type' => 'thuecat:Description'], 'de', [], 'test:place', 0);

        $this->assertSame('thuecat:Description', $entity->toArray()['description_type'] ?? null);
    }
}
