<?php

declare(strict_types=1);

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\Settings\Fixtures;

use WerkraumMedia\ThueCat\Import\Parser\Entity\PlaceEntity;

class ConflictingPlaceEntity extends PlaceEntity
{
    public static function anchorScope(): string
    {
        return 'conflicting';
    }
}
