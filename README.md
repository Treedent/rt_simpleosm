# Simple OpenStreetMap (rt_simpleosm)

TYPO3 extension to insert OpenStreetMap maps into pages. No API key required.

![Map with a marker, a popup and a mini map](Documentation/Images/Simple_OpenStreetMap.png)

## Features

- 20 map styles that work without API key
- Several markers per map, with 19 icons, from map records or tt_address records
- Popups with the title and address of the markers
- Button to find the coordinates of an address, in map records and tt_address records, with Photon (worldwide), swisstopo (Switzerland) or Géoplateforme (France)
- Zoom, fullscreen and satellite view buttons, mini map, caption menu below the map
- Grouping of nearby markers
- Option to keep the map from blocking page scrolling
- Labels in English, French, German, Dutch, Italian and Spanish

## Requirements

| Version | TYPO3 | PHP |
|---------|-------|-----|
| 7.x | 14.3 LTS | 8.2 to 8.5 |
| 6.x | 13.4 LTS (13.4.1 or higher) | 8.2 or higher |
| 5.x | 12.4 LTS | 8.1 or higher |
| 4.1.2 | 8 to 10 | see that version |

The content element needs the TypoScript object `lib.contentElement`. The system extension Fluid Styled Content (`typo3/cms-fluid-styled-content`) provides it, or your own site package.

tt_address (`friendsoftypo3/tt-address`) is optional. If it is installed, maps can also display its records.

## Installation

```bash
composer require syradev/rt_simpleosm
vendor/bin/typo3 extension:setup
```

Then add the site set "Simple OpenStreetMap" to your site, or include the static template of the same name in your TypoScript template.

Updating from version 4 or 5? Read the [changelog](CHANGELOG.md) first: after the update, existing maps are not displayed until you run an upgrade wizard.

## Quick start

1. In the Records module, create an "Osm" record: type a title and an address, then click on "Get coordinates from the address".
2. In the Layout module, add the content element "Simple OpenStreetMap" from the "Plugins" tab.
3. Select the record, a map style and the options.

## Privacy

The browser of the visitor loads the map images from the server of the selected map style, when the map is about to be displayed on the screen. Leaflet is loaded from your own server, unless you turn on the option "Use CDN" of the extension configuration.

The button that finds coordinates sends the address, from the TYPO3 server, to the online service chosen by the editor: Photon, swisstopo or Géoplateforme. You can set your own service instead, or disable the button.

## Documentation

- [Editors](Documentation/User/Index.rst): records, map styles and options
- [Administrators](Documentation/Administrator/Index.rst): configuration, templates, tt_address, geocoding service, privacy, Content Security Policy
- [Changelog](CHANGELOG.md)

## Development

Report problems in the [issue tracker](https://github.com/Treedent/rt_simpleosm/issues).

Run the functional tests, with PHP and its extension `pdo_sqlite`:

```bash
composer install
composer test
```

## Licence

GPL-2.0-or-later, see [LICENSE.txt](LICENSE.txt). The licences of the bundled JavaScript libraries are in [ThirdPartyLicenses.txt](Resources/Public/ThirdPartyLicenses.txt).
