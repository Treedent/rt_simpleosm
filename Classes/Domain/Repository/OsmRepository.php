<?php

/** @noinspection PhpInternalEntityUsedInspection */

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Domain\Repository;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 *  (c) 2026 Regis TEDONE <regis.tedone@gmail.com>, SYRADEV
 *
 ***/

use Doctrine\DBAL\Exception;
use Psr\Http\Message\ServerRequestInterface;
use SYRADEV\RtSimpleosm\Domain\Model\Osm;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\EndTimeRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Database\Query\Restriction\StartTimeRestriction;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\DomainObject\AbstractDomainObject;
use TYPO3\CMS\Extbase\Persistence\Exception\InvalidQueryException;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * The repository for OpenStreetMaps
 *
 * @extends Repository<Osm>
 */
class OsmRepository extends Repository
{
    public const MAP_TABLE = 'tx_rtsimpleosm_domain_model_osm';
    public const TT_ADDRESS_TABLE = 'tt_address';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly Context $context
    ) {
        parent::__construct();
    }

    /**
     * Finds the markers selected in the plugin, a list of "table_uid" values, in the order of the selection.
     * Missing or hidden records are left out.
     *
     * @param list<string>|null $tables only records of these tables, null for all
     * @return list<Osm>
     * @throws AspectNotFoundException
     * @throws Exception
     * @throws InvalidQueryException
     */
    public function findBySelection(string $selection, ServerRequestInterface $request, ?array $tables = null): array
    {
        $records = $this->parseSelection($selection);
        if ($tables !== null) {
            $records = array_values(array_filter($records, static fn(array $record): bool => in_array($record[0], $tables, true)));
        }
        $found = [
            self::MAP_TABLE => $this->findByUids($this->getUids($records, self::MAP_TABLE)),
            self::TT_ADDRESS_TABLE => $this->findByTtAddressUids($this->getUids($records, self::TT_ADDRESS_TABLE), $request),
        ];

        $markers = [];
        foreach ($records as [$table, $uid]) {
            if (isset($found[$table][$uid])) {
                $markers[] = $found[$table][$uid];
            }
        }

        return $markers;
    }

    /**
     * @return list<array{0: string, 1: int}> table and uid
     */
    private function parseSelection(string $selection): array
    {
        preg_match_all('/(' . self::MAP_TABLE . '|' . self::TT_ADDRESS_TABLE . ')_(\d+)/', $selection, $matches, PREG_SET_ORDER);
        $records = array_map(static fn(array $match): array => [$match[1], (int)$match[2]], $matches);

        return ExtensionManagementUtility::isLoaded(self::TT_ADDRESS_TABLE)
            ? $records
            : array_values(array_filter($records, static fn(array $record): bool => $record[0] !== self::TT_ADDRESS_TABLE));
    }

    /**
     * Finds map records in the current language, in one query
     *
     * @param list<int> $uids
     * @return array<int, Osm> uid => marker
     * @throws InvalidQueryException
     */
    private function findByUids(array $uids): array
    {
        if ($uids === []) {
            return [];
        }

        $query = $this->createQuery();
        $querySettings = $query->getQuerySettings();
        $querySettings->setRespectStoragePage(false);
        $querySettings->setRespectSysLanguage(false);
        $languageAspect = $querySettings->getLanguageAspect();
        // Editors selected these records: without translation, they are displayed in the default language.
        // Since TYPO3 14.3, Extbase would leave them out if the fallback type of the site language is "strict".
        $querySettings->setLanguageAspect(new LanguageAspect(
            $languageAspect->getId(),
            $languageAspect->getContentId(),
            LanguageAspect::OVERLAYS_MIXED,
            $languageAspect->getFallbackChain()
        ));

        $markers = [];
        foreach ($query->matching($query->in('uid', $uids))->execute() as $marker) {
            // getUid() is the uid of the default language, also if a translated record was selected
            $markers[(int)$marker->_getProperty(AbstractDomainObject::PROPERTY_LOCALIZED_UID)] = $marker;
            $markers[(int)$marker->getUid()] ??= $marker;
        }

        return $markers;
    }

    /**
     * @param list<array{0: string, 1: int}> $records
     * @return list<int>
     */
    private function getUids(array $records, string $table): array
    {
        return array_column(array_filter($records, static fn(array $record): bool => $record[0] === $table), 1);
    }

    /**
     * Finds address records in the current language and converts them to markers
     *
     * @param list<int> $uids
     * @return array<int, Osm> uid => marker
     * @throws Exception
     * @throws AspectNotFoundException
     */
    private function findByTtAddressUids(array $uids, ServerRequestInterface $request): array
    {
        if ($uids === []) {
            return [];
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TT_ADDRESS_TABLE);
        if (ApplicationType::fromRequest($request)->isFrontend()) {
            // Adds the access rights of the visitor and the current workspace
            $queryBuilder->setRestrictions(GeneralUtility::makeInstance(FrontendRestrictionContainer::class, $this->context));
        }
        $rows = $queryBuilder
            // All fields: the language overlay needs those of the translation handling
            ->select('*')
            ->from(self::TT_ADDRESS_TABLE)
            ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)))
            ->executeQuery()
            ->fetchAllAssociative();

        // Same rule as for map records: a record without translation is displayed in the default language
        $languageAspect = $this->context->getAspect('language');
        $languageAspect = new LanguageAspect(
            $languageAspect->getId(),
            $languageAspect->getContentId(),
            LanguageAspect::OVERLAYS_MIXED,
            $languageAspect->getFallbackChain()
        );
        // Not injected: its constructor already prepares database queries for the current workspace
        $pageRepository = GeneralUtility::makeInstance(PageRepository::class, $this->context);
        $markers = [];
        foreach ($rows as $row) {
            /** @var int<1, max> $uid primary key */
            $uid = (int)$row['uid'];
            $pageRepository->versionOL(self::TT_ADDRESS_TABLE, $row);
            if (is_array($row)) {
                $row = $pageRepository->getLanguageOverlay(self::TT_ADDRESS_TABLE, $row, $languageAspect);
            }
            // Deleted or hidden in the current workspace
            if (!is_array($row)) {
                continue;
            }
            $address = array_filter(
                [(string)$row['address'], trim($row['zip'] . ' ' . $row['city']), (string)$row['country']],
                static fn(string $line): bool => $line !== ''
            );
            $marker = new Osm();
            $marker->setUid($uid);
            $marker->setTitle($this->getAddressTitle($row));
            $marker->setLatitude((string)$row['latitude']);
            $marker->setLongitude((string)$row['longitude']);
            $marker->setMarkericon((int)$row['markericon']);
            $marker->setAddress(implode("\n", $address));
            $markers[$uid] = $marker;
        }

        return $markers;
    }

    /**
     * tt_address 9 does not fill the field "name" any more: the parts of the name, or the company, replace it
     *
     * @param array<string, mixed> $row
     */
    private function getAddressTitle(array $row): string
    {
        $name = trim((string)$row['name']);
        if ($name === '') {
            $parts = array_map(static fn(string $field): string => trim((string)$row[$field]), ['first_name', 'middle_name', 'last_name']);
            $name = implode(' ', array_filter($parts, static fn(string $part): bool => $part !== ''));
        }

        return $name !== '' ? $name : trim((string)$row['company']);
    }

    /**
     * @return list<string> Tables of the selected records
     */
    public function getSelectedTables(string $selection): array
    {
        return array_values(array_unique(array_column($this->parseSelection($selection), 0)));
    }

    /**
     * Next time one of the selected records, or one of their translations, appears or disappears
     * because of its start or end time
     * @throws Exception
     */
    public function findNextVisibilityChange(string $selection, int $now): ?int
    {
        $records = $this->parseSelection($selection);
        $changes = [];
        foreach ([self::MAP_TABLE, self::TT_ADDRESS_TABLE] as $table) {
            $uids = $this->getUids($records, $table);
            $ctrl = $GLOBALS['TCA'][$table]['ctrl'] ?? [];
            foreach (['starttime', 'endtime'] as $name) {
                $field = $ctrl['enablecolumns'][$name] ?? '';
                if ($uids === [] || $field === '') {
                    continue;
                }
                $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
                $queryBuilder->getRestrictions()
                    ->removeByType(StartTimeRestriction::class)
                    ->removeByType(EndTimeRestriction::class);
                $uidList = $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY);
                $isSelected = [$queryBuilder->expr()->in('uid', $uidList)];
                if (!empty($ctrl['transOrigPointerField'])) {
                    $isSelected[] = $queryBuilder->expr()->in($ctrl['transOrigPointerField'], $uidList);
                }
                $changes[] = (int)$queryBuilder
                    ->selectLiteral($queryBuilder->expr()->min($field))
                    ->from($table)
                    ->where(
                        $queryBuilder->expr()->or(...$isSelected),
                        $queryBuilder->expr()->gt($field, $queryBuilder->createNamedParameter($now, Connection::PARAM_INT))
                    )
                    ->executeQuery()
                    ->fetchOne();
            }
        }
        $changes = array_filter($changes);

        return $changes === [] ? null : min($changes);
    }
}
