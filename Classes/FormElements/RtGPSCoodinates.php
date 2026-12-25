<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\FormElements;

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

use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;

class RtGPSCoodinates extends AbstractFormElement
{
    private const LABELS = 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_be.xlf:';

    public function render(): array
    {
        $languageService = $this->getLanguageService();
        $color = $this->data['parameterArray']['fieldConf']['config']['parameters']['color'] ?? '#9ed284';
        $links = [
            'https://www.latlong.net/' => 'simpleosm.message.getLatLong.text',
            'https://www.gps-coordinates.net/' => 'simpleosm.message.getLatLong2.text',
        ];

        $html = '<div style="padding: 15px; background-color: ' . htmlspecialchars($color) . ';">';
        foreach ($links as $url => $label) {
            $html .= '<h4><a href="' . $url . '" target="_blank" rel="noopener noreferrer">'
                . htmlspecialchars($languageService->sL(self::LABELS . $label)) . '</a></h4>';
        }
        $html .= '</div>';

        $result = $this->initializeResultArray();
        $result['html'] = $html;

        return $result;
    }
}
