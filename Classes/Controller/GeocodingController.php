<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Controller;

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

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use SYRADEV\RtSimpleosm\Service\GeocodingService;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Http\JsonResponse;

/**
 * Backend AJAX endpoint of the "get coordinates" button
 */
#[AsController]
final readonly class GeocodingController
{
    public const MODULE_DATA_KEY = 'rt_simpleosm/geocodingService';

    public function __construct(
        private GeocodingService $geocodingService,
        private LoggerInterface $logger
    ) {}

    public function searchAction(ServerRequestInterface $request): ResponseInterface
    {
        $backendUser = $this->getBackendUser();
        if (!$backendUser->check('tables_modify', 'tx_rtsimpleosm_domain_model_osm') && !$backendUser->check('tables_modify', 'tt_address')) {
            return new JsonResponse(['success' => false, 'results' => []], 403);
        }

        try {
            $body = (array)$request->getParsedBody();
            $service = (string)($body['service'] ?? '');
            $results = $this->geocodingService->findCoordinates((string)($body['address'] ?? ''), $service);
        } catch (\RuntimeException|ExtensionConfigurationExtensionNotConfiguredException|ExtensionConfigurationPathDoesNotExistException $exception) {
            // Without the exception itself: it can hold the URL of the request, with the address
            $this->logger->warning('Geocoding failed: {message} {cause}', [
                'message' => $exception->getMessage(),
                'cause' => $exception->getPrevious() === null ? '' : '(' . get_class($exception->getPrevious()) . ')',
            ]);

            return new JsonResponse(['success' => false, 'results' => []]);
        }

        // The next form starts with the same service
        if ($service !== '' && $backendUser->getModuleData(self::MODULE_DATA_KEY) !== $service) {
            $backendUser->pushModuleData(self::MODULE_DATA_KEY, $service);
        }

        return new JsonResponse(['success' => true, 'results' => $results]);
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
