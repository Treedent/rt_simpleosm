<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Service;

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

use TYPO3\CMS\Core\SingletonInterface;

/**
 * Remembers, while a page is rendered, when the markers of its maps change because of their start or end time
 */
final class PageCacheLifetime implements SingletonInterface
{
    private ?int $nextChange = null;

    public function limitTo(int $timestamp): void
    {
        // Start and end times are compared with the current minute
        $timestamp = (int)ceil($timestamp / 60) * 60;
        $this->nextChange = min($this->nextChange ?? $timestamp, $timestamp);
    }

    /**
     * Gives the time of the next change and forgets it
     */
    public function release(): ?int
    {
        $nextChange = $this->nextChange;
        $this->nextChange = null;

        return $nextChange;
    }
}
