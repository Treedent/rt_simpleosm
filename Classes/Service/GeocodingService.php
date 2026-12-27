<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Service;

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

use SYRADEV\RtSimpleosm\Utility\Coordinates;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Finds the coordinates of an address with the online service set in the extension configuration
 *
 * The service answers either in GeoJSON (Photon, swisstopo, Géoplateforme, Nominatim with format=geojson)
 * or with a list of places with "lat" and "lon" (Nominatim with format=jsonv2).
 */
final class GeocodingService
{
    /** Used when the option is not stored yet (extension updated). An empty option disables the service. */
    private const DEFAULT_SERVICE_URL = 'https://photon.komoot.io/api/?limit=5&q={address}';
    private const DEFAULT_SERVICE_HOST = 'photon.komoot.io';
    /** Official services of one country, offered in addition to the default service */
    private const NATIONAL_SERVICE_URLS = [
        'swisstopo' => 'https://api3.geo.admin.ch/rest/services/api/SearchServer?type=locations&origins=address&sr=4326&geometryFormat=geojson&limit=5&searchText={address}',
        'geoplateforme' => 'https://data.geopf.fr/geocodage/search?limit=5&q={address}',
    ];
    private const PLACEHOLDER = '{address}';
    /** Below this score (0 to 1, given by Géoplateforme), the place is most likely in another town */
    private const MINIMUM_SCORE = 0.5;
    private const MAX_RESULTS = 5;
    private const USER_AGENT = 'TYPO3 rt_simpleosm (+https://github.com/Treedent/rt_simpleosm)';

    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly ExtensionConfiguration $extensionConfiguration
    ) {}

    /**
     * @return non-empty-array<string, string> name => host
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     */
    public function getServiceHosts(): array
    {
        return array_map(static fn(string $url): string => (string)parse_url($url, PHP_URL_HOST), $this->getServiceUrls());
    }

    /**
     * An own service is the only one: addresses are not sent to a service that the administrator did not choose
     *
     * @return non-empty-array<string, string> name => URL
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     */
    private function getServiceUrls(): array
    {
        $url = $this->getServiceUrl();

        return parse_url($url, PHP_URL_HOST) === self::DEFAULT_SERVICE_HOST
            ? ['photon' => $url] + self::NATIONAL_SERVICE_URLS
            : ['custom' => $url];
    }

    /**
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     */
    private function getServiceUrl(): string
    {
        return trim((string)($this->extensionConfiguration->get('rt_simpleosm')['geocodingServiceUrl'] ?? self::DEFAULT_SERVICE_URL));
    }

    /**
     * @param string $service one of the names given by getServiceHosts(), the first one if empty
     * @return list<array{latitude: string, longitude: string, label: string}>
     * @throws \RuntimeException if the service is not configured, not reachable or gives an unexpected answer
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     */
    public function findCoordinates(string $address, string $service = ''): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('The geocoding service URL is not valid', 1798110001);
        }
        $urls = $this->getServiceUrls();
        $url = $service === '' ? reset($urls) : ($urls[$service] ?? null);
        if ($url === null) {
            throw new \RuntimeException('The geocoding service is not available', 1798110007);
        }
        $address = $this->normalizeAddress($address);
        if ($address === '') {
            return [];
        }

        try {
            $response = $this->requestFactory->request(
                str_replace(self::PLACEHOLDER, rawurlencode($address), $url),
                'GET',
                [
                    'headers' => ['Accept' => 'application/json', 'User-Agent' => self::USER_AGENT],
                    'timeout' => 10,
                    'http_errors' => false,
                ]
            );
        } catch (\Throwable $exception) {
            throw new \RuntimeException('The geocoding service is not reachable', 1798110002, $exception);
        }
        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException('The geocoding service answered with status ' . $response->getStatusCode(), 1798110003);
        }
        $data = json_decode((string)$response->getBody(), true);
        if (!is_array($data)) {
            throw new \RuntimeException('The geocoding service did not answer in JSON', 1798110004);
        }

        return $this->parse($data);
    }

    /**
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     */
    public function isConfigured(): bool
    {
        $url = $this->getServiceUrl();

        return preg_match('#^https?://#i', $url) === 1 && str_contains($url, self::PLACEHOLDER);
    }

    private function normalizeAddress(string $address): string
    {
        $lines = preg_split('/\R/', strip_tags((string)preg_replace('#<br\s*/?>#i', "\n", $address))) ?: [];

        return implode(', ', array_filter(array_map('trim', $lines), static fn(string $line): bool => $line !== ''));
    }

    /**
     * @param array<mixed> $data
     * @return list<array{latitude: string, longitude: string, label: string}>
     */
    private function parse(array $data): array
    {
        $places = $data['features'] ?? $data;
        if (!is_array($places)) {
            throw new \RuntimeException('The geocoding service gave an unexpected answer', 1798110005);
        }

        $results = [];
        foreach ($places as $place) {
            if (!is_array($place)) {
                continue;
            }
            // GeoJSON gives the longitude first
            $latitude = $place['geometry']['coordinates'][1] ?? $place['lat'] ?? null;
            $longitude = $place['geometry']['coordinates'][0] ?? $place['lon'] ?? null;
            if (!is_numeric($latitude) || !is_numeric($longitude)) {
                continue;
            }
            $latitude = $this->format((float)$latitude);
            $longitude = $this->format((float)$longitude);
            if (Coordinates::parse($latitude, $longitude) === null) {
                continue;
            }
            $properties = $place['properties'] ?? $place;
            if (is_numeric($properties['score'] ?? null) && $properties['score'] < self::MINIMUM_SCORE) {
                continue;
            }
            $results[] = [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'label' => is_array($properties) ? $this->getLabel($properties) : '',
            ];
            if (count($results) === self::MAX_RESULTS) {
                break;
            }
        }

        return $results;
    }

    /**
     * Seven decimals are about one centimetre. A cast to string can give an exponent (-5.15E-5).
     */
    private function format(float $coordinate): string
    {
        return rtrim(rtrim(number_format($coordinate, 7, '.', ''), '0'), '.');
    }

    private function getLabel(array $properties): string
    {
        // A service can give a list, of names in several languages for example
        $text = static fn(string $name): string => is_scalar($properties[$name] ?? null) ? trim((string)$properties[$name]) : '';
        if ($text('display_name') !== '') {
            return $text('display_name');
        }
        if ($text('label') !== '') {
            // swisstopo highlights the town with HTML
            return strip_tags($text('label'));
        }
        $parts = [
            $text('name'),
            trim($text('housenumber') . ' ' . $text('street')),
            trim($text('postcode') . ' ' . $text('city')),
            $text('country'),
        ];

        return implode(', ', array_unique(array_filter($parts, static fn(string $part): bool => $part !== '')));
    }
}
