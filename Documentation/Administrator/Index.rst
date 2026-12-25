.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../Includes.txt


.. _admin-manual:

Administrator Manual
====================

Target group: **Administrators**

You can adust backend plugin interface appearance by configuring the global extension.

    - Admin Tools > Settings > Extension Configuration > rt_simpleosm.

Here, you can configure :

    - The backend plugin interface background image,
    - The backend plugin interface background color,
    - Choosing between image or color for the backend plugin interface.
    - Choosing to download Leaflet library and plugins (JavaScript and CSS) from popular Content Delivery Network (Faster).
    - The URL of the geocoding service that finds the coordinates of an address.


Geocoding service
-----------------

The button "Get coordinates from the address" of the map records sends the address, from the TYPO3 server, to an online service.
In the URL, {address} is replaced by the address. Leave the URL empty to disable the button.

    - Photon, by Komoot (default, free, no API key) : https://photon.komoot.io/api/?limit=5&q={address}
    - Nominatim, on your own server or at a provider : https://nominatim.example.org/search?format=jsonv2&limit=5&q={address}

The public server nominatim.openstreetmap.org has a strict usage policy (at most 1 request per second for the whole website, no bulk search).
Read it before you use this server : https://operations.osmfoundation.org/policies/nominatim/



Content Security Policy
-----------------------

If the feature "security.frontend.enforceContentSecurityPolicy" is enabled, allow the servers used by the maps in config/sites/<site>/csp.yaml.
Keep only the map servers of the styles you use. The lines cdnjs.cloudflare.com, cdn.jsdelivr.net and api.mapbox.com are not needed if Leaflet is not loaded from a Content Delivery Network. Keep 'nonce-proxy' in both cases: it allows the inline code of the maps.

.. code-block:: yaml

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


.. figure:: ../Images/AdministratorManual/plugin_configuration.png
   :width: 677px
   :alt: OSM plugin configuration

   OSM plugin configuration.