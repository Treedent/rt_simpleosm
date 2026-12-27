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
 * Map styles: tile servers that work without API key
 *
 * Each style has one or more layers, drawn in order. A layer is a tile URL and its Leaflet options.
 */
final class TileProviders
{
    /** Map styles of the satellite button: OpenStreetMap Mapnik and ESRI World Imagery */
    public const DEFAULT = 0;
    public const SATELLITE = 10;

    /** CSS class of the layers displayed in greyscale */
    public const GREYSCALE_CLASS = 'rt-simpleosm-greyscale';

    /** OpenStreetMap refuses requests that do not name the website, which a strict Referrer-Policy would hide */
    private const OSM_REFERRER = ['referrerPolicy' => 'strict-origin-when-cross-origin'];

    private const ESRI = 'https://server.arcgisonline.com/ArcGIS/rest/services/';
    private const ESRI_TILE = '/MapServer/tile/{z}/{y}/{x}';

    private const OSM = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
    private const ESRI_TOPO_CREDITS = 'Tiles &copy; Esri &mdash; Esri, DeLorme, NAVTEQ, TomTom, Intermap, iPC, USGS, FAO, NPS, NRCAN, GeoBase, Kadaster NL, Ordnance Survey, Esri Japan, METI, Esri China (Hong Kong), and the GIS User Community';

    /** Maps of the German mapping agency: detailed in Europe, enlarged from an overview elsewhere */
    private const TOPPLUS = 'https://sgx.geodatenzentrum.de/wmts_topplus_open/tile/1.0.0/';
    private const TOPPLUS_TILE = '/default/WEBMERCATOR/{z}/{y}/{x}.png';

    /** Transparent road and place names, drawn over imagery */
    private const LABEL_LAYERS = [
        [self::ESRI . 'Reference/World_Transportation' . self::ESRI_TILE, ['attribution' => 'Labels &copy; Esri']],
        [self::ESRI . 'Reference/World_Boundaries_and_Places' . self::ESRI_TILE, []],
    ];

