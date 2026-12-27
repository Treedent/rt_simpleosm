# Changelog

## 7.0.1 - 2026-12-27

### Changed

- The automated tests and their configuration are no longer part of the extension.

## 7.0.0 - 2026-12-27

### Update from version 6

1. Update the extension together with TYPO3 14.3 or higher.
2. Run `vendor/bin/typo3 extension:setup`. It adds the column `l10n_source` to the map records.
3. Flush the TYPO3 and PHP caches.

Check these points:

- Does your website have its own template `DisplayMap.html`? Add the attribute `data-rt-simpleosm="{configuration}"` to the element of the map, otherwise the map is not displayed.
- Does your own JavaScript use `window['map_<uid>']`? Maps are now created when the visitor is about to see them: wait for the event `rt-simpleosm:ready`.
- Updating from version 5 or older? Follow the notes of version 6.0.0 too. Run the upgrade wizard `rtSimpleosmPluginToContentElement` before you remove unused database columns: it needs the column `list_type`, which TYPO3 14 does not use any more.
- Your own PHP code that calls `MarkerIcons::getIconUrl()` or `MarkerIcons::getShadowUrl()` must now give the request as second argument.

### Added

- Compatibility with TYPO3 14.3 LTS (PHP 8.2 to 8.5).
- Translations of map records keep the record they were made from (`l10n_source`).

### Changed

- Built on the TYPO3 14 APIs: system resources for the URLs of icons and images, Record API in the preview of the content element, FlexForm registered with the plugin, upgrade wizard of the core.
- The JavaScript of the maps is in a file, `simpleosm.js`, instead of the page. The configuration of each map is in the attribute `data-rt-simpleosm`.
- A map is created, and contacts its map server, only when it is about to be displayed on the screen.
- The preview of the content element only shows the records of the tables the editor has access to.
- The Fluid templates end with `.fluid.html`. Your own templates can still end with `.html`.
- New SVG icon of the map records.
- The URLs of the marker icons change when the files change, so browsers do not keep an old version.
- The system extension Install (`typo3/cms-install`) is no longer required.
- The zoom of a map is limited to values from 0 to 18.
- The header of the content element is part of the name of the map for screen readers.

### Fixed

- Map records without translation are still displayed in the default language if the fallback type of the site language is "strict" (Extbase leaves them out since TYPO3 14.3).
- The label of the button that finds the coordinates is displayed again in map records.
- A map that cannot be displayed does not stop the other maps of the page.
- The satellite, fullscreen and mini map buttons also react to the space bar. Screen readers announce the last two as buttons.
- The buttons of the popup and of the mini map are translated.
- The title of the preview of the content element is readable in the dark mode of the backend.

### Removed

- Compatibility with TYPO3 13.4. Use version 6 for it.

## 6.0.0 - 2026-12-27

### Update from version 5

1. Update the extension together with TYPO3 13.4.1 or higher.
2. Run `vendor/bin/typo3 extension:setup`.
3. Run the upgrade wizard: `vendor/bin/typo3 upgrade:run rtSimpleosmPluginToContentElement`. Until then, existing maps are not displayed.
4. Flush the TYPO3 and PHP caches.

Check these points:

- The plugin is now a content element of its own (`CType` = `rtsimpleosm_sosm`) instead of a "General Plugin" (`list_type`). The wizard converts the existing content elements and the permissions of backend user groups. Adapt your own TypoScript, TSconfig or queries that use `list_type`, for example `tt_content.list.20.rtsimpleosm_sosm`.
- The types of some database columns change, for example `markericon`. `extension:setup` or Maintenance > Analyze Database Structure updates them.
- Leaflet is loaded from your own server by default. An existing website keeps its stored setting: turn off "Use CDN" in the extension configuration if visitors should not contact these servers.
- The caption menu has a new design. Check it if your website has its own CSS or template for it.
- Updating from version 4? Follow the notes of version 5.0.0 too.

### Added

- Compatibility with TYPO3 13.4 LTS (13.4.1 or higher, PHP 8.2 or higher).
- Five map styles without API key, 20 in total:
  - ÖPNVKarte: public transport, worldwide
  - TopPlusOpen Light, in colour and in grey: detailed in Europe
  - Plan IGN: France only
  - swisstopo national map: Switzerland only
- Button in the address records (tt_address) to fill in the coordinates from the street, postcode, town, region and country. It is displayed to editors who have access to the latitude field.
- Choice of the service that finds the coordinates: Photon (worldwide), swisstopo (Switzerland) or Géoplateforme (France). A website with its own service in the extension configuration keeps using only this one.
- Option to display a button that switches between the map style and a satellite view (ESRI World Imagery).
- Site set `syradev/rt-simpleosm`, with the paths of the templates in the site settings. The static template is still available.

### Changed

- New design of the caption menu: as wide as the map, entries in columns, the whole entry can be clicked.
- Built on the TYPO3 13 APIs: cache data collector, Fluid views created by the ViewFactory, IconSize enum, database and system columns created from the TCA.
- The option "Use CDN" is off by default.
- A changed address record (tt_address) only clears the cache of the pages whose maps display addresses.

