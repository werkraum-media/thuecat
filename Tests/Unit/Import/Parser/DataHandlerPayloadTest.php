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

namespace WerkraumMedia\ThueCat\Tests\Unit\Import\Parser;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WerkraumMedia\ThueCat\Import\Parser\DataHandlerPayload;

final class DataHandlerPayloadTest extends TestCase
{
    #[Test]
    public function removingATransientReportsItDrainedOnce(): void
    {
        $payload = $this->payloadWithTransients(['test:event-1', 'test:event-2']);

        $payload->removeTransient('tx_thuecat_place', 'test:place', 'hostsEvents', 'test:event-1');

        $this->assertSame([true, false], [$payload->takeTransientDrained(), $payload->takeTransientDrained()]);
    }

    #[Test]
    public function removingAnAbsentReferenceDrainsNothing(): void
    {
        $payload = $this->payloadWithTransients(['test:event-1']);

        $payload->removeTransient('tx_thuecat_place', 'test:place', 'hostsEvents', 'test:event-2');

        $this->assertFalse($payload->takeTransientDrained());
    }

    #[Test]
    public function mergingAddsTheTermsOfNewOwnersAndKeepsThoseOfKnownOnes(): void
    {
        $payload = $this->payloadWithTerms(['test:place-1' => 'test:Own']);

        $payload->mergeFrom($this->payloadWithTerms(['test:place-1' => 'test:Other', 'test:place-2' => 'test:Other']));

        $this->assertEquals(
            $this->payloadWithTerms(['test:place-1' => 'test:Own', 'test:place-2' => 'test:Other'])->getTerms(),
            $payload->getTerms()
        );
    }

    /**
     * @param array<string, string> $valueByOwner
     */
    protected function payloadWithTerms(array $valueByOwner): DataHandlerPayload
    {
        return new class($valueByOwner) extends DataHandlerPayload {
            /**
             * @param array<string, string> $valueByOwner
             */
            public function __construct(array $valueByOwner)
            {
                foreach ($valueByOwner as $owner => $value) {
                    $this->terms['tx_thuecat_place'][$owner] = [['property' => 'test:property', 'value' => $value, 'reference' => false]];
                }
            }
        };
    }

    /**
     * @param list<string> $references
     */
    protected function payloadWithTransients(array $references): DataHandlerPayload
    {
        return new class($references) extends DataHandlerPayload {
            /**
             * @param list<string> $references
             */
            public function __construct(array $references)
            {
                $this->transients['tx_thuecat_place']['test:place']['hostsEvents'] = $references;
            }
        };
    }
}
