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

use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;
use WerkraumMedia\ThueCat\Domain\Model\Frontend\OpeningHours\MergedByWeekday;
use WerkraumMedia\ThueCat\Service\OpeningHoursFormatter;

class Parking extends AbstractEntity
{
    protected string $remoteId = '';

    protected string $title = '';

    protected string $description = '';

    protected float $entryHeight = 0.0;

    /**
     * @var ObjectStorage<OpeningHourSpecification>
     */
    protected ObjectStorage $openingHoursInline;

    /**
     * @var ObjectStorage<OpeningHourSpecification>
     */
    protected ObjectStorage $specialOpeningHoursInline;

    /**
     * @var ObjectStorage<ParkingSpace>
     */
    protected ObjectStorage $parkingSpacesInline;

    public function initializeObject(): void
    {
        $this->openingHoursInline = new ObjectStorage();
        $this->specialOpeningHoursInline = new ObjectStorage();
        $this->parkingSpacesInline = new ObjectStorage();
    }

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

    public function getEntryHeight(): float
    {
        return $this->entryHeight;
    }

    /**
     * @return ObjectStorage<OpeningHourSpecification>
     */
    public function getOpeningHoursInline(): ObjectStorage
    {
        return $this->openingHoursInline;
    }

    /**
     * @return ObjectStorage<OpeningHourSpecification>
     */
    public function getSpecialOpeningHoursInline(): ObjectStorage
    {
        return $this->specialOpeningHoursInline;
    }

    /**
     * @return ObjectStorage<ParkingSpace>
     */
    public function getParkingSpacesInline(): ObjectStorage
    {
        return $this->parkingSpacesInline;
    }

    public function getMergedByWeekday(): MergedByWeekday
    {
        return GeneralUtility::makeInstance(OpeningHoursFormatter::class)
            ->buildMergedByWeekday($this->openingHoursInline)
        ;
    }

    public function getSpecialMergedByWeekday(): MergedByWeekday
    {
        return GeneralUtility::makeInstance(OpeningHoursFormatter::class)
            ->buildMergedByWeekday($this->specialOpeningHoursInline)
        ;
    }
}
