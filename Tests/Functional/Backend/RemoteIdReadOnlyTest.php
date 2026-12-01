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

namespace WerkraumMedia\ThueCat\Tests\Functional\Backend;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFunctionalTestCase;

/**
 * The import identifies records by remote_id; an edited one breaks the link to upstream.
 */
final class RemoteIdReadOnlyTest extends AbstractFunctionalTestCase
{
    #[Test]
    public function everyRemoteIdIsReadOnlyInTheBackendForm(): void
    {
        $editable = [];
        $tables = 0;
        foreach ($this->get(TcaSchemaFactory::class)->all() as $schema) {
            if (!$schema->hasField('remote_id')) {
                continue;
            }

            ++$tables;
            if (($schema->getField('remote_id')->getConfiguration()['readOnly'] ?? false) !== true) {
                $editable[] = $schema->getName();
            }
        }

        $this->assertGreaterThan(0, $tables);
        $this->assertSame([], $editable);
    }
}
