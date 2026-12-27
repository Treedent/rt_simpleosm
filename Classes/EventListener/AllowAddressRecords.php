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
 ***/

use SYRADEV\RtSimpleosm\Domain\Repository\OsmRepository;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\Event\AfterFlexFormDataStructureParsedEvent;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Lets editors select address records in the maps if tt_address is installed
 */
#[AsEventListener('rt-simpleosm/allow-address-records')]
final class AllowAddressRecords
{
    public function __invoke(AfterFlexFormDataStructureParsedEvent $event): void
    {
        $identifier = $event->getIdentifier();
        if (($identifier['tableName'] ?? '') !== 'tt_content'
            || ($identifier['fieldName'] ?? '') !== 'pi_flexform'
            || ($identifier['dataStructureKey'] ?? '') !== 'rtsimpleosm_sosm'
            || !ExtensionManagementUtility::isLoaded(OsmRepository::TT_ADDRESS_TABLE)
        ) {
            return;
        }

        $dataStructure = $event->getDataStructure();
        if (isset($dataStructure['sheets']['mapselection']['ROOT']['el']['settings.MapRecord']['config']['allowed'])) {
            $dataStructure['sheets']['mapselection']['ROOT']['el']['settings.MapRecord']['config']['allowed'] .= ',' . OsmRepository::TT_ADDRESS_TABLE;
            $event->setDataStructure($dataStructure);
        }
    }
}
