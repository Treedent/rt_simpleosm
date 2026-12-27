..  _user-manual:

===========
For editors
===========

A map needs at least one record with a position, and a content element that displays it.

..  _user-record:

Create a map record
===================

#.  In the :guilabel:`Records` module, choose any page or folder and create a record of the type :guilabel:`Osm`.
#.  Type a title and an address.
#.  Choose the search service: swisstopo for an address in Switzerland, Géoplateforme in France, Photon elsewhere.
    If the address is not found, try another service. The list is not displayed if your administrator has set a service.
#.  Click on :guilabel:`Get coordinates from the address`. The latitude and the longitude are filled in.
    If several places match, choose the right one in the list below the button.
#.  Choose a marker icon and save.

You can also type the coordinates by hand, with a dot or a comma (46.1996). Coordinates that do not exist are refused.

A record can be hidden, or displayed between two dates only. In a translation, the title and address can be translated;
the position and the icon are those of the original record.

..  _user-plugin:

Insert the map
==============

#.  In the :guilabel:`Layout` module, add the content element :guilabel:`Simple OpenStreetMap` from the tab :guilabel:`Plugins`.
#.  In the tab :guilabel:`Map selection`, select one or more records. The caption menu lists them in this order.
#.  Set the :ref:`style <user-style>` and the :ref:`options <user-options>`.

..  _user-style:

Style
=====

..  list-table::
    :header-rows: 1

    *   -   Field
        -   Default
        -   Description
    *   -   Map style
        -   OpenStreetMap Mapnik
        -   See the pictures below.
    *   -   Map width
        -   100%
        -   A CSS size, such as `80%` or `600px`. A number without unit is in pixels.
    *   -   Map height
        -   400px
        -   A CSS size, such as `400px` or `50vh`.
    *   -   Map border radius
        -   2px
        -   Size of the rounded corners, `0` for none.

..  figure:: /Images/UserManual/map_styles.jpg
    :alt: The 20 map styles, each with its name and a map of the Eiffel Tower, or of Geneva for swisstopo

    The 20 map styles

..  _user-options:

Options
=======

..  list-table::
    :header-rows: 1

    *   -   Field
        -   Default
        -   Description
    *   -   Map zoom factor
        -   16
        -   From 0 (world) to 18 (buildings). With several markers, the map zooms out as far as needed to show them all.
    *   -   Map popup options
        -   Popup with title and address
        -   What is displayed: no marker, a marker alone, or a marker with a popup.
    *   -   Zoom on mouse wheel scroll
        -   off
        -   The mouse wheel zooms the map instead of scrolling the page.
    *   -   Display zoom buttons
        -   on
        -   Buttons :guilabel:`+` and :guilabel:`-`.
    *   -   Display fullscreen button
        -   on
        -   The map fills the screen of the visitor.
    *   -   Display satellite button
        -   off
        -   Button below the fullscreen button. It switches between the map style and ESRI World Imagery, or between
            ESRI World Imagery and OpenStreetMap Mapnik if the style is already ESRI World Imagery. The mini map does not change.
    *   -   Display navigational mini map
        -   off
        -   Overview in the bottom right corner.
    *   -   Add an external caption menu below the map
        -   off
        -   List of the markers. A click opens the popup of the marker.
    *   -   Group nearby markers
        -   off
        -   Markers close to each other are replaced by their number until the visitor zooms in. Useful with many markers.
    *   -   Do not block page scrolling
        -   off
        -   The mouse wheel and one finger scroll the page. The map is zoomed with Ctrl (or ⌘) and the wheel, and moved with
            two fingers. Replaces the option "Zoom on mouse wheel scroll".

..  _user-tt-address:

Address records (tt_address)
============================

If the extension tt_address is installed, its records can be selected like map records. The map uses:

*   the name or, if it is empty, the first, middle and last name, or the company,
*   the address, ZIP code, city and country, in the popup,
*   the latitude and longitude. An address without them is not displayed,
*   the marker icon, next to the coordinates.

To fill in the coordinates, type the address, choose the search service, then click on
:guilabel:`Get coordinates from the address`, below the latitude.
The street, ZIP code, city, region and country are used. The button is displayed to users who can edit the latitude,
and not in translations.

..  attention::

    If you type the coordinates of an address record by hand, use a dot (46.1996). With a comma, tt_address stores a wrong value.

..  _user-missing-map:

The map is not displayed
========================

If none of the selected records can be displayed, visitors see nothing. A message appears in the :guilabel:`Layout` module,
and on the website if you are logged in to the backend. Check that the records are not hidden, expired or deleted,
and that they have a latitude and a longitude.
