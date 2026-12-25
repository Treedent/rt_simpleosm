<?php

declare(strict_types=1);

use SYRADEV\RtSimpleosm\Controller\GeocodingController;

return [
    'rt_simpleosm_geocode' => [
        'path' => '/rt-simpleosm/geocode',
        'methods' => ['POST'],
        'target' => GeocodingController::class . '::searchAction',
    ],
];
