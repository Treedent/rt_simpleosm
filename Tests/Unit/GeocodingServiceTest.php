<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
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
        $results = $this->createService(new JsonResponse($answer))->findCoordinates('Greenwich');

        self::assertSame([['latitude' => '51.4779', 'longitude' => '-0.0000515', 'label' => 'Greenwich']], $results);
        self::assertSame('-0.0000515', Coordinates::normalize($results[0]['longitude'], Coordinates::MAX_LONGITUDE));
    }

    public static function unusualAnswers(): array
    {
        $place = ['geometry' => ['coordinates' => [6.1, 46.2]]];
        $found = static fn(string $label): array => [['latitude' => '46.2', 'longitude' => '6.1', 'label' => $label]];

        return [
            'names in several languages' => [['features' => [$place + ['properties' => ['name' => ['fr' => 'Lac'], 'city' => 'Town']]]], $found('Town')],
            'number' => [['features' => [$place + ['properties' => ['name' => 12]]]], $found('12')],
            'text instead of properties' => [['features' => [$place + ['properties' => 'x']]], $found('')],
            'no properties' => [['features' => [$place + ['properties' => null]]], $found('')],
            'impossible coordinates' => [['features' => [['geometry' => ['coordinates' => [6.1, 146.2]], 'properties' => []]]], []],
            'error message' => [['message' => 'bad request'], []],
        ];
    }

    #[Test]
    #[DataProvider('unusualAnswers')]
    public function unusualAnswersAreAccepted(array $answer, array $expected): void
    {
        self::assertSame($expected, $this->createService(new JsonResponse($answer))->findCoordinates('x'));
    }

    #[Test]
    public function answerWithoutListOfPlacesIsAnError(): void
    {
        $this->expectExceptionCode(1798110005);

        $this->createService(new JsonResponse(['features' => 'x']))->findCoordinates('x');
    }

    private function createService(ResponseInterface|\Throwable $answer): GeocodingService
    {
        $extensionConfiguration = $this->createMock(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturn(['geocodingServiceUrl' => 'https://example.org/?q={address}']);
        $requestFactory = $this->createMock(RequestFactory::class);
        $request = $requestFactory->method('request');
        $answer instanceof \Throwable ? $request->willThrowException($answer) : $request->willReturn($answer);

        return new GeocodingService($requestFactory, $extensionConfiguration);
    }
}
