..  _admin-manual:

==================
For administrators
==================

..  _admin-installation:

Installation
============

Version 5 needs TYPO3 12.4 LTS and PHP 8.1 or higher.

..  code-block:: bash

    composer require syradev/rt_simpleosm
    vendor/bin/typo3 extension:setup

Then include the static template :guilabel:`Simple OpenStreetMap` in your TypoScript template.

Before you update from version 4, read the notes at the top of the :ref:`changelog <changelog>`.

..  _admin-configuration:

Extension configuration
=======================

In :guilabel:`Admin Tools > Settings > Extension Configuration > rt_simpleosm`:

..  list-table::
    :header-rows: 1

    *   -   Option
        -   Default
        -   Description
    *   -   backendPluginInterfaceBackgroundImage
        -   map_background.jpg of the extension
        -   Background image of the content element in the Page module
    *   -   backendPluginInterfaceBackgroundColor
        -   #9ed284
        -   Background colour
    *   -   backendPluginInterfaceBackground
        -   off
        -   Use the colour instead of the image
    *   -   useCdn
        -   on
        -   Load Leaflet and its plugins from public servers. Turn it off to load them from your own server.
    *   -   geocodingServiceUrl
        -   Photon
        -   See :ref:`admin-geocoding`

..  _admin-templates:

Own templates
=============

To adapt the HTML, copy the Fluid templates and set your paths with these TypoScript constants:

..  code-block:: typoscript

    plugin.tx_rtsimpleosm_sosm.view {
        templateRootPath = EXT:my_sitepackage/Resources/Private/Templates/RtSimpleosm/
        partialRootPath = EXT:my_sitepackage/Resources/Private/Partials/RtSimpleosm/
        layoutRootPath = EXT:my_sitepackage/Resources/Private/Layouts/RtSimpleosm/
    }

Keep the attributes `id` of the map and of the caption menu: the JavaScript needs them.

..  _admin-geocoding:

Geocoding service
=================

The button :guilabel:`Get coordinates from the address` sends the address, from the TYPO3 server, to an online service.
In the URL, `{address}` is replaced by the address. Leave the URL empty to disable the button.

Photon, by Komoot (default, free, no API key)
    `https://photon.komoot.io/api/?limit=5&q={address}`

Nominatim, on your own server or at a provider
    `https://nominatim.example.org/search?format=jsonv2&limit=5&q={address}`

The public server nominatim.openstreetmap.org allows at most one request per second for the whole website and no bulk search.
Read its `usage policy <https://operations.osmfoundation.org/policies/nominatim/>`__ before you use it.

..  _admin-privacy:

Privacy
=======

The browser of each visitor contacts:

*   the server of the selected map style, which provides the map images,
*   cdnjs.cloudflare.com, cdn.jsdelivr.net and api.mapbox.com, only if `useCdn` is on and the option needs them.

These servers receive the IP address of the visitor. The map servers have their own terms of use:
check that they fit the traffic of your website.

..  _admin-csp:

Content Security Policy
=======================

If the feature `security.frontend.enforceContentSecurityPolicy` is enabled, allow the servers used by the maps.
Keep only the map servers of the styles you use. The lines cdnjs.cloudflare.com, cdn.jsdelivr.net and api.mapbox.com are not
needed if `useCdn` is off. Keep `'nonce-proxy'` in both cases: it allows the inline code of the maps.

..  code-block:: yaml
    :caption: config/sites/<site>/csp.yaml

    inheritDefault: true
    mutations:
      - mode: extend
        directive: script-src
        sources:
          - "'nonce-proxy'"
          - "https://cdnjs.cloudflare.com"
          - "https://cdn.jsdelivr.net"
          - "https://api.mapbox.com"
      - mode: extend
        directive: style-src
        sources:
          - "'nonce-proxy'"
          - "https://cdnjs.cloudflare.com"
          - "https://cdn.jsdelivr.net"
          - "https://api.mapbox.com"
      - mode: extend
        directive: img-src
        sources:
          - "data:"
          - "https://cdnjs.cloudflare.com"
          - "https://api.mapbox.com"
          - "https://*.openstreetmap.org"
          - "https://*.openstreetmap.fr"
          - "https://*.openstreetmap.de"
          - "https://*.opentopomap.org"
          - "https://*.mtbmap.cz"
          - "https://*.osm.ch"
          - "https://server.arcgisonline.com"
          - "https://watercolormaps.collection.cooperhewitt.org"
