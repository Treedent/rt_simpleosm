<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

$contentType = ExtensionUtility::registerPlugin(
    'RtSimpleosm',
    'Sosm',
    'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rt_simpleosm_sosm.name',
    'rt_simpleosm-plugin-sosm',
    'plugins',
    'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rt_simpleosm_sosm.description'
);

ExtensionManagementUtility::addToAllTCAtypes(
    'tt_content',
    '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:plugin, pi_flexform',
    $contentType,
    'after:palette:headers'
);

ExtensionManagementUtility::addPiFlexFormValue(
    '*',
    ExtensionManagementUtility::isLoaded('tt_address')
        ? 'FILE:EXT:rt_simpleosm/Configuration/FlexForms/flexform_simpleosm_tt_address.xml'
        : 'FILE:EXT:rt_simpleosm/Configuration/FlexForms/flexform_simpleosm.xml',
    $contentType
);
