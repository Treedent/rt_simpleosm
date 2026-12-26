# Simple OpenStreetMap (rt_simpleosm)

TYPO3 extension to insert OpenStreetMap maps into pages. No API key required.

![Map with a marker, a popup and a mini map](Documentation/Images/Simple_OpenStreetMap.png)

## Features

- 15 map styles that work without API key
- Several markers per map, with 19 icons, from map records or tt_address records
- Popups with the title and address of the markers
- Button to find the coordinates of an address
- Zoom and fullscreen buttons, mini map, caption menu below the map
- Grouping of nearby markers
- Option to keep the map from blocking page scrolling
- Labels in English, French, German, Dutch, Italian and Spanish

## Requirements

| Version | TYPO3 | PHP |
|---------|-------|-----|
| 5.x | 12.4 LTS | 8.1 or higher |
| 4.1.2 | 8 to 10 | see that version |

tt_address is optional.

## Installation

```bash
composer require syradev/rt_simpleosm
vendor/bin/typo3 extension:setup
```

Then include the static template "Simple OpenStreetMap" in your TypoScript template.

Updating from version 4? Read the [changelog](CHANGELOG.md) first.

## Quick start

1. In the List module, create an "Osm" record: type a title and an address, then click on "Get coordinates from the address".
2. In the Page module, add the content element "Simple OpenStreetMap" from the "Plugins" tab.
3. Select the record, a map style and the options.

## Privacy

The browser of the visitor loads the map images from the server of the selected map style and, by default, Leaflet from a Content Delivery Network. Turn off the option "Use CDN" of the extension configuration to load Leaflet from your own server.

The button that finds coordinates sends the address, from the TYPO3 server, to an online service (Photon by default). The service can be changed or disabled.

## Documentation

- [Editors](Documentation/User/Index.rst): records, map styles and options
- [Administrators](Documentation/Administrator/Index.rst): configuration, templates, geocoding service, Content Security Policy
- [Changelog](CHANGELOG.md)

## Development

The automated tests are in the branch `dev`.

Report problems in the [issue tracker](https://github.com/Treedent/rt_simpleosm/issues).

## Licence

GPL-2.0-or-later, see [LICENSE.txt](LICENSE.txt). The licences of the bundled JavaScript libraries are in [ThirdPartyLicenses.txt](Resources/Public/ThirdPartyLicenses.txt).