### Fixed

- A translated address record (tt_address) has the marker icon of its original record. Existing translations are updated when the original record is saved.

### Removed

- Compatibility with TYPO3 12.4. Use version 5 for it.

## 5.0.0 - 2026-12-26

### Update from version 4

1. If tt_address is not installed yet but will be, first remove the incomplete table `tt_address` created by version 4, in Maintenance > Analyze Database Structure. TYPO3 cannot complete it.
2. Update the extension.
3. Run `vendor/bin/typo3 extension:setup`.
4. Flush the TYPO3 and PHP caches.

Check these points:

- The TypoScript files are now named `constants.typoscript` and `setup.typoscript`. Adapt your own imports if you load them directly.
- The TypoScript constant `persistence.storagePid`, which had no effect, is removed.
- HTML typed in the title or address of a map record is displayed as text.
- The coordinates and the icon of a map record also apply to its translations. A different position or icon in an existing translation is replaced the next time the original record is saved.

### Added

- Compatibility with TYPO3 12.4 LTS (PHP 8.1 or higher).
- Button in the map records to fill in the coordinates from the address. The online service is set in the extension configuration.
- Option to group nearby markers (Leaflet.markercluster 2.0.0).
- Option to keep the map from blocking page scrolling (Leaflet.GestureHandling 1.2.2).
- Coordinates are checked when a map record is saved. A comma is accepted as decimal separator.
- The start and end times of map records are taken into account by the page cache, and can be synchronized with their translations.
- The caption menu can be used with the keyboard. Screen readers announce the title of the markers.
- Licences of the bundled JavaScript libraries.

### Changed

- Leaflet updated from 1.7.1 to 1.9.4.
- Map styles whose server closed or now requires an API key are replaced. The style selected in existing plugins is kept:
  - OpenStreetMap black and white: OpenStreetMap displayed in greyscale
  - Stamen toner lite: ESRI World Topographic Map in greyscale
  - Stamen terrain: ESRI World Topographic Map
  - Stamen watercolor: same tiles from another server, with ESRI labels
  - CartoDB Positron: ESRI Light Gray Canvas
  - Hydda full: OpenStreetMap Swiss style
  - ESRI World Imagery: ESRI labels
  - OpenMapSurfer Roads: CyclOSM
- New thumbnails in the map style selector.
- Up to 500 map records can be selected in the plugin instead of 20. Markers are displayed in the order of the selection.
- Maps adapt when the size of their column changes. A size without unit is in pixels, a malformed size is replaced by the default one.
- Popups have no empty lines. A marker without title is listed with its address in the caption menu.
- Address records (tt_address) respect languages, workspaces and access rights. The name of the person, or the company, is displayed if the field "name" is empty.
- The "no valid map record" message is only displayed to users logged in to the backend.

### Fixed

- Pages with a map are updated when one of its records changes, wherever the record is stored.
- A map displayed twice on a page with "Insert records" is no longer empty the second time.
- A map in a closed tab or accordion shows all its markers when it is opened.
- Markers without valid coordinates are left out.
- The table of tt_address is no longer created if that extension is not installed.
- The maps of openstreetmap.org also work on websites with a strict Referrer-Policy.

### Security

- The title and address of map records are escaped in the popups.
- Files loaded from a Content Delivery Network are checked with an integrity hash.
- The maps work with the Content Security Policy of TYPO3.

### Removed

- Support for TYPO3 8, 9 and 10. Use version 4.1.2 instead.

## 4.1.2 - 2020-12-29

- Added Compatibility for TYPO3 V10 LTS.
- Removed support for TYPO3 V7. Use version 2.0.1 instead.

## 2.0.1 - 2019-05-16

- Skip rendering of the map if settings are not provided. Thanks to (YKWeyer).
- Update of composer.json
- Add Dutch translations.

## 2.0.0 - 2019-04-16

### Update note from version 1.X

- Deactivate extension,
- Flush TYPO3 and PHP cache,
- Dump autoload,
- Update extension.

### New features and bug correction

- Add support for multiple markers on a map (Thanks to YKWeyer).
- Add support for tt_address records as map markers.
- Add custom markers or pins.
- Add optional external caption menu.
- Add optional navigational mini map.
- Bug correction when selected Osm record is hidden (Thanks to Helmut Winkelbach).
- Class name bug correction with composer mode (Thanks to SirCotare).
- Documentation updated with new features.

## 1.0.4 - 2019-03-23

- German labels updated (Thanks to Michael Lang).
- Translation of Fullscreen button labels.
- Italian translation added.
- 4 new map tiles providers added (OSMDE, OSMFR, OpenTopoMap, OpenMapSurfer Roads).

## 1.0.3 - 2019-03-17

- Bug fix for V9LTS.

## 1.0.2 - 2019-03-16

- Add CDN for leaflet JS and CSS as an alternative.

## 1.0.1 - 2019-03-16

- Bug fix for V8LTS.

## 1.0.0 - 2019-03-16

- Supports TYPO3 V7, V8 and V9.
