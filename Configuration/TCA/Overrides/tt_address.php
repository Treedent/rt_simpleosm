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
    // "Get coordinates" button. Below the latitude field, it is displayed only to users who can edit this field.
    $GLOBALS['TCA']['tt_address']['columns']['latitude']['config']['fieldWizard']['rtGPSCoordinates'] = [
        'renderType' => 'rtGPSCoordinates',
        'options' => [
            // One line of the address per list
            'addressFields' => [['address'], ['zip', 'city'], ['region'], ['country']],
        ],
    ];
    ExtensionManagementUtility::addToAllTCAtypes('tt_address', 'markericon', '', 'after:longitude');
}
