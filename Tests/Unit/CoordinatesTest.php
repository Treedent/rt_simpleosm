<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SYRADEV\RtSimpleosm\Utility\Coordinates;

final class CoordinatesTest extends TestCase
{
    public static function values(): array
    {
        return [
            'dot' => ['46.2044', '46.2044'],
            'comma' => [' 46,2044 ', '46.2044'],
            'limit' => ['-90', '-90'],
            'out of range' => ['90.1', null],
            'text' => ['6.1 E', null],
            'pair' => ['46.2, 6.1', null],
            'exponent' => ['-5.15E-5', null],
            'empty' => ['', null],
        ];
    }

    #[Test]
    #[DataProvider('values')]
    public function latitudeIsNormalized(string $value, ?string $expected): void
    {
        self::assertSame($expected, Coordinates::normalize($value, Coordinates::MAX_LATITUDE));
    }
}
