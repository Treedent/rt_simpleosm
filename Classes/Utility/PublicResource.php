<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Utility;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\SystemResource\Exception\SystemResourceException;
use TYPO3\CMS\Core\SystemResource\Publishing\SystemResourcePublisherInterface;
use TYPO3\CMS\Core\SystemResource\SystemResourceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * URL of a public file, given as EXT: path, path in fileadmin or URL
 */
final class PublicResource
{
    /**
     * @return string empty if the file does not exist or is not public
     */
    public static function getUrl(string $file, ServerRequestInterface $request): string
    {
        if ($file === '') {
            return '';
        }
        try {
            return (string)GeneralUtility::makeInstance(SystemResourcePublisherInterface::class)->generateUri(
                GeneralUtility::makeInstance(SystemResourceFactory::class)->createPublicResource($file),
                $request
            );
        } catch (SystemResourceException) {
            return '';
        }
    }
}
