<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Controller;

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

use Psr\Http\Message\ResponseInterface;
use SYRADEV\RtSimpleosm\Domain\Model\Osm;
use SYRADEV\RtSimpleosm\Domain\Repository\OsmRepository;
use SYRADEV\RtSimpleosm\Utility\Coordinates;
use SYRADEV\RtSimpleosm\Utility\MarkerIcons;
use SYRADEV\RtSimpleosm\Utility\TileProviders;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * OsmController
 */
class OsmController extends ActionController
{
    private const CSS_PATH = 'EXT:rt_simpleosm/Resources/Public/Css/';
    private const JS_PATH = 'EXT:rt_simpleosm/Resources/Public/JavaScript/';

    public function __construct(
        protected readonly OsmRepository $osmRepository,
        protected readonly PageRenderer $pageRenderer,
        protected readonly ExtensionConfiguration $extensionConfiguration
    ) {}

    /**
     * action displayMap
     */
    public function displayMapAction(): ResponseInterface
    {
        // Skip rendering of the map if settings are not provided
        if (empty($this->settings)) {
            return $this->htmlResponse('');
        }

        // The page is rendered again when a map record is changed, added or translated, wherever it is stored
        $this->request->getAttribute('frontend.controller')?->addCacheTags([OsmRepository::MAP_TABLE, OsmRepository::TT_ADDRESS_TABLE]);

        // Markers without valid coordinates cannot be displayed
        $markers = array_values(array_filter(
            $this->osmRepository->findBySelection((string)($this->settings['MapRecord'] ?? '')),
            static fn(Osm $marker): bool => Coordinates::parse($marker->getLatitude(), $marker->getLongitude()) !== null
        ));
        if ($markers === []) {
            $this->pageRenderer->addCssFile(self::CSS_PATH . 'osmalert.css');
            $this->view->assign('noValidMapRecordSelected', true);

            return $this->htmlResponse();
        }

        $displayZoomButtons = !empty($this->settings['DisplayZoomButtons']);
        $displayFullScreenButton = !empty($this->settings['DisplayFullScreenButton']);
        $displayMiniMap = !empty($this->settings['DisplayMiniMap']);
        $displayCaptionMenu = !empty($this->settings['DisplayCaptionMenu']);
        $clusterMarkers = !empty($this->settings['ClusterMarkers']);
        $gestureHandling = !empty($this->settings['GestureHandling']);
        $scrollWheelZoom = !empty($this->settings['ScrollWheelZoom']);
        $zoom = (int)($this->settings['Zoom'] ?? 16);
        $popupOptions = (int)($this->settings['PopupOptions'] ?? 0);

        // Uid of the current content element
        $cUid = (int)($this->request->getAttribute('currentContentObject')?->data['uid'] ?? 0);

        $tileProvider = TileProviders::get((int)($this->settings['MapStyle'] ?? 0));

        $this->addAssets($displayFullScreenButton, $displayMiniMap, $displayCaptionMenu, $clusterMarkers, $gestureHandling);
        $this->pageRenderer->addCssInlineBlock(
            'mapCss_' . $cUid,
            '#map_' . $cUid . ' {'
            . ' width: ' . $this->sanitizeCssValue('MapWidth', '100%') . ';'
            . ' height: ' . $this->sanitizeCssValue('MapHeight', '400px') . ';'
            . ' border-radius: ' . $this->sanitizeCssValue('BorderRadiusMap', '0') . ';'
            . ' }',
            true
        );

        $this->pageRenderer->addCssInlineBlock(
            'rtSimpleosmGreyscale',
            '.' . TileProviders::GREYSCALE_CLASS . ' { filter: grayscale(1); }',
            true
        );

        $map = 'window[\'map_' . $cUid . '\']';
        $mapMarkers = 'window[\'mapMarkers_' . $cUid . '\']';

        // Define map and tile layers
        $mapOptions = [
            'zoomControl' => false,
            'minZoom' => $tileProvider['minZoom'],
            'maxZoom' => $tileProvider['maxZoom'],
            'animate' => true,
            'scrollWheelZoom' => $scrollWheelZoom,
        ];
        if ($gestureHandling) {
            $mapOptions['gestureHandling'] = true;
            $mapOptions['gestureHandlingOptions'] = [
                // The plugin would otherwise follow the language of the browser instead of the page
                'text' => [
                    'touch' => $this->translate('map.label.gestureTouch'),
                    'scroll' => $this->translate('map.label.gestureScroll'),
                    'scrollMac' => $this->translate('map.label.gestureScrollMac'),
                ],
                'duration' => 1000,
            ];
        }
        $leafletScript = '
            ' . $map . ' = new L.map(\'map_' . $cUid . '\', ' . $this->encode($mapOptions) . ');
            ' . $map . '.attributionControl.setPrefix(\'<a href="https://leafletjs.com">Leaflet</a>\');
        ';
        foreach ($tileProvider['layers'] as [$tileUrl, $tileOptions]) {
            $leafletScript .= '
                L.tileLayer(' . $this->encode($tileUrl) . ', ' . $this->encode((object)$tileOptions) . ').addTo(' . $map . ');
            ';
        }

        // Zoom control options
        if ($displayZoomButtons) {
            $zoomOptions = $this->encode([
                'zoomInTitle' => $this->translate('map.label.zoomIn'),
                'zoomOutTitle' => $this->translate('map.label.zoomOut'),
                'position' => 'topleft',
            ]);
            $leafletScript .= '
                L.control.zoom(' . $zoomOptions . ').addTo(' . $map . ');
            ';
        }

        // Add markers
        $markersData = array_map(fn(Osm $marker): array => [
            'latlng' => Coordinates::parse($marker->getLatitude(), $marker->getLongitude()),
            'popup' => $this->getPopupContent($marker, $popupOptions),
            'icon' => MarkerIcons::getIconUrl($marker->getMarkericon()),
            'shadow' => MarkerIcons::getShadowUrl($marker->getMarkericon()),
        ], $markers);
        $group = $clusterMarkers
            ? 'new L.MarkerClusterGroup({clusterLabel: function(cluster) { return ' . $this->encode($this->translate('map.label.cluster')) . '.replace("%s", cluster.getChildCount()); }})'
            : 'new L.featureGroup([])';
        $leafletScript .= '
            let group_' . $cUid . ' = ' . $group . ';
            ' . $mapMarkers . ' = [];
            for (const marker of ' . $this->encode($markersData) . ') {
                let LeafIcon = L.Icon.extend({ options: { shadowUrl: marker.shadow, iconSize: [25, 41], shadowSize: [60, 74], iconAnchor: [12, 41], shadowAnchor: [31, 51], popupAnchor: [0, -40] } });
                let customMarker = new LeafIcon({iconUrl: marker.icon});
                let mapMarker = new L.marker(marker.latlng, {icon: customMarker});
                ' . ($popupOptions > 1 ? 'mapMarker.bindPopup(marker.popup);' : '') . '
                group_' . $cUid . '.addLayer(mapMarker);
                ' . $mapMarkers . '.push(mapMarker);
            }
            ' . $map . '.fitBounds(group_' . $cUid . '.getBounds(), {padding: [25,25], maxZoom: ' . $zoom . '})' . ($popupOptions > 0 ? '.addLayer(group_' . $cUid . ')' : '') . ';
        ';

        if ($displayMiniMap) {
            [$tileUrl, $tileOptions] = $tileProvider['layers'][0];
            $leafletScript .= '
                new L.Control.MiniMap(new L.TileLayer(' . $this->encode($tileUrl) . ', ' . $this->encode((object)$tileOptions) . '), {toggleDisplay: true}).addTo(' . $map . ');
            ';
        }

        // Add full screen button
        if ($displayFullScreenButton) {
            $fullscreenOptions = $this->encode([
                'title' => [
                    'false' => $this->translate('map.label.viewFullscreen'),
                    'true' => $this->translate('map.label.exitFullscreen'),
                ],
            ]);
            $leafletScript .= '
                ' . $map . '.addControl(new L.Control.Fullscreen(' . $fullscreenOptions . '));
            ';
        }

        // Add external caption menu
        if ($displayCaptionMenu) {
            // A marker inside a cluster has to be revealed before its popup can be opened
            $showMarker = $clusterMarkers
                ? 'group_' . $cUid . '.zoomToShowLayer(' . $mapMarkers . '[index], function() { ' . $mapMarkers . '[index].openPopup(); });'
                : $mapMarkers . '[index].openPopup(); ' . $map . '.setView(' . $mapMarkers . '[index].getLatLng());';
            $leafletScript .= '
                document.querySelectorAll(\'[id^="mapMarker-' . $cUid . '-"]\').forEach(function(captionLink, index) {
                    captionLink.addEventListener("click", function() {
                        ' . $showMarker . '
                        this.blur();
                    });
                });
            ';
            $this->view->assignMultiple([
                'displayCaptionMenu' => '1',
                'popupOptions' => $popupOptions,
                'markersMenuItems' => array_map(static fn(Osm $marker): array => [
                    'muid' => $marker->getMapmarkeruid(),
                    'icon' => MarkerIcons::getIconUrl($marker->getMarkericon()),
                    'title' => $marker->getTitle(),
                ], $this->osmRepository->setMapMarkersUids($markers, $cUid)),
            ]);
        }

        // Renders map leaflet script
        $this->pageRenderer->addJsFooterInlineCode('leafletScript_' . $cUid, $leafletScript, true);
        $this->view->assign('cUid', $cUid);

        return $this->htmlResponse();
    }

    /**
     * Loads Leaflet and its plugins, from a CDN or from the extension
     */
    private function addAssets(bool $fullScreen, bool $miniMap, bool $captionMenu, bool $clusterMarkers, bool $gestureHandling): void
    {
        $useCdn = !empty($this->extensionConfiguration->get('rt_simpleosm')['useCdn']);
        $compress = !$useCdn;

        $this->pageRenderer->addCssLibrary(
            $useCdn ? 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css' : self::CSS_PATH . 'leaflet.min.css',
            compress: $compress,
            forceOnTop: true,
            excludeFromConcatenation: true
        );
        $this->pageRenderer->addJsFooterLibrary(
            'leafletJS',
            $useCdn ? 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js' : self::JS_PATH . 'leaflet.min.js',
            compress: $compress,
            forceOnTop: true,
            excludeFromConcatenation: true
        );

        if ($fullScreen) {
            $this->pageRenderer->addCssFile(
                $useCdn ? 'https://api.mapbox.com/mapbox.js/plugins/leaflet-fullscreen/v1.0.1/leaflet.fullscreen.css' : self::CSS_PATH . 'leaflet.fullscreen.min.css',
                compress: $compress,
                excludeFromConcatenation: true
            );
            $this->pageRenderer->addJsFooterLibrary(
                'leafletFullscreenJS',
                $useCdn ? 'https://api.mapbox.com/mapbox.js/plugins/leaflet-fullscreen/v1.0.1/Leaflet.fullscreen.min.js' : self::JS_PATH . 'Leaflet.fullscreen.min.js',
                compress: $compress,
                excludeFromConcatenation: true
            );
        }

        if ($miniMap) {
            $this->pageRenderer->addCssFile(
                $useCdn ? 'https://cdnjs.cloudflare.com/ajax/libs/leaflet-minimap/3.6.1/Control.MiniMap.min.css' : self::CSS_PATH . 'Control.MiniMap.min.css',
                compress: $compress,
                excludeFromConcatenation: true
            );
            $this->pageRenderer->addJsFooterLibrary(
                'leafletMiniMapJS',
                $useCdn ? 'https://cdnjs.cloudflare.com/ajax/libs/leaflet-minimap/3.6.1/Control.MiniMap.min.js' : self::JS_PATH . 'Control.MiniMap.min.js',
                compress: $compress,
                excludeFromConcatenation: true
            );
        }

        if ($clusterMarkers) {
            $this->pageRenderer->addCssFile(
                $useCdn ? 'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/2.0.0/MarkerCluster.Default.min.css' : self::CSS_PATH . 'MarkerCluster.min.css',
                compress: $compress,
                excludeFromConcatenation: true
            );
            $this->pageRenderer->addJsFooterLibrary(
                'leafletMarkerClusterJS',
                $useCdn ? 'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/2.0.0/leaflet.markercluster-global.min.js' : self::JS_PATH . 'leaflet.markercluster.min.js',
                compress: $compress,
                excludeFromConcatenation: true
            );
        }

        if ($gestureHandling) {
            $this->pageRenderer->addCssFile(
                $useCdn ? 'https://cdn.jsdelivr.net/npm/leaflet-gesture-handling@1.2.2/dist/leaflet-gesture-handling.min.css' : self::CSS_PATH . 'leaflet-gesture-handling.min.css',
                compress: $compress,
                excludeFromConcatenation: true
            );
            $this->pageRenderer->addJsFooterLibrary(
                'leafletGestureHandlingJS',
                $useCdn ? 'https://cdn.jsdelivr.net/npm/leaflet-gesture-handling@1.2.2/dist/leaflet-gesture-handling.min.js' : self::JS_PATH . 'leaflet-gesture-handling.min.js',
                compress: $compress,
                excludeFromConcatenation: true
            );
        }

        if ($captionMenu) {
            $this->pageRenderer->addCssFile(self::CSS_PATH . 'captionmenu.css');
        }
    }

    /**
     * Returns marker popup content: Leaflet inserts it as HTML
     */
    private function getPopupContent(Osm $marker, int $popupOptions): string
    {
        if ($popupOptions < 2) {
            return '';
        }
        $popupContent = htmlspecialchars($marker->getTitle());
        if ($popupOptions === 3) {
            $popupContent .= '<br />' . nl2br(htmlspecialchars($marker->getAddress()));
        }

        return trim(str_replace(["\n", "\r"], '', $popupContent));
    }

    /**
     * Keeps a dimension entered by an editor from leaving its CSS declaration
     */
    private function sanitizeCssValue(string $setting, string $default): string
    {
        $value = trim((string)preg_replace('#[^\w\s.,%()+*/-]#', '', (string)($this->settings[$setting] ?? '')));

        return $value === '' ? $default : $value;
    }

    private function encode(mixed $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    private function translate(string $key): string
    {
        return (string)LocalizationUtility::translate($key, 'RtSimpleosm');
    }
}
