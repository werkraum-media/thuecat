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

namespace WerkraumMedia\ThueCat\Tests\Functional\Resolver;

use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use RuntimeException;
use WerkraumMedia\ThueCat\Import\Parser\DataHandlerPayload;
use WerkraumMedia\ThueCat\Import\Parser\Entity\PlaceEntity;
use WerkraumMedia\ThueCat\Import\Parser\ParserContext;
use WerkraumMedia\ThueCat\Import\Resolver;
use WerkraumMedia\ThueCat\Import\ResolverContext;
use WerkraumMedia\ThueCat\Tests\Functional\AbstractFunctionalTestCase;
use WerkraumMedia\ThueCat\Tests\Functional\ResolverKeepingHostedEventsStub;

final class DrainTransientsTest extends AbstractFunctionalTestCase
{
    #[Test]
    public function aPassThatDrainsNoTransientThrowsInsteadOfSpinning(): void
    {
        $payload = new class() extends DataHandlerPayload {
            public function __construct()
            {
                $this->transients['tx_thuecat_place']['test:place'][PlaceEntity::HOSTED_EVENTS_BUCKET] = ['test:event'];
            }
        };

        $this->expectException(RuntimeException::class);
        $this->expectExceptionCode(1745000000);

        $this->resolverKeepingHostedEvents()->drain($payload, new ResolverContext(10, new ParserContext(0)), ['test:place' => '1']);
    }

    protected function resolverKeepingHostedEvents(): ResolverKeepingHostedEventsStub
    {
        $dependencies = [];
        foreach (new ReflectionMethod(Resolver::class, '__construct')->getParameters() as $parameter) {
            $type = $parameter->getType();
            $this->assertInstanceOf(ReflectionNamedType::class, $type);
            $dependencies[] = $this->get($type->getName());
        }

        return new ReflectionClass(ResolverKeepingHostedEventsStub::class)->newInstanceArgs($dependencies);
    }
}
