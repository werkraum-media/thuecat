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

use WerkraumMedia\ThueCat\Import\Parser\DataHandlerPayload;
use WerkraumMedia\ThueCat\Import\Resolver;
use WerkraumMedia\ThueCat\Import\ResolverContext;

/**
 * Handles the hosted events bucket without removing its transient, as a defective bucket handler would.
 */
final class ResolverKeepingHostedEventsStub extends Resolver
{
    /**
     * @param array<string, string> $remoteIdToKey
     */
    public function drain(DataHandlerPayload $payload, ResolverContext $context, array $remoteIdToKey): void
    {
        $this->drainTransients($payload, $context, $remoteIdToKey);
    }

    protected function collectHostedEvents(
        DataHandlerPayload $payload,
        ResolverContext $context,
        string $ownerTable,
        string $ownerRemoteId,
        array $references
    ): void {
    }
}
