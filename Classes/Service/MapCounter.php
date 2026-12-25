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
 * Counts how often each content element displays a map on the current page.
 * Not kept in the TypoScript registers: RESTORE_REGISTER would reset it.
 */
final class MapCounter implements SingletonInterface
{
    /** @var \WeakReference<object>|null */
    private ?\WeakReference $page = null;

    /** @var array<int, int> */
    private array $counts = [];

    /**
     * @param object $page Object that exists once per rendered page: counting starts again with another one
     */
    public function count(object $page, int $uid): int
    {
        if ($this->page?->get() !== $page) {
            $this->page = \WeakReference::create($page);
            $this->counts = [];
        }

        return $this->counts[$uid] = ($this->counts[$uid] ?? 0) + 1;
    }
}
