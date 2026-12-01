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

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\Settings;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\DependencyInjection\ServiceLocator;
use WerkraumMedia\ThueCat\Import\Parser\Entity\Events\EventEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\OrganisationEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PlaceEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TownEntity;
use WerkraumMedia\ThueCat\Import\Parser\Entity\TrailEntity;
use WerkraumMedia\ThueCat\Import\Settings\AnchorScope;
use WerkraumMedia\ThueCat\Import\Settings\AnchorScopeRegistry;
use WerkraumMedia\ThueCat\Tests\Unit\Import\Settings\Fixtures\ConflictingPlaceEntity;
use WerkraumMedia\ThueCat\Tests\Unit\Import\Settings\Fixtures\InheritingPlaceEntity;

final class AnchorScopeRegistryTest extends TestCase
{
    #[Test]
    #[DataProvider('declaredScopes')]
    public function answersTheScopeTheEntityDeclares(string $table, string $expectedScope): void
    {
        $this->assertSame($expectedScope, $this->createSubject()->forTable($table)?->value);
    }

    #[Test]
    #[DataProvider('scopelessTables')]
    public function answersNoScopeForAKindWithoutOne(string $table): void
    {
        $this->assertNull($this->createSubject()->forTable($table));
    }

    #[Test]
    public function answersNoScopeForATableNoEntityWrites(): void
    {
        $this->assertNull($this->createSubject()->forTable('tt_content'));
    }

    #[Test]
    public function listsEveryDeclaredScopeOnce(): void
    {
        $scopes = array_map(
            static fn (AnchorScope $scope): string => $scope->value,
            $this->createSubject()->scopes()
        );
        sort($scopes);

        $this->assertSame(['events', 'thuecat', 'trails'], $scopes);
    }

    /**
     * @return Iterator<string, array{string, string}>
     */
    public static function declaredScopes(): Iterator
    {
        yield 'place' => ['tx_thuecat_place', 'thuecat'];
        yield 'event' => ['tx_events_domain_model_event', 'events'];
        yield 'trail' => ['tx_thuecat_trail', 'trails'];
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function scopelessTables(): Iterator
    {
        yield 'organisation' => ['tx_thuecat_organisation'];
        yield 'town' => ['tx_thuecat_town'];
    }

    #[Test]
    public function acceptsASubclassInheritingItsTablesScope(): void
    {
        $subject = $this->createSubject([InheritingPlaceEntity::class]);

        $this->assertSame('thuecat', $subject->forTable('tx_thuecat_place')?->value);
    }

    /**
     * Service order would otherwise decide which tree the table's records land
     * in, silently and differently per installation.
     */
    #[Test]
    public function rejectsOneTableClaimedByTwoScopes(): void
    {
        $subject = $this->createSubject([ConflictingPlaceEntity::class]);

        // Caught here and asserted outside: PHPUnit's own failure is a
        // RuntimeException too, so a fail() inside the try would be swallowed.
        $exception = null;
        try {
            $subject->forTable('tx_thuecat_place');
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception, 'Two scopes for one table must be rejected.');
        $this->assertSame(1790929291, $exception->getCode());
        $this->assertStringContainsString('tx_thuecat_place', $exception->getMessage());
        $this->assertStringContainsString('thuecat', $exception->getMessage());
        $this->assertStringContainsString('conflicting', $exception->getMessage());
    }

    /**
     * Keyed by class name, as the container registers the tagged entities. The
     * factories are never called: the scope is read statically.
     *
     * @param list<class-string> $additionalEntities
     */
    private function createSubject(array $additionalEntities = []): AnchorScopeRegistry
    {
        $factories = [];
        foreach ([
            PlaceEntity::class,
            EventEntity::class,
            TrailEntity::class,
            OrganisationEntity::class,
            TownEntity::class,
            ...$additionalEntities,
        ] as $class) {
            $factories[$class] = static fn (): never => throw new RuntimeException('Not to be instantiated.', 1790924770);
        }

        return new AnchorScopeRegistry(new ServiceLocator($factories));
    }
}
