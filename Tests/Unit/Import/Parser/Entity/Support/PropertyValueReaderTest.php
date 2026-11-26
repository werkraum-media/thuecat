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

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\Parser\Entity\Support;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Support\PropertyValueReader;

final class PropertyValueReaderTest extends TestCase
{
    #[Test]
    public function indexesAListByGermanNameAndKeepsTheFirstOfAName(): void
    {
        $first = ['schema:name' => ['@language' => 'de', '@value' => 'In Betrieb'], 'schema:value' => 'first'];
        $second = ['schema:name' => ['@language' => 'de', '@value' => 'In Betrieb'], 'schema:value' => 'second'];
        $plug = ['schema:name' => ['@language' => 'de', '@value' => 'Stecker'], 'schema:value' => 'plug'];

        $this->assertSame(
            ['In Betrieb' => $first, 'Stecker' => $plug],
            new PropertyValueReader()->byName([$first, $second, $plug])
        );
    }

    #[Test]
    public function indexesASingleNode(): void
    {
        $node = ['schema:name' => ['@type' => 'xsd:string', '@value' => 'thirdparty_source'], 'schema:value' => 'x'];

        $this->assertSame(['thirdparty_source' => $node], new PropertyValueReader()->byName($node));
    }

    #[Test]
    public function skipsUnnamedNodesAndNonNodes(): void
    {
        $this->assertSame([], new PropertyValueReader()->byName([['schema:value' => 'x'], 'literal']));
        $this->assertSame([], new PropertyValueReader()->byName([]));
        $this->assertSame([], new PropertyValueReader()->byName(null));
    }
}
