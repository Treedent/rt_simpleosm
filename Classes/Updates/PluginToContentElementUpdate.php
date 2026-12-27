<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Updates;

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

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Upgrades\AbstractListTypeToCTypeUpdate;

/**
 * Converts the plugins of version 5 and older to the content element used since version 6
 */
#[UpgradeWizard('rtSimpleosmPluginToContentElement')]
final class PluginToContentElementUpdate extends AbstractListTypeToCTypeUpdate
{
    public function getTitle(): string
    {
        return 'Simple OpenStreetMap: convert plugins to content elements';
    }

    public function getDescription(): string
    {
        return 'Converts the existing maps from "General Plugin" to their own content element, and the permissions of backend user groups.';
    }

    protected function getListTypeToCTypeMapping(): array
    {
        return ['rtsimpleosm_sosm' => 'rtsimpleosm_sosm'];
    }
}
