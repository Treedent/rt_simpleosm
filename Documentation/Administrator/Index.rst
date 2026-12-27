..  _admin-manual:

==================
For administrators
==================

..  _admin-installation:

Installation
============

Version 7 needs TYPO3 14.3 LTS and PHP 8.2 to 8.5. For TYPO3 13.4 LTS, use version 6. For TYPO3 12.4 LTS, use version 5.

The content element needs the TypoScript object `lib.contentElement`, otherwise the map is not displayed. The system extension
Fluid Styled Content (`typo3/cms-fluid-styled-content`) provides it: include its site set or its static template. Your own site
package can also define this object.

..  code-block:: bash

    composer require syradev/rt_simpleosm
    vendor/bin/typo3 extension:setup

Then add the site set :guilabel:`Simple OpenStreetMap` (`syradev/rt-simpleosm`) to your site,
or include the static template :guilabel:`Simple OpenStreetMap` in your TypoScript template.

Before you update from version 4 or 5, read the notes at the top of the :ref:`changelog <changelog>`. After the update,
run the upgrade wizard. Until then, existing maps are not displayed:

..  code-block:: bash

    vendor/bin/typo3 upgrade:run rtSimpleosmPluginToContentElement

..  _admin-configuration:

Extension configuration
=======================

In :guilabel:`System > Settings > Extension Configuration > rt_simpleosm`:

..  list-table::
    :header-rows: 1

    *   -   Option
        -   Default
        -   Description
    *   -   backendPluginInterfaceBackgroundImage
        -   map_background.jpg of the extension
        -   Background image of the content element in the Layout module
    *   -   backendPluginInterfaceBackgroundColor
        -   #9ed284
        -   Background colour
    *   -   backendPluginInterfaceBackground
        -   off
        -   Use the colour instead of the image
    *   -   useCdn
        -   off
        -   Load Leaflet and its plugins from public servers instead of your own server. These servers receive the IP address of the visitor.
    *   -   geocodingServiceUrl
        -   Photon
        -   See :ref:`admin-geocoding`

..  _admin-templates:

Own templates
=============

To adapt the HTML, copy the Fluid templates and set your paths. With the site set, use the settings of the site, in
:guilabel:`Sites > Settings`. With the static template, use these TypoScript constants, which have the same names:

..  code-block:: typoscript

    plugin.tx_rtsimpleosm_sosm.view {
        templateRootPath = EXT:my_sitepackage/Resources/Private/Templates/RtSimpleosm/
        partialRootPath = EXT:my_sitepackage/Resources/Private/Partials/RtSimpleosm/
        layoutRootPath = EXT:my_sitepackage/Resources/Private/Layouts/RtSimpleosm/
    }

Keep the attributes `id` and `data-rt-simpleosm` of the map, and the attribute `id` of the entries of the caption menu:
the JavaScript needs them. The files can end with `.fluid.html`, like those of the extension, or with `.html`.

..  _admin-javascript:

Own JavaScript
==============

A map is created when the visitor is about to see it. Its element then sends the event `rt-simpleosm:ready`, with the Leaflet map
and its markers. Load your script before the end of the page, so that it does not miss the event:

..  code-block:: javascript

    document.addEventListener('rt-simpleosm:ready', (event) => {
      const { map, markers } = event.detail;
      map.on('click', () => console.log(event.target.id, markers.length));
    });

From then on, they are also available as `window['map_<uid>']` and `window['mapMarkers_<uid>']`, with the uid of the content element.

..  _admin-tt-address:

Address records (tt_address)
============================

The extension tt_address (`friendsoftypo3/tt-address`) is optional. If it is installed:

*   its records can be selected in the maps, like map records,
*   they have a marker icon and the button :guilabel:`Get coordinates from the address`.

If you install it after Simple OpenStreetMap, run `vendor/bin/typo3 extension:setup` to create its table with the marker icon.

Editors need the right to modify the table tt_address, and access to its fields latitude and longitude, which are
excluded fields: allow them in the backend user group. The button is displayed only with the latitude.
Access to map records is not needed.

If you uninstall tt_address, flush the TYPO3 caches. Its records disappear from the maps, map records stay.

..  _admin-geocoding:

Geocoding service
=================

In map records and tt_address records, the button :guilabel:`Get coordinates from the address` sends the address,
from the TYPO3 server, to an online service.
In the URL, `{address}` is replaced by the address. Leave the URL empty to disable the button.

Photon, by Komoot (default, free, no API key)
    `https://photon.komoot.io/api/?limit=5&q={address}`

    With this service, editors can also choose the official services of two countries. They are free and need no API key:

    *   swisstopo, for Switzerland (api3.geo.admin.ch),
    *   Géoplateforme, for France (data.geopf.fr).

    The last choice of each editor is kept. If you set another URL, only your service is used and there is no choice.

Géoplateforme only, for a website with French addresses
    `https://data.geopf.fr/geocodage/search?limit=5&q={address}`

Nominatim, on your own server or at a provider
    `https://nominatim.example.org/search?format=jsonv2&limit=5&q={address}`

The public server nominatim.openstreetmap.org allows at most one request per second for the whole website and no bulk search.
Read its `usage policy <https://operations.osmfoundation.org/policies/nominatim/>`__ before you use it.

..  _admin-privacy:

Privacy
=======

The browser of each visitor contacts:

*   the server of the selected map style, which provides the map images, when the map is about to be displayed on the screen,
*   server.arcgisonline.com (or tile.openstreetmap.org if the style is already ESRI World Imagery), only if the visitor clicks
    on the satellite button,
*   cdnjs.cloudflare.com, cdn.jsdelivr.net and api.mapbox.com, only if `useCdn` is on and the option needs them.

These servers receive the IP address of the visitor. The map servers have their own terms of use:
check that they fit the traffic of your website. The server of ÖPNVKarte, for example, is not meant for websites with high traffic.

..  _admin-csp:

Content Security Policy
=======================

If the feature `security.frontend.enforceContentSecurityPolicy` is enabled, allow the servers used by the maps.
Keep only the map servers of the styles you use, with `https://server.arcgisonline.com` and `https://*.openstreetmap.org` if you
display the satellite button, and keep `'nonce-proxy'`: it allows the inline styles with the size of the maps.

If `useCdn` is on, also add `https://cdnjs.cloudflare.com`, `https://cdn.jsdelivr.net` and `https://api.mapbox.com` to
`script-src` and `style-src`, and the first and the last one to `img-src`.

..  code-block:: yaml
    :caption: config/sites/<site>/csp.yaml

    inheritDefault: true
    mutations:
      - mode: extend
        directive: style-src
        sources:
          - "'nonce-proxy'"
      - mode: extend
        directive: img-src
        sources:
          - "data:"
          - "https://*.openstreetmap.org"
          - "https://*.openstreetmap.fr"
          - "https://*.openstreetmap.de"
          - "https://*.opentopomap.org"
          - "https://*.mtbmap.cz"
          - "https://*.osm.ch"
          - "https://server.arcgisonline.com"
          - "https://watercolormaps.collection.cooperhewitt.org"
          - "https://tile.memomaps.de"
          - "https://sgx.geodatenzentrum.de"
          - "https://data.geopf.fr"
          - "https://wmts.geo.admin.ch"

A nonce changes with each request, so a reverse proxy or a static file cache cannot store these pages. If you use one, let TYPO3
allow the inline styles of the maps by their hash instead, with these lines at the top of the same file:

..  code-block:: yaml
    :caption: config/sites/<site>/csp.yaml

    behavior:
      useNonce: false
      useHash: true
