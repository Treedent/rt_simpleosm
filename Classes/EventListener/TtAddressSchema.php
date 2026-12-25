<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\EventListener;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 *  (c) 2021 Regis TEDONE <regis.tedone@gmail.com>, SYRADEV
 *
 ***/

use TYPO3\CMS\Core\Database\Event\AlterTableDefinitionStatementsEvent;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Adds the marker icon to the address records, only if their extension is installed
 */
final class TtAddressSchema
{
    public function __invoke(AlterTableDefinitionStatementsEvent $event): void
    {
        if (ExtensionManagementUtility::isLoaded('tt_address')) {
            $event->addSqlData("CREATE TABLE tt_address (markericon smallint(3) unsigned DEFAULT '0' NOT NULL);");
        }
    }
}
