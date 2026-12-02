<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS extension "thuecat".
 *
 * Copyright (C) werkraum-media <https://werkraum-media.de/>
 * Copyright (C) 2021 Daniel Siepmann <coding@daniel-siepmann.de>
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

namespace WerkraumMedia\ThueCat\Tests\Unit\Domain\Model\Backend;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportConfiguration;
use WerkraumMedia\ThueCat\Domain\Model\Backend\ImportLog;

final class ImportLogTest extends TestCase
{
    #[Test]
    public function returnsConfigurationIfSet(): void
    {
        $configuration = new ImportConfiguration();
        $subject = new ImportLog($configuration);

        $this->assertSame($configuration, $subject->getConfiguration());
    }

    #[Test]
    public function returnsNullForConfigurationIfNotSet(): void
    {
        $subject = new ImportLog();

        $this->assertNull($subject->getConfiguration());
    }

    #[Test]
    public function returnsConfigurationUidIfSet(): void
    {
        $configuration = new ImportConfiguration();
        $configuration->_setProperty('uid', 10);

        $subject = new ImportLog($configuration);

        $this->assertSame(10, $subject->getConfigurationUid());
    }

    #[Test]
    public function returnsZeroForConfigurationIfNotSet(): void
    {
        $subject = new ImportLog();

        $this->assertSame(0, $subject->getConfigurationUid());
    }
}
