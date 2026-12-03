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

namespace WerkraumMedia\ThueCat\Removal\Handler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use TYPO3\CMS\Core\Database\ConnectionPool;
use WerkraumMedia\ThueCat\Removal\Message\RemovalFinished;
use WerkraumMedia\ThueCat\Removal\RemovalJob;
use WerkraumMedia\ThueCat\Removal\RemovalJobs;

#[AsMessageHandler]
final readonly class RemovalFinishedHandler
{
    public function __construct(
        private RemovalJobs $removalJobs,
        private ConnectionPool $connectionPool,
    ) {
    }

    public function __invoke(RemovalFinished $message): void
    {
        $this->removalJobs->markDone($message->jobUid);

        $job = $this->removalJobs->find($message->jobUid);
        if (!$job instanceof RemovalJob) {
            return;
        }

        // A reverted import has no successful run left, so its next sync covers the whole channel again. A job
        // without an origin names uid 0, which matches no configuration.
        $this->connectionPool->getConnectionForTable('tx_thuecat_import_configuration')->update(
            'tx_thuecat_import_configuration',
            ['last_successful_run' => 0],
            ['uid' => $job->selection->originConfigurationUid]
        );
    }
}
