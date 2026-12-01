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

namespace WerkraumMedia\ThueCat\Import\Parser\Entity;

/**
 * An entity whose claim covers a broad type, such as schema:Place, but not
 * every node carrying it. A node with a declined type is not claimed by this
 * entity, whatever else it carries.
 */
interface DecliningEntityInterface extends EntityInterface
{
    /**
     * @return list<string>
     */
    public function declinesTypes(): array;
}
