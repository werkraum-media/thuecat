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

use DateTime;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class PriceSpecification extends AbstractEntity
{
    protected string $remoteId = '';

    protected string $title = '';

    protected string $description = '';

    protected float $price = 0.0;

    protected string $currency = '';

    protected string $calculationRule = '';

    protected string $priceType = '';

    protected ?DateTime $validFrom = null;

    protected ?DateTime $validThrough = null;

    public function getRemoteId(): string
    {
        return $this->remoteId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getCalculationRule(): string
    {
        return $this->calculationRule;
    }

    public function getPriceType(): string
    {
        return $this->priceType;
    }

    public function getValidFrom(): ?DateTime
    {
        return $this->validFrom;
    }

    public function getValidThrough(): ?DateTime
    {
        return $this->validThrough;
    }
}
