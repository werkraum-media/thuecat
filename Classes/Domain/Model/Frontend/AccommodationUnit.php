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
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

class AccommodationUnit extends AbstractEntity
{
    protected string $remoteId = '';

    protected string $title = '';

    protected string $description = '';

    protected int $numberOfRooms = 0;

    protected int $numberOfBedrooms = 0;

    protected float $floorSize = 0.0;

    protected string $floorLevel = '';

    protected string $bookable = '';

    protected string $petsAllowed = '';

    /**
     * @var ObjectStorage<VocabularyTerm>
     */
    protected ObjectStorage $amenities;

    public function initializeObject(): void
    {
        $this->amenities = new ObjectStorage();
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

    public function getNumberOfRooms(): int
    {
        return $this->numberOfRooms;
    }

    public function getNumberOfBedrooms(): int
    {
        return $this->numberOfBedrooms;
    }

    public function getFloorSize(): float
    {
        return $this->floorSize;
    }

    public function getFloorLevel(): string
    {
        return $this->floorLevel;
    }

    public function getBookable(): string
    {
        return $this->bookable;
    }

    public function getPetsAllowed(): string
    {
        return $this->petsAllowed;
    }

    /**
     * @return ObjectStorage<VocabularyTerm>
     */
    public function getAmenities(): ObjectStorage
    {
        return $this->amenities;
    }
}
