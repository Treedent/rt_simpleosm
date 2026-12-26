<?php

declare(strict_types=1);

use SYRADEV\RtSimpleosm\Evaluation\LatitudeEvaluation;
use SYRADEV\RtSimpleosm\Evaluation\LongitudeEvaluation;
use SYRADEV\RtSimpleosm\Utility\MarkerIcons;

defined('TYPO3') or die();

return [
    'ctrl' => [
        'title' => 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rtsimpleosm_domain_model_osm',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'versioningWS' => true,
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'delete' => 'deleted',
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime',
        ],
        'searchFields' => 'title,address,latitude,longitude',
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
        'iconfile' => 'EXT:rt_simpleosm/Resources/Public/Icons/tx_rtsimpleosm_domain_model_osm.png',
    ],
    'types' => [
        '1' => ['showitem' => 'sys_language_uid, l10n_parent, l10n_diffsource, hidden, title, address, helper, latitude, longitude, markericon, --div--;LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:tabs.access, starttime, endtime'],
    ],
    'columns' => [
        // The other columns of the settings in 'ctrl' are created by TYPO3
        'starttime' => [
            'exclude' => true,
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.starttime',
            'config' => [
                'type' => 'datetime',
                'behaviour' => [
                    'allowLanguageSynchronization' => true,
                ],
                'default' => 0,
            ],
        ],
        'endtime' => [
            'exclude' => true,
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.endtime',
            'config' => [
                'type' => 'datetime',
                'behaviour' => [
                    'allowLanguageSynchronization' => true,
                ],
                'default' => 0,
                'range' => [
                    'upper' => mktime(0, 0, 0, 1, 1, 2038),
                ],
            ],
        ],

        'title' => [
            'exclude' => false,
            'label' => 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rtsimpleosm_domain_model_osm.title',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'required' => true,
                'eval' => 'trim',
            ],
        ],
        'address' => [
            'exclude' => false,
            'label' => 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rtsimpleosm_domain_model_osm.address',
            'config' => [
                'type' => 'text',
                'cols' => 20,
                'rows' => 8,
                'eval' => 'trim',
            ],
        ],
        'helper' => [
            // Translations have the position of the original record
            'displayCond' => 'FIELD:l10n_parent:REQ:false',
            'label' => 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_be.xlf:simpleosm.geocoding.label',
            'config' => [
                'type' => 'user',
                'renderType' => 'rtGPSCoordinates',
            ],
        ],
        'latitude' => [
            'exclude' => false,
            'l10n_mode' => 'exclude',
            'label' => 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rtsimpleosm_domain_model_osm.latitude',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'required' => true,
                'eval' => 'trim,' . LatitudeEvaluation::class,
            ],
        ],
        'longitude' => [
            'exclude' => false,
            'l10n_mode' => 'exclude',
            'label' => 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rtsimpleosm_domain_model_osm.longitude',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'required' => true,
                'eval' => 'trim,' . LongitudeEvaluation::class,
            ],
        ],
        'markericon' => [
            'exclude' => false,
            'l10n_mode' => 'exclude',
            'label' => 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rt_simpleosm_sosm.markerIcon',
            'config' => MarkerIcons::getTcaConfiguration(),
        ],
    ],
];
