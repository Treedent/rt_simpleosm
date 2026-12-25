<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\EventListener;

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

use SYRADEV\RtSimpleosm\Service\PageCacheLifetime;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Frontend\Event\ModifyCacheLifetimeForPageEvent;

/**
 * Renders a page again when a marker of its maps reaches its start or end time
 */
final class PageCacheLifetimeLimiter
{
    public function __construct(
        private readonly PageCacheLifetime $pageCacheLifetime,
        private readonly Context $context
    ) {}

    public function __invoke(ModifyCacheLifetimeForPageEvent $event): void
    {
        $nextChange = $this->pageCacheLifetime->release();
        if ($nextChange !== null) {
            $now = (int)$this->context->getPropertyFromAspect('date', 'timestamp');
            $event->setCacheLifetime(min($event->getCacheLifetime(), max(1, $nextChange - $now)));
        }
    }
}