    /**
     * @return array{minZoom: int, maxZoom: int, layers: list<array{0: string, 1: array<string, mixed>}>}
     */
    public static function get(int $mapStyle): array
    {
        return match ($mapStyle) {
            // OpenStreetMap black and white
            1 => self::style(0, 18, [
                ['https://tile.openstreetmap.org/{z}/{x}/{y}.png', ['attribution' => self::OSM, 'className' => self::GREYSCALE_CLASS] + self::OSM_REFERRER],
            ]),
            // OpenStreetMap hot
            2 => self::style(1, 18, [
                ['https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png', ['attribution' => self::OSM . ', Tiles style by <a href="https://www.hotosm.org/" target="_blank">Humanitarian OpenStreetMap Team</a> hosted by <a href="https://openstreetmap.fr/" target="_blank">OpenStreetMap France</a>']],
            ]),
            // ESRI World Topographic Map in greyscale (was Stamen toner lite)
            3 => self::style(0, 18, [
                [self::ESRI . 'World_Topo_Map' . self::ESRI_TILE, ['attribution' => self::ESRI_TOPO_CREDITS, 'className' => self::GREYSCALE_CLASS]],
            ]),
            // ESRI World Topographic Map (was Stamen terrain)
            4 => self::style(0, 18, [
                [self::ESRI . 'World_Topo_Map' . self::ESRI_TILE, ['attribution' => self::ESRI_TOPO_CREDITS]],
            ]),
            // Stamen watercolor, hosted by the Cooper Hewitt museum + ESRI labels (was Hydda labels)
            5 => self::style(1, 16, [
                ['https://watercolormaps.collection.cooperhewitt.org/tile/watercolor/{z}/{x}/{y}.jpg', ['attribution' => 'Map tiles by <a href="https://stamen.com">Stamen Design</a>, under <a href="https://creativecommons.org/licenses/by/3.0">CC BY 3.0</a>, hosted by <a href="https://watercolormaps.collection.cooperhewitt.org/">Cooper Hewitt</a>. Data by <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>, under CC BY SA']],
                ...self::LABEL_LAYERS,
            ]),
            // MTB Map (Europe only)
            6 => self::style(1, 18, [
                ['https://tile.mtbmap.cz/mtbmap_tiles/{z}/{x}/{y}.png', ['attribution' => self::OSM . ' &amp; USGS']],
            ]),
            // ESRI World Street Map
            7 => self::style(0, 18, [
                [self::ESRI . 'World_Street_Map' . self::ESRI_TILE, ['attribution' => 'Tiles &copy; Esri &mdash; Source: Esri, DeLorme, NAVTEQ, USGS, Intermap, iPC, NRCAN, Esri Japan, METI, Esri China (Hong Kong), Esri (Thailand), TomTom, 2012']],
            ]),
            // ESRI Light Gray Canvas (was CARTO Positron, which now requires an API key)
            8 => self::style(0, 18, [
                [self::ESRI . 'Canvas/World_Light_Gray_Base' . self::ESRI_TILE, ['attribution' => 'Tiles &copy; Esri &mdash; Esri, DeLorme, NAVTEQ', 'maxNativeZoom' => 16]],
                [self::ESRI . 'Canvas/World_Light_Gray_Reference' . self::ESRI_TILE, ['maxNativeZoom' => 16]],
            ]),
            // OpenStreetMap Swiss style (was Hydda full)
            9 => self::style(0, 18, [
                ['https://tile.osm.ch/osm-swiss-style/{z}/{x}/{y}.png', ['attribution' => 'data ' . self::OSM . ', map <a href="https://creativecommons.org/licenses/by/4.0/">cc-by</a> <a href="https://github.com/xyztobixyz">xyztobixyz</a>, hosted by <a href="https://sosm.ch/">SOSM</a>, Elevation: ASTER GDEM, EarthEnv-DEM90, CDEM contains information under OGL Canada']],
            ]),
            // ESRI World Imagery + ESRI labels (were Stamen toner labels)
            self::SATELLITE => self::style(0, 18, [
                [self::ESRI . 'World_Imagery' . self::ESRI_TILE, ['attribution' => 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community']],
                ...self::LABEL_LAYERS,
            ]),
            // OpenStreetMap Deutschland
            11 => self::style(0, 18, [
                ['https://tile.openstreetmap.de/{z}/{x}/{y}.png', ['attribution' => self::OSM]],
            ]),
            // OpenStreetMap France
            12 => self::style(0, 18, [
                ['https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', ['attribution' => '&copy; Openstreetmap France | ' . self::OSM]],
            ]),
            // OpenTopoMap
            13 => self::style(0, 17, [
                ['https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', ['attribution' => 'Map data: ' . self::OSM . ', <a href="https://viewfinderpanoramas.org">SRTM</a> | Map style: &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (<a href="https://creativecommons.org/licenses/by-sa/3.0/">CC-BY-SA</a>)']],
            ]),
            // CyclOSM, roads and cycle routes (was OpenMapSurfer Roads)
            14 => self::style(0, 18, [
                ['https://{s}.tile-cyclosm.openstreetmap.fr/cyclosm/{z}/{x}/{y}.png', ['attribution' => '<a href="https://www.cyclosm.org">CyclOSM</a> | Map data: ' . self::OSM]],
            ]),
            // ÖPNVKarte, public transport
            15 => self::style(0, 18, [
                ['https://tile.memomaps.de/tilegen/{z}/{x}/{y}.png', ['attribution' => 'Map <a href="https://memomaps.de/">memomaps.de</a> <a href="https://creativecommons.org/licenses/by-sa/2.0/">CC-BY-SA</a>, map data ' . self::OSM . ' <a href="https://opendatacommons.org/licenses/odbl/">ODbL</a>']],
            ]),
            // TopPlusOpen Light
            16 => self::style(0, 18, [
                [self::TOPPLUS . 'web_light' . self::TOPPLUS_TILE, ['attribution' => self::getTopPlusCredits()]],
            ]),
            // TopPlusOpen Light in grey
            17 => self::style(0, 18, [
                [self::TOPPLUS . 'web_light_grau' . self::TOPPLUS_TILE, ['attribution' => self::getTopPlusCredits()]],
            ]),
            // Plan IGN (France only)
            18 => self::style(0, 18, [
                ['https://data.geopf.fr/wmts?SERVICE=WMTS&REQUEST=GetTile&VERSION=1.0.0&LAYER=GEOGRAPHICALGRIDSYSTEMS.PLANIGNV2&STYLE=normal&FORMAT=image/png&TILEMATRIXSET=PM&TILEMATRIX={z}&TILEROW={y}&TILECOL={x}', ['attribution' => '&copy; <a href="https://www.ign.fr/">IGN</a> - Plan IGN']],
            ]),
            // swisstopo national map (Switzerland only): the server refuses tiles outside these bounds
            19 => self::style(0, 18, [
                ['https://wmts.geo.admin.ch/1.0.0/ch.swisstopo.pixelkarte-farbe/default/current/3857/{z}/{x}/{y}.jpeg', ['attribution' => '&copy; <a href="https://www.swisstopo.admin.ch/">swisstopo</a>', 'bounds' => [[45.398181, 5.140242], [48.230651, 11.47757]]]],
            ]),
            // OpenStreetMap Mapnik
            default => self::style(0, 18, [
                ['https://tile.openstreetmap.org/{z}/{x}/{y}.png', ['attribution' => self::OSM] + self::OSM_REFERRER],
            ]),
        };
    }

    /**
     * @param list<array{0: string, 1: array<string, mixed>}> $layers
     * @return array{minZoom: int, maxZoom: int, layers: list<array{0: string, 1: array<string, mixed>}>}
     */
    private static function style(int $minZoom, int $maxZoom, array $layers): array
    {
        return ['minZoom' => $minZoom, 'maxZoom' => $maxZoom, 'layers' => $layers];
    }

    /**
     * The licence asks for the year in which the data was last fetched: tiles are loaded when the map is displayed
     */
    private static function getTopPlusCredits(): string
    {
        return '&copy; <a href="https://www.bkg.bund.de/">BKG</a> (' . date('Y') . ') <a href="https://www.govdata.de/dl-de/by-2-0">dl-de/by-2-0</a>, '
            . '<a href="https://sgx.geodatenzentrum.de/web_public/gdz/datenquellen/datenquellen_topplusopen.html">data sources</a>';
    }
}
