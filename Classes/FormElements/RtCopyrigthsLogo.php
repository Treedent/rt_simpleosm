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
 *  (c) 2026 Regis TEDONE <regis.tedone@gmail.com>, SYRADEV
 *
 ***/

use SYRADEV\RtSimpleosm\Utility\PublicResource;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;

class RtCopyrigthsLogo extends AbstractFormElement
{
    private const LABELS = 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_be.xlf:';

    public function render(): array
    {
        $languageService = $this->getLanguageService();
        $logo = PublicResource::getUrl('EXT:rt_simpleosm/Resources/Public/syradev.png', $this->data['request']);

        $result = $this->initializeResultArray();
        $result['html'] = '<div class="callout callout-warning">'
            . '<img src="' . htmlspecialchars($logo) . '" alt="SYRADEV">'
            . '<div class="callout-title">' . htmlspecialchars($languageService->sL(self::LABELS . 'about.SYRADEV.title')) . '</div>'
            . '<div class="callout-body">' . htmlspecialchars($languageService->sL(self::LABELS . 'about.SYRADEV.text')) . '</div>'
            . '</div>';

        return $result;
    }
}
