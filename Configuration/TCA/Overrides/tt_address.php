<?php

declare(strict_types=1);

use SYRADEV\RtSimpleosm\Utility\MarkerIcons;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

if (ExtensionManagementUtility::isLoaded('tt_address')) {
    ExtensionManagementUtility::addTCAcolumns('tt_address', [
        'markericon' => [
            'exclude' => false,
            // Translations have the icon of the original record, like map records
            'l10n_mode' => 'exclude',
            'label' => 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rt_simpleosm_sosm.markerIcon',
            'config' => MarkerIcons::getTcaConfiguration(),
        ],
    ]);
    ExtensionManagementUtility::addToAllTCAtypes('tt_address', 'markericon', '', 'after:longitude');
}
