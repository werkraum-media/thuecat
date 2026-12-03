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

namespace WerkraumMedia\ThueCat\Tests\Functional;

use Closure;
use WerkraumMedia\ThueCat\Import\Http\ImportClientFactory;

/**
 * Builds the genuine client, except that its retries follow each other without a wait.
 */
final class ImportClientFactoryStub extends ImportClientFactory
{
    protected function sleeper(): Closure
    {
        return static function (int $seconds): void {
        };
    }
}
