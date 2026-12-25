<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SYRADEV\RtSimpleosm\Service\GeocodingService;
use SYRADEV\RtSimpleosm\Utility\Coordinates;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\RequestFactory;

final class GeocodingServiceTest extends TestCase
{
    public static function answers(): array
    {
        return [
            'Photon' => [['features' => [['geometry' => ['coordinates' => [-0.0000515, 51.4779]], 'properties' => ['name' => 'Greenwich']]]]],
            'Nominatim' => [[['lat' => '51.4779', 'lon' => '-0.0000515', 'display_name' => 'Greenwich']]],
        ];
    }

    #[Test]
    #[DataProvider('answers')]
    public function coordinatesNearZeroCanBeSaved(array $answer): void
    {
        $extensionConfiguration = $this->createMock(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturn(['geocodingServiceUrl' => 'https://example.org/?q={address}']);
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->method('request')->willReturn(new JsonResponse($answer));

        $results = (new GeocodingService($requestFactory, $extensionConfiguration))->findCoordinates('Greenwich');

        self::assertSame([['latitude' => '51.4779', 'longitude' => '-0.0000515', 'label' => 'Greenwich']], $results);
        self::assertSame('-0.0000515', Coordinates::normalize($results[0]['longitude'], Coordinates::MAX_LONGITUDE));
    }
}
