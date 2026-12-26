<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\AbstractLogger;
use SYRADEV\RtSimpleosm\Controller\GeocodingController;
use SYRADEV\RtSimpleosm\Service\GeocodingService;
use SYRADEV\RtSimpleosm\Utility\Coordinates;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Http\ServerRequest;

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

    #[Test]
    public function addressIsNotLogged(): void
    {
        $service = $this->createService(new \RuntimeException('Could not connect to https://example.org/?q=Secret%20street'));
        $backendUser = $this->createMock(BackendUserAuthentication::class);
        $backendUser->method('check')->willReturn(true);
        $GLOBALS['BE_USER'] = $backendUser;
        $logger = new class () extends AbstractLogger {
            public string $log = '';

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->log .= $message . implode(' ', array_map('strval', $context));
            }
        };

        $response = (new GeocodingController($service, $logger))->searchAction((new ServerRequest())->withParsedBody(['address' => 'Secret street']));
        unset($GLOBALS['BE_USER']);

        self::assertSame('{"success":false,"results":[]}', (string)$response->getBody());
        self::assertStringContainsString('not reachable', $logger->log);
        self::assertStringContainsString('RuntimeException', $logger->log);
        self::assertStringNotContainsString('Secret', $logger->log);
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
