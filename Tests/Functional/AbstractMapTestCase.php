<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Functional;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Page with map records in two languages, an address and helpers to create maps
 */
abstract class AbstractMapTestCase extends FunctionalTestCase
{
    protected const MAP = 'tx_rtsimpleosm_domain_model_osm';

    protected array $coreExtensionsToLoad = ['fluid_styled_content', 'install'];
    protected array $testExtensionsToLoad = ['friendsoftypo3/tt-address', 'syradev/rt_simpleosm'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/Records.csv');
    }

    protected function insert(string $table, array $row): int
    {
        $connection = $this->getConnectionPool()->getConnectionForTable($table);
        $connection->insert($table, $row);

        return (int)$connection->lastInsertId();
    }

    protected function insertMap(string $selection, int $language = 0, string $header = ''): int
    {
        return $this->insert('tt_content', [
            'pid' => 1,
            'CType' => 'rtsimpleosm_sosm',
            'sys_language_uid' => $language,
            'header' => $header,
            'pi_flexform' => $this->getFlexForm($selection),
        ]);
    }

    protected function getFlexForm(string $selection): string
    {
        return '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data>'
            . '<sheet index="mapselection"><language index="lDEF"><field index="settings.MapRecord"><value index="vDEF">' . $selection . '</value></field></language></sheet>'
            . '<sheet index="options"><language index="lDEF"><field index="settings.PopupOptions"><value index="vDEF">3</value></field></language></sheet>'
            . '</data></T3FlexForms>';
    }
}
