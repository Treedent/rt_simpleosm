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

use Psr\Http\Message\ServerRequestInterface;

/**
 * Marker icons shared by the TCA of the map records, the frontend and the backend preview
 */
final class MarkerIcons
{
    private const ICON_PATH = 'EXT:rt_simpleosm/Resources/Public/Icons/';

    /** The position is the value stored in the "markericon" field: do not reorder. */
    private const ICONS = [
        'marker-icon.png',
        'map-marker-black.svg',
        'map-marker-blue.svg',
        'map-marker-deepblue.svg',
        'map-marker-green.svg',
        'map-marker-fuchsia.svg',
        'map-marker-orange.svg',
        'map-marker-purple.svg',
        'map-marker-red.svg',
        'map-marker-yellow.svg',
        'map-pin-black.svg',
        'map-pin-blue.svg',
        'map-pin-deepblue.svg',
        'map-pin-green.svg',
        'map-pin-fuchsia.svg',
        'map-pin-orange.svg',
        'map-pin-purple.svg',
        'map-pin-red.svg',
        'map-pin-yellow.svg',
    ];

    public static function getTcaConfiguration(): array
    {
        $items = [];
        foreach (self::ICONS as $value => $icon) {
            $items[] = [
                'label' => 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rt_simpleosm_sosm.markerIcon.' . $value,
                'value' => $value,
                'icon' => self::ICON_PATH . $icon,
            ];
        }

        return [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => $items,
            'fieldWizard' => [
                'selectIcons' => [
                    'disabled' => false,
                ],
            ],
            'default' => 0,
        ];
    }

    /**
     * The icon is read from TCA, so that items added or changed by an integrator are respected.
     */
    public static function getIconUrl(int $markerIcon, ServerRequestInterface $request): string
    {
        $url = PublicResource::getUrl(self::getIcon($markerIcon), $request);

        // The file set by an integrator does not exist
        return $url !== '' ? $url : PublicResource::getUrl(self::ICON_PATH . self::ICONS[0], $request);
    }

    private static function getIcon(int $markerIcon): string
    {
        $items = $GLOBALS['TCA']['tx_rtsimpleosm_domain_model_osm']['columns']['markericon']['config']['items'] ?? [];
        foreach ($items as $item) {
            if ((string)($item['value'] ?? '') === (string)$markerIcon && !empty($item['icon'])) {
                return $item['icon'];
            }
        }

        return self::ICON_PATH . self::ICONS[0];
    }

    public static function getShadowUrl(int $markerIcon, ServerRequestInterface $request): string
    {
        $isPin = str_starts_with(basename(self::getIcon($markerIcon)), 'map-pin-');

        return PublicResource::getUrl(self::ICON_PATH . ($isPin ? 'pin-shadow.svg' : 'marker-shadow.svg'), $request);
    }
}
