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

namespace WerkraumMedia\ThueCat\Domain\Model\Frontend;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class ChargingPoint extends AbstractEntity
{
    protected string $remoteId = '';

    protected string $plugType = '';

    protected float $power = 0.0;

    protected string $evseId = '';

    protected string $publicKey = '';

    public function getRemoteId(): string
    {
        return $this->remoteId;
    }

    public function getPlugType(): string
    {
        return $this->plugType;
    }

    public function getPower(): float
    {
        return $this->power;
    }

    public function getEvseId(): string
    {
        return $this->evseId;
    }

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }
}
