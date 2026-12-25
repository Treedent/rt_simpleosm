<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Evaluation;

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

use SYRADEV\RtSimpleosm\Utility\Coordinates;

final class LongitudeEvaluation extends AbstractCoordinateEvaluation
{
    protected function getMaximum(): int
    {
        return Coordinates::MAX_LONGITUDE;
    }
}
