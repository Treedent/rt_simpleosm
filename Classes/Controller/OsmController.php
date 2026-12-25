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
use SYRADEV\RtSimpleosm\Utility\MarkerIcons;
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

        $markers = $this->osmRepository->findBySelection((string)($this->settings['MapRecord'] ?? ''));
        if ($markers === []) {
            $this->pageRenderer->addCssFile(self::CSS_PATH . 'osmalert.css');
            $this->view->assign('noValidMapRecordSelected', true);

            return $this->htmlResponse();
        }

        $displayZoomButtons = !empty($this->settings['DisplayZoomButtons']);
        $displayFullScreenButton = !empty($this->settings['DisplayFullScreenButton']);
        $displayMiniMap = !empty($this->settings['DisplayMiniMap']);
        $displayCaptionMenu = !empty($this->settings['DisplayCaptionMenu']);
        $scrollWheelZoom = !empty($this->settings['ScrollWheelZoom']);
        $zoom = (int)($this->settings['Zoom'] ?? 16);
        $popupOptions = (int)($this->settings['PopupOptions'] ?? 0);

        // Uid of the current content element
        $cUid = (int)($this->request->getAttribute('currentContentObject')?->data['uid'] ?? 0);

        // Define map style
        switch ((int)($this->settings['MapStyle'] ?? 0)) {
            //  OpenStreetMap Mapnik
            default:
            case 0:
                $tileLayer   = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
                $attribution = '{ attribution: \'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $minZoom     = 0;
                $maxZoom     = 18;
                break;

            // OpenStreetMap black and white
            case 1:
                $tileLayer   = 'https://tiles.wmflabs.org/bw-mapnik/{z}/{x}/{y}.png';
                $attribution = '{ attribution: \'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $minZoom     = 0;
                $maxZoom     = 18;
                break;

            // OpenStreetMap hot
            case 2:
                $tileLayer   = 'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png';
                $attribution = '{ attribution: \'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, Tiles style by <a href="https://www.hotosm.org/" target="_blank">Humanitarian OpenStreetMap Team</a> hosted by <a href="https://openstreetmap.fr/" target="_blank">OpenStreetMap France</a>\'}';
                $minZoom     = 1;
                $maxZoom     = 18;
                break;

            // Stamen Design toner light
            case 3:
                $tileLayer   = 'https://stamen-tiles-{s}.a.ssl.fastly.net/toner-lite/{z}/{x}/{y}{r}.png';
                $attribution = '{ attribution: \'Map tiles by <a href="http://stamen.com">Stamen Design</a>, <a href="http://creativecommons.org/licenses/by/3.0">CC BY 3.0</a> &mdash; Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $minZoom     = 0;
                $maxZoom     = 18;
                break;

            // Stamen Design terrain
            case 4:
                $tileLayer   = 'https://stamen-tiles-{s}.a.ssl.fastly.net/terrain/{z}/{x}/{y}{r}.png';
                $attribution = '{ attribution: \'Map tiles by <a href="http://stamen.com">Stamen Design</a>, <a href="http://creativecommons.org/licenses/by/3.0">CC BY 3.0</a> &mdash; Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $minZoom     = 0;
                $maxZoom     = 17;
                break;

            // Stamen Design watercolor + Hydda roads and labels
            case 5:
                $tileLayer    = 'https://stamen-tiles-{s}.a.ssl.fastly.net/watercolor/{z}/{x}/{y}.png';
                $attribution  = '{ attribution: \'Map tiles by <a href="http://stamen.com">Stamen Design</a>, <a href="http://creativecommons.org/licenses/by/3.0">CC BY 3.0</a> &mdash; Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $tileLayer2   = 'https://{s}.tile.openstreetmap.se/hydda/roads_and_labels/{z}/{x}/{y}.png';
                $attribution2 = '{ attribution: \'Tiles courtesy of <a href="http://openstreetmap.se/" target="_blank">OpenStreetMap Sweden</a> &mdash; Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $minZoom      = 1;
                $maxZoom      = 16;
                break;

            // MTB Map (Europe only)
            case 6:
                $tileLayer   = 'http://tile.mtbmap.cz/mtbmap_tiles/{z}/{x}/{y}.png';
                $attribution = '{ attribution: \'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &amp; USGS\'}';
                $minZoom     = 1;
                $maxZoom     = 18;
                break;

            // ESRI World Street Map
            case 7:
                $tileLayer   = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}';
                $attribution = '{ attribution: \'Tiles &copy; Esri &mdash; Source: Esri, DeLorme, NAVTEQ, USGS, Intermap, iPC, NRCAN, Esri Japan, METI, Esri China (Hong Kong), Esri (Thailand), TomTom, 2012\'}';
                $minZoom     = 0;
                $maxZoom     = 18;
                break;

            // Carto DB Positron
            case 8:
                $tileLayer   = 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png';
                $attribution = '{ attribution: \'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>\'}';
                $minZoom     = 0;
                $maxZoom     = 18;
                break;

            // Hydda full
            case 9:
                $tileLayer   = 'https://{s}.tile.openstreetmap.se/hydda/full/{z}/{x}/{y}.png';
                $attribution = '{ attribution: \'Tiles courtesy of <a href="http://openstreetmap.se/" target="_blank">OpenStreetMap Sweden</a> &mdash; Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $minZoom     = 0;
                $maxZoom     = 18;
                break;

            // ESRI world imagery + Stamen toner labels
            case 10:
                $tileLayer    = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
                $attribution  = '{ attribution: \'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community\'}';
                $tileLayer2   = 'https://stamen-tiles-{s}.a.ssl.fastly.net/toner-labels/{z}/{x}/{y}{r}.png';
                $attribution2 = '{ attribution: \'Map labels by <a href="http://stamen.com">Stamen Design</a>\'}';
                $minZoom      = 0;
                $maxZoom      = 18;
                break;

            // OpenStreetMap Deutschland
            case 11:
                $tileLayer   = 'https://{s}.tile.openstreetmap.de/tiles/osmde/{z}/{x}/{y}.png';
                $attribution = '{ attribution: \'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $minZoom     = 0;
                $maxZoom     = 18;
                break;

            // OpenStreetMap France
            case 12:
                $tileLayer   = 'https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png';
                $attribution = '{ attribution: \'&copy; Openstreetmap France | &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $minZoom     = 0;
                $maxZoom     = 18;
                break;

            // OpenTopoMap
            case 13:
                $tileLayer   = 'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png';
                $attribution = '{ attribution: \'Map data: &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, <a href="http://viewfinderpanoramas.org">SRTM</a> | Map style: &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (<a href="https://creativecommons.org/licenses/by-sa/3.0/">CC-BY-SA</a>)\'}';
                $minZoom     = 0;
                $maxZoom     = 17;
                break;

            // OpenMapSurfer Roads
            case 14:
                $tileLayer   = 'https://maps.heigit.org/openmapsurfer/tiles/roads/webmercator/{z}/{x}/{y}.png';
                $attribution = '{ attribution: \'Imagery from <a href="http://giscience.uni-hd.de/">GIScience Research Group @ University of Heidelberg</a> &mdash; Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors\'}';
                $minZoom     = 0;
                $maxZoom     = 18;
                break;
        }

        $this->addAssets($displayFullScreenButton, $displayMiniMap, $displayCaptionMenu);
        $this->pageRenderer->addCssInlineBlock(
            'mapCss_' . $cUid,
            '#map_' . $cUid . ' {'
            . ' width: ' . $this->sanitizeCssValue('MapWidth', '100%') . ';'
            . ' height: ' . $this->sanitizeCssValue('MapHeight', '400px') . ';'
            . ' border-radius: ' . $this->sanitizeCssValue('BorderRadiusMap', '0') . ';'
            . ' }',
            true
        );

        $map = 'window[\'map_' . $cUid . '\']';
        $mapMarkers = 'window[\'mapMarkers_' . $cUid . '\']';

        // Define map and tile layer 1
        $mapConf = $this->encode([
            'zoomControl' => false,
            'minZoom' => $minZoom,
            'maxZoom' => $maxZoom,
            'animate' => true,
            'scrollWheelZoom' => $scrollWheelZoom,
        ]);
        $leafletScript = '
            ' . $map . ' = new L.map(\'map_' . $cUid . '\', ' . $mapConf . ');
            L.tileLayer(\'' . $tileLayer . '\', ' . $attribution . ').addTo(' . $map . ');
        ';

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

        // Add tile layer 2
        if (!empty($tileLayer2) && !empty($attribution2)) {
            $leafletScript .= '
                L.tileLayer(\'' . $tileLayer2 . '\', ' . $attribution2 . ').addTo(' . $map . ');
            ';
        }

        // Add markers
        $markersData = array_map(fn(Osm $marker): array => [
            'latlng' => [(float)$marker->getLatitude(), (float)$marker->getLongitude()],
            'popup' => $this->getPopupContent($marker, $popupOptions),
            'icon' => MarkerIcons::getIconUrl($marker->getMarkericon()),
            'shadow' => MarkerIcons::getShadowUrl($marker->getMarkericon()),
        ], $markers);
        $leafletScript .= '
            let group_' . $cUid . ' = new L.featureGroup([]);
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
            $leafletScript .= '
                new L.Control.MiniMap(new L.TileLayer(\'' . $tileLayer . '\'), {toggleDisplay: true}).addTo(' . $map . ');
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
            $leafletScript .= '
                document.querySelectorAll(\'[id^="mapMarker-' . $cUid . '-"]\').forEach(function(captionLink, index) {
                    captionLink.addEventListener("click", function() {
                        ' . $mapMarkers . '[index].openPopup();
                        ' . $map . '.setView(' . $mapMarkers . '[index].getLatLng());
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
    private function addAssets(bool $fullScreen, bool $miniMap, bool $captionMenu): void
    {
        $useCdn = !empty($this->extensionConfiguration->get('rt_simpleosm')['useCdn']);
        $compress = !$useCdn;

        $this->pageRenderer->addCssLibrary(
            $useCdn ? 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/leaflet.min.css' : self::CSS_PATH . 'leaflet.min.css',
            compress: $compress,
            forceOnTop: true,
            excludeFromConcatenation: true
        );
        $this->pageRenderer->addJsFooterLibrary(
            'leafletJS',
            $useCdn ? 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/leaflet.min.js' : self::JS_PATH . 'leaflet.min.js',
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

        if ($captionMenu) {
            $this->pageRenderer->addCssFile(self::CSS_PATH . 'captionmenu.css');
        }
    }

    /**
     * Returns marker popup content
     */
    private function getPopupContent(Osm $marker, int $popupOptions): string
    {
        if ($popupOptions < 2) {
            return '';
        }
        $popupContent = $marker->getTitle();
        if ($popupOptions === 3) {
            $popupContent .= '<br />' . nl2br($marker->getAddress());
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

    private function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    private function translate(string $key): string
    {
        return (string)LocalizationUtility::translate($key, 'RtSimpleosm');
    }
}
