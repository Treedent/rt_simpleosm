<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Controller;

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

use Doctrine\DBAL\Exception;
use Psr\Http\Message\ResponseInterface;
use SYRADEV\RtSimpleosm\Domain\Model\Osm;
use SYRADEV\RtSimpleosm\Domain\Repository\OsmRepository;
use SYRADEV\RtSimpleosm\Service\MapCounter;
use SYRADEV\RtSimpleosm\Utility\Coordinates;
use SYRADEV\RtSimpleosm\Utility\MarkerIcons;
use SYRADEV\RtSimpleosm\Utility\TileProviders;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Persistence\Exception\InvalidQueryException;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * OsmController
 */
class OsmController extends ActionController
{
    private const CSS_PATH = 'EXT:rt_simpleosm/Resources/Public/Css/';
    private const JS_PATH = 'EXT:rt_simpleosm/Resources/Public/JavaScript/';

    /**
     * Leaflet and its plugins: file in the extension, URL and integrity hash of the same version on a CDN.
     * The hash has to be updated together with the URL, otherwise browsers refuse the file.
     */
    private const LIBRARIES = [
        'leaflet' => [
            'css' => ['leaflet.min.css', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css', 'sha384-c6Rcwz4e4CITMbu/NBmnNS8yN2sC3cUElMEMfP3vqqKFp7GOYaaBBCqmaWBjmkjb'],
            'js' => ['leaflet.min.js', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js', 'sha384-NElt3Op+9NBMCYaef5HxeJmU4Xeard/Lku8ek6hoPTvYkQPh3zLIrJP7KiRocsxO'],
        ],
        'fullscreen' => [
            'css' => ['leaflet.fullscreen.min.css', 'https://api.mapbox.com/mapbox.js/plugins/leaflet-fullscreen/v1.0.1/leaflet.fullscreen.css', 'sha384-t17w2haSDwLp3KSAOHF7+VI9q2maRMLDhnIyU/JasjeWyxcN3YOcrD7T95CiJSWE'],
            'js' => ['Leaflet.fullscreen.min.js', 'https://api.mapbox.com/mapbox.js/plugins/leaflet-fullscreen/v1.0.1/Leaflet.fullscreen.min.js', 'sha384-btJhAWztz7ttA6ibFC5ppM39nkCPK6CWzRVmsaLcDn37mA3x1TzF1DbFwa6tJpTN'],
        ],
        'miniMap' => [
            'css' => ['Control.MiniMap.min.css', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet-minimap/3.6.1/Control.MiniMap.min.css', 'sha384-fJfuZkkcvs8WaA4EwtvOnAdWCnya8UJs3liz2V87teR6CERxOgK/sAs+Qtemadnv'],
            'js' => ['Control.MiniMap.min.js', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet-minimap/3.6.1/Control.MiniMap.min.js', 'sha384-s+UjUz5AYaOKTypfMOTUwRsgophnJbGXlggAD/BqTA1iRFjRK9IK0FOddzOe0b4N'],
        ],
        'markerCluster' => [
            'css' => ['MarkerCluster.min.css', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/2.0.0/MarkerCluster.Default.min.css', 'sha384-0rFyUzq7pHwgFO4oNMgKGvzYb4TkAaLcMuveHhrG+OVp3w5ebs1Y/GZcdwJbjbVr'],
            'js' => ['leaflet.markercluster.min.js', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/2.0.0/leaflet.markercluster-global.min.js', 'sha384-U5qFvEu5ZMOtmrFNTJV1e8DveyP1NLx/zrM8l+/Cdsg1DRKMsC79wSWaqlC6Ajit'],
        ],
        'gestureHandling' => [
            'css' => ['leaflet-gesture-handling.min.css', 'https://cdn.jsdelivr.net/npm/leaflet-gesture-handling@1.2.2/dist/leaflet-gesture-handling.min.css', 'sha384-IKK988kZjVpx+y4Iqax/6yU7EVQx/sHewAKb/iqDCb9tCtgy25bGk5ZINDla9rgv'],
            'js' => ['leaflet-gesture-handling.min.js', 'https://cdn.jsdelivr.net/npm/leaflet-gesture-handling@1.2.2/dist/leaflet-gesture-handling.min.js', 'sha384-TqJpQ0URK8MzCC4s3ekivmwQmVfay3oiXhBt/Vl5nViiMrO7+rdFTc5VKDeUuto8'],
        ],
    ];

    public function __construct(
        protected readonly OsmRepository $osmRepository,
        protected readonly PageRenderer $pageRenderer,
        protected readonly ExtensionConfiguration $extensionConfiguration,
        protected readonly MapCounter $mapCounter,
        protected readonly Context $context
    ) {}

    /**
     * action displayMap
     * @return ResponseInterface
     * @throws AspectNotFoundException
     * @throws \JsonException
     * @throws Exception
     * @throws InvalidQueryException
     */
    public function displayMapAction(): ResponseInterface
    {
        // Skip rendering of the map if settings are not provided
        if (empty($this->settings)) {
            return $this->htmlResponse('');
        }

        $selection = (string)($this->settings['MapRecord'] ?? '');

        // The page is rendered again when a record of the selected tables is changed, added or translated, wherever it is stored
        $cacheDataCollector = $this->request->getAttribute('frontend.cache.collector');
        $cacheDataCollector?->addCacheTags(
            ...array_map(static fn(string $table): CacheTag => new CacheTag($table), $this->osmRepository->getSelectedTables($selection))
        );

        $nextChange = $this->osmRepository->findNextVisibilityChange($selection, (int)$this->context->getPropertyFromAspect('date', 'accessTime'));
        if ($nextChange !== null) {
            // Start and end times are compared with the current minute
            $nextChange = (int)ceil($nextChange / 60) * 60;
            $now = (int)$this->context->getPropertyFromAspect('date', 'timestamp');
            $cacheDataCollector?->restrictMaximumLifetime(max(1, $nextChange - $now));
        }

        // Markers without valid coordinates cannot be displayed
        $markers = array_values(array_filter(
            $this->osmRepository->findBySelection($selection, $this->request),
            static fn(Osm $marker): bool => Coordinates::parse($marker->getLatitude(), $marker->getLongitude()) !== null
        ));
        if ($markers === []) {
            $contentObject = $this->request->getAttribute('currentContentObject');
            if ($contentObject?->getUserObjectType() === ContentObjectRenderer::OBJECTTYPE_USER) {
                // The page cache is shared with visitors: the plugin is called again, without cache, to show the message to editors only
                $contentObject->convertToUserIntObject();

                return $this->htmlResponse('');
            }
            if (!$this->context->getPropertyFromAspect('backend.user', 'isLoggedIn')) {
                return $this->htmlResponse('');
            }
            $this->pageRenderer->addCssFile(self::CSS_PATH . 'osmalert.css');
            $this->pageRenderer->addJsFooterInlineCode(
                'rtSimpleosmAlert',
                'document.querySelectorAll(".osmalert .closebtn").forEach(function(button) { button.addEventListener("click", function() { button.parentElement.remove(); }); });',
                useNonce: true
            );
            $this->view->assign('noValidMapRecordSelected', true);

            return $this->htmlResponse();
        }

        $displayZoomButtons = !empty($this->settings['DisplayZoomButtons']);
        $displayFullScreenButton = !empty($this->settings['DisplayFullScreenButton']);
        $displaySatelliteButton = !empty($this->settings['DisplaySatelliteButton']);
        $displayMiniMap = !empty($this->settings['DisplayMiniMap']);
        $displayCaptionMenu = !empty($this->settings['DisplayCaptionMenu']);
        $clusterMarkers = !empty($this->settings['ClusterMarkers']);
        $gestureHandling = !empty($this->settings['GestureHandling']);
        $scrollWheelZoom = !empty($this->settings['ScrollWheelZoom']);
        $zoom = (int)($this->settings['Zoom'] ?? 16);
        $popupOptions = (int)($this->settings['PopupOptions'] ?? 0);

        $cUid = $this->getMapId();

        $mapStyle = (int)($this->settings['MapStyle'] ?? 0);
        $tileProvider = TileProviders::get($mapStyle);

        $this->addAssets($displayFullScreenButton, $displaySatelliteButton, $displayMiniMap, $displayCaptionMenu, $clusterMarkers, $gestureHandling);
        $this->pageRenderer->addCssInlineBlock(
            'mapCss_' . $cUid,
            '#map_' . $cUid . ' {'
            . ' width: ' . $this->sanitizeCssValue('MapWidth', '100%') . ';'
            . ' height: ' . $this->sanitizeCssValue('MapHeight', '400px') . ';'
            . ' border-radius: ' . $this->sanitizeCssValue('BorderRadiusMap', '0') . ';'
            . ' }'
            // The caption menu is as wide as its map
            . ' #map_' . $cUid . ' + .mapCaptionMenu { width: ' . $this->sanitizeCssValue('MapWidth', '100%') . '; }',
            true,
            useNonce: true
        );

        $this->pageRenderer->addCssInlineBlock(
            'rtSimpleosmGreyscale',
            '.' . TileProviders::GREYSCALE_CLASS . ' { filter: grayscale(1); }',
            true,
            useNonce: true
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
        $leafletScript .= '
            const tileLayers_' . $cUid . ' = ' . $this->getTileLayersScript($tileProvider['layers']) . ';
            tileLayers_' . $cUid . '.forEach(function(layer) { layer.addTo(' . $map . '); });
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

        // Add markers
        $markersData = array_map(fn(Osm $marker): array => [
            'latlng' => Coordinates::parse($marker->getLatitude(), $marker->getLongitude()),
            'popup' => $this->getPopupContent($marker, $popupOptions),
            'title' => $this->getLabel($marker),
            'icon' => MarkerIcons::getIconUrl($marker->getMarkericon()),
            'shadow' => MarkerIcons::getShadowUrl($marker->getMarkericon()),
        ], $markers);
        $group = $clusterMarkers
            ? 'new L.MarkerClusterGroup({clusterLabel: function(cluster) { return ' . $this->encode($this->translate('map.label.cluster')) . '.replace("%s", cluster.getChildCount()); }})'
            : 'new L.featureGroup([])';
        $fitBounds = $map . '.fitBounds(group_' . $cUid . '.getBounds(), {padding: [25,25], maxZoom: ' . $zoom . ', animate: false})';
        $leafletScript .= '
            let group_' . $cUid . ' = ' . $group . ';
            ' . $mapMarkers . ' = [];
            for (const marker of ' . $this->encode($markersData) . ') {
                let LeafIcon = L.Icon.extend({ options: { shadowUrl: marker.shadow, iconSize: [25, 41], shadowSize: [60, 74], iconAnchor: [12, 41], shadowAnchor: [31, 51], popupAnchor: [0, -40] } });
                let customMarker = new LeafIcon({iconUrl: marker.icon});
                let mapMarker = new L.marker(marker.latlng, {icon: customMarker, alt: marker.title, interactive: marker.popup !== "", keyboard: marker.popup !== ""});
                if (marker.popup !== "") {
                    mapMarker.bindPopup(marker.popup);
                }
                group_' . $cUid . '.addLayer(mapMarker);
                ' . $mapMarkers . '.push(mapMarker);
            }
            ' . $fitBounds . ($popupOptions > 0 ? '.addLayer(group_' . $cUid . ')' : '') . ';
        ';

        if ($displayMiniMap) {
            [$tileUrl, $tileOptions] = $tileProvider['layers'][0];
            $leafletScript .= '
                let miniMap_' . $cUid . ' = new L.Control.MiniMap(new L.TileLayer(' . $this->encode($tileUrl) . ', ' . $this->encode((object)$tileOptions) . '), {toggleDisplay: true}).addTo(' . $map . ');
            ';
        }

        // The map follows the size of its container, which is zero in a closed tab or accordion.
        // Its markers are centred again until the view is changed, by the visitor for example.
        $leafletScript .= '
            {
                const map = ' . $map . ';
                let center = map.getCenter();
                let zoom = map.getZoom();
                let timer;
                new ResizeObserver(function() {
                    clearTimeout(timer);
                    timer = setTimeout(function() {
                        const container = map.getContainer();
                        if (container.clientWidth === 0 || container.clientHeight === 0) {
                            return;
                        }
                        // Leaflet moves the centre by some pixels when it adapts to a new size
                        const isUnchanged = map.getZoom() === zoom && map.project(center).distanceTo(map.project(map.getCenter())) < 10;
                        map.invalidateSize(false);
                        ' . ($displayMiniMap ? 'miniMap_' . $cUid . '._miniMap.invalidateSize(false);' : '') . '
                        if (isUnchanged) {
                            ' . $fitBounds . ';
                            center = map.getCenter();
                            zoom = map.getZoom();
                        }
                    }, 100);
                }).observe(map.getContainer());
            }
        ';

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

        // Add satellite button, below the full screen button
        if ($displaySatelliteButton) {
            $isSatellite = $mapStyle === TileProviders::SATELLITE;
            $satelliteTitle = $this->translate('map.label.satelliteView');
            $mapTitle = $this->translate('map.label.mapView');
            $alternative = TileProviders::get($isSatellite ? TileProviders::DEFAULT : TileProviders::SATELLITE);
            $leafletScript .= '
                new L.Control.Satellite({
                    layers: tileLayers_' . $cUid . ',
                    alternativeLayers: ' . $this->getTileLayersScript($alternative['layers']) . ',
                    title: ' . $this->encode([
                'false' => $isSatellite ? $mapTitle : $satelliteTitle,
                'true' => $isSatellite ? $satelliteTitle : $mapTitle,
            ]) . '
                }).addTo(' . $map . ');
            ';
        }

        // Add external caption menu
        if ($displayCaptionMenu) {
            // A marker inside a cluster has to be revealed before its popup can be opened
            $showMarker = $clusterMarkers
                ? 'group_' . $cUid . '.zoomToShowLayer(' . $mapMarkers . '[index], function() { ' . $mapMarkers . '[index].openPopup(); });'
                : $mapMarkers . '[index].openPopup(); ' . $map . '.setView(' . $mapMarkers . '[index].getLatLng());';
            $leafletScript .= '
                document.querySelectorAll(\'[id^="mapMarker-' . $cUid . '-"]\').forEach(function(captionLink) {
                    const index = Number(captionLink.id.split("-").pop());
                    captionLink.addEventListener("click", function() {
                        ' . $showMarker . '
                    });
                });
            ';
            $this->view->assignMultiple([
                'displayCaptionMenu' => '1',
                'popupOptions' => $popupOptions,
                // A marker without title and address has nothing to show in the menu
                'markersMenuItems' => array_filter(array_map(fn(Osm $marker, int $index): array => [
                    'muid' => 'mapMarker-' . $cUid . '-' . $index,
                    'icon' => MarkerIcons::getIconUrl($marker->getMarkericon()),
                    'title' => $this->getLabel($marker),
                ], $markers, array_keys($markers)), static fn(array $item): bool => $item['title'] !== ''),
            ]);
        }

        // Renders map leaflet script
        $this->pageRenderer->addJsFooterInlineCode('leafletScript_' . $cUid, $leafletScript, useNonce: true);
        $this->view->assign('cUid', $cUid);

        return $this->htmlResponse();
    }

    /**
     * Uid of the content element, with a number if it is displayed several times on the page ("Insert records")
     */
    private function getMapId(): string
    {
        $uid = (int)($this->request->getAttribute('currentContentObject')?->data['uid'] ?? 0);
        $pageInformation = $this->request->getAttribute('frontend.page.information');
        if ($pageInformation === null) {
            return (string)$uid;
        }
        $count = $this->mapCounter->count($pageInformation, $uid);

        return $uid . ($count > 1 ? '_' . $count : '');
    }

    /**
     * @param list<array{0: string, 1: array<string, mixed>}> $layers URL and options
     * @return string JavaScript list of Leaflet layers, not yet on a map
     * @throws \JsonException
     */
    private function getTileLayersScript(array $layers): string
    {
        return '[' . implode(', ', array_map(
            fn(array $layer): string => 'L.tileLayer(' . $this->encode($layer[0]) . ', ' . $this->encode((object)$layer[1]) . ')',
            $layers
        )) . ']';
    }

    /**
     * Loads Leaflet and its plugins, from a CDN or from the extension
     */
    private function addAssets(bool $fullScreen, bool $satellite, bool $miniMap, bool $captionMenu, bool $clusterMarkers, bool $gestureHandling): void
    {
        $useCdn = false;
        try {
            $useCdn = !empty($this->extensionConfiguration->get('rt_simpleosm')['useCdn']);
        } catch (ExtensionConfigurationExtensionNotConfiguredException|ExtensionConfigurationPathDoesNotExistException) {
            // Nothing is configured yet: Leaflet is loaded from the website itself, the default of the option
        }
        $libraries = array_keys(array_filter([
            'leaflet' => true,
            'fullscreen' => $fullScreen,
            'miniMap' => $miniMap,
            'markerCluster' => $clusterMarkers,
            'gestureHandling' => $gestureHandling,
        ]));

        foreach ($libraries as $library) {
            $isLeaflet = $library === 'leaflet';

            [$file, $cdnUrl, $integrity] = self::LIBRARIES[$library]['css'];
            // Libraries are printed before files: Leaflet comes before its plugins
            $this->pageRenderer->{$isLeaflet ? 'addCssLibrary' : 'addCssFile'}(
                $useCdn ? $cdnUrl : self::CSS_PATH . $file,
                compress: !$useCdn,
                forceOnTop: $isLeaflet,
                excludeFromConcatenation: true,
                tagAttributes: $useCdn ? ['integrity' => $integrity, 'crossorigin' => 'anonymous'] : []
            );

            [$file, $cdnUrl, $integrity] = self::LIBRARIES[$library]['js'];
            $this->pageRenderer->addJsFooterLibrary(
                $library . 'JS',
                $useCdn ? $cdnUrl : self::JS_PATH . $file,
                compress: !$useCdn,
                forceOnTop: $isLeaflet,
                excludeFromConcatenation: true,
                integrity: $useCdn ? $integrity : '',
                crossorigin: $useCdn ? 'anonymous' : ''
            );
        }

        // Plugin of this extension: it does not exist on a CDN
        if ($satellite) {
            $this->pageRenderer->addCssFile(self::CSS_PATH . 'leaflet.satellite.css');
            $this->pageRenderer->addJsFooterLibrary('satelliteJS', self::JS_PATH . 'Leaflet.satellite.js', excludeFromConcatenation: true);
        }

        if ($captionMenu) {
            $this->pageRenderer->addCssFile(self::CSS_PATH . 'captionmenu.css');
        }
    }

    /**
     * Keeps a dimension entered by an editor from leaving its CSS declaration
     */
    private function sanitizeCssValue(string $setting, string $default): string
    {
        $value = trim((string)preg_replace('#[^\w\s.,%()+*/-]#', '', (string)($this->settings[$setting] ?? '')));

        // An open comment or bracket would also swallow the rules that follow
        $isClosed = preg_match('#^((?:[^()]|\((?1)\))*)$#', $value) === 1 && !str_contains($value, '/*') && !str_contains($value, '*/');
        if ($value === '' || !$isClosed) {
            return $default;
        }

        // A number without unit is not valid in CSS
        return is_numeric($value) ? $value . 'px' : $value;
    }

    private function translate(string $key): string
    {
        return (string)LocalizationUtility::translate($key, 'RtSimpleosm');
    }

    /**
     * @throws \JsonException
     */
    private function encode(mixed $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /**
     * Returns marker popup content: Leaflet inserts it as HTML
     */
    private function getPopupContent(Osm $marker, int $popupOptions): string
    {
        if ($popupOptions < 2) {
            return '';
        }
        $parts = [trim($marker->getTitle())];
        if ($popupOptions === 3) {
            $parts[] = trim($marker->getAddress());
        }
        $parts = array_filter($parts, static fn(string $part): bool => $part !== '');

        return str_replace(["\n", "\r"], '', nl2br(htmlspecialchars(implode("\n", $parts))));
    }

    /**
     * Title of a marker, or its address on one line
     */
    private function getLabel(Osm $marker): string
    {
        $title = trim($marker->getTitle());

        return $title !== '' ? $title : (string)preg_replace('/\s*\R\s*/', ', ', trim($marker->getAddress()));
    }
}
