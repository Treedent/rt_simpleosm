<?php

declare(strict_types=1);

use SYRADEV\RtSimpleosm\Controller\OsmController;
use SYRADEV\RtSimpleosm\Evaluation\LatitudeEvaluation;
use SYRADEV\RtSimpleosm\Evaluation\LongitudeEvaluation;
use SYRADEV\RtSimpleosm\FormElements\RtCopyrigthsLogo;
use SYRADEV\RtSimpleosm\FormElements\RtGPSCoodinates;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

(static function (): void {
    ExtensionUtility::configurePlugin(
        'RtSimpleosm',
        'Sosm',
        [OsmController::class => 'displayMap'],
        [],
        ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
    );

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1609276343] = [
        'nodeName' => 'rtGPSCoordinates',
        'priority' => 40,
        'class' => RtGPSCoodinates::class,
    ];
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1609276344] = [
        'nodeName' => 'rtCopyrigthsLogo',
        'priority' => 40,
        'class' => RtCopyrigthsLogo::class,
    ];

    // Checks of the coordinates when a map record is saved
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['tce']['formevals'][LatitudeEvaluation::class] = '';
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['tce']['formevals'][LongitudeEvaluation::class] = '';
})();
