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

namespace WerkraumMedia\ThueCat\Removal;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

/**
 * Names the vocabulary terms a removal may delete: those of a storage folder left without places. Terms of a
 * folder that still holds places stay, related or not, so a place imported next can relate them again without a
 * sweep racing it.
 */
class FolderTerms
{
    protected const string PLACE_TABLE = 'tx_thuecat_place';

    protected const string TERM_TABLE = 'tx_thuecat_vocabulary_term';

    public function __construct(
        protected readonly ConnectionPool $connectionPool,
        protected readonly TcaSchemaFactory $tcaSchemaFactory,
    ) {
    }

    /**
     * Read before the root is deleted, of a root that exists.
     */
    public function folderOf(RootRecord $root): int
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($root->table);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        /** @var int $pid */
        $pid = $queryBuilder
            ->select('pid')
            ->from($root->table)
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($root->uid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne()
        ;

        return $pid;
    }

    /**
     * Translations are no candidates: they follow their term.
     *
     * @return list<RelationRecord>
     */
    public function candidatesOf(int $folder): array
    {
        if ($this->holdsPlaces($folder)) {
            return [];
        }

        $translationOrigin = $this->tcaSchemaFactory->get(self::TERM_TABLE)
            ->getCapability(TcaSchemaCapability::Language)
            ->getTranslationOriginPointerField()
            ->getName()
        ;
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TERM_TABLE);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        /** @var list<int|string> $uids */
        $uids = $queryBuilder
            ->select('uid')
            ->from(self::TERM_TABLE)
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($folder, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq($translationOrigin, $queryBuilder->createNamedParameter(0, Connection::PARAM_INT))
            )
            ->executeQuery()
            ->fetchFirstColumn()
        ;

        $candidates = [];
        foreach ($uids as $uid) {
            $candidates[] = new RelationRecord(self::TERM_TABLE, (int)$uid);
        }

        return $candidates;
    }

    protected function holdsPlaces(int $folder): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::PLACE_TABLE);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        /** @var int|string $count */
        $count = $queryBuilder
            ->count('uid')
            ->from(self::PLACE_TABLE)
            ->where($queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($folder, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne()
        ;

        return $count > 0;
    }
}
