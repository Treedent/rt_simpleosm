<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Domain\Repository;

use SYRADEV\RtSimpleosm\Domain\Model\Osm;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Repository;

/***************************************************************
 *
 *  Copyright notice
 *
 *  (c) 2021 Regis TEDONE <regis.tedone@gmail.com>, SYRADEV
 *
 *  All rights reserved
 *
 *  This script is part of the TYPO3 project. The TYPO3 project is
 *  free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  The GNU General Public License can be found at
 *  http://www.gnu.org/copyleft/gpl.html.
 *
 *  This script is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  This copyright notice MUST APPEAR in all copies of the script!
 ***************************************************************/

/**
 * The repository for OpenStreetMaps
 *
 * @extends Repository<Osm>
 */
class OsmRepository extends Repository
{
    private const TT_ADDRESS_TABLE = 'tt_address';

    /**
     * Finds the markers selected in the plugin, a list of "table_uid" values.
     * Map records come first, then tt_address records. Missing or hidden records are left out.
     *
     * @return list<Osm>
     */
    public function findBySelection(string $selection): array
    {
        preg_match_all('/tx_rtsimpleosm_domain_model_osm_(\d+)/', $selection, $mapRecords);
        $markers = [];
        foreach ($mapRecords[1] as $uid) {
            $marker = $this->findByUid((int)$uid);
            if ($marker instanceof Osm) {
                $markers[] = $marker;
            }
        }

        if (ExtensionManagementUtility::isLoaded(self::TT_ADDRESS_TABLE)) {
            preg_match_all('/tt_address_(\d+)/', $selection, $addressRecords);
            $markers = array_merge($markers, $this->findByTtAddressUid($addressRecords[1]));
        }

        return $markers;
    }

    /**
     * Finds tt_address records and converts them to markers
     *
     * @param array<int|string> $ttAddressUids
     * @return list<Osm>
     */
    public function findByTtAddressUid(array $ttAddressUids): array
    {
        if ($ttAddressUids === []) {
            return [];
        }

        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable(self::TT_ADDRESS_TABLE);
        $rows = $queryBuilder
            ->select('uid', 'name', 'latitude', 'longitude', 'address', 'zip', 'city', 'country', 'markericon')
            ->from(self::TT_ADDRESS_TABLE)
            ->where(
                $queryBuilder->expr()->in(
                    'uid',
                    $queryBuilder->createNamedParameter(array_map('intval', $ttAddressUids), Connection::PARAM_INT_ARRAY)
                )
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $markers = [];
        foreach ($rows as $row) {
            $address = array_filter(
                [(string)$row['address'], trim($row['zip'] . ' ' . $row['city']), (string)$row['country']],
                static fn(string $line): bool => $line !== ''
            );
            $marker = GeneralUtility::makeInstance(Osm::class);
            $marker->setUid((int)$row['uid']);
            $marker->setTitle((string)$row['name']);
            $marker->setLatitude((string)$row['latitude']);
            $marker->setLongitude((string)$row['longitude']);
            $marker->setMarkericon((int)$row['markericon']);
            $marker->setAddress(implode("\n", $address));
            $markers[] = $marker;
        }

        return $markers;
    }

    /**
     * Sets the id that links each marker to its entry in the caption menu
     *
     * @param list<Osm> $markers
     * @return list<Osm>
     */
    public function setMapMarkersUids(array $markers, int $contentUid): array
    {
        foreach ($markers as $i => $marker) {
            $marker->setMapmarkeruid('mapMarker-' . $contentUid . '-' . $i);
        }

        return $markers;
    }
}
