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
 *  (c) 2026 Regis TEDONE <regis.tedone@gmail.com>, SYRADEV
 *
 ***/

/**
 * Reads coordinates typed by editors
 */
final class Coordinates
{
    public const MAX_LATITUDE = 90;
    public const MAX_LONGITUDE = 180;

    /**
     * @return array{0: float, 1: float}|null latitude and longitude, null if one of them is not valid
     */
    public static function parse(string $latitude, string $longitude): ?array
    {
        $validLatitude = self::normalize($latitude, self::MAX_LATITUDE);
        $validLongitude = self::normalize($longitude, self::MAX_LONGITUDE);

        return $validLatitude === null || $validLongitude === null ? null : [(float)$validLatitude, (float)$validLongitude];
    }

    /**
     * Accepts a comma or a dot as decimal separator
     *
     * @return string|null the value with a dot, null if it is not a coordinate
     */
    public static function normalize(string $value, int $max): ?string
    {
        $value = str_replace(',', '.', trim($value));
        if (preg_match('/^[+-]?\d{1,3}(\.\d+)?$/', $value) !== 1 || abs((float)$value) > $max) {
            return null;
        }

        return $value;
    }
}
