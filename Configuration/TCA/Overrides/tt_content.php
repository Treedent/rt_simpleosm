<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
    'RtSimpleosm',
    'Sosm',
    'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rt_simpleosm_sosm.name',
    'rt_simpleosm-plugin-sosm',
    'plugins',
    'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rt_simpleosm_sosm.description',
    // AllowAddressRecords adds the address records if tt_address is installed
    'FILE:EXT:rt_simpleosm/Configuration/FlexForms/flexform_simpleosm.xml'
);
