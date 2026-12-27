/**
 * Displays the maps of the extension rt_simpleosm.
 *
 * Each map is an element with the id "map_<id>" and its configuration, in JSON, in the attribute "data-rt-simpleosm".
 * A map is created when it is about to be displayed: until then, the visitor does not contact its map server.
 *
 * The Leaflet map and its markers are then available to other scripts as window['map_<id>'] and window['mapMarkers_<id>'],
 * and in the "detail" of the event "rt-simpleosm:ready" of the element.
 */
(() => {
  const createLayers = (layers) => layers.map(({ url, options }) => L.tileLayer(url, options));

  function createMarker({ latlng, popup, title, icon, shadow }) {
    const hasPopup = popup !== '';
    const marker = L.marker(latlng, {
      icon: L.icon({
        iconUrl: icon,
        shadowUrl: shadow,
        iconSize: [25, 41],
        shadowSize: [60, 74],
        iconAnchor: [12, 41],
        shadowAnchor: [31, 51],
        popupAnchor: [0, -40],
      }),
      alt: title,
      interactive: hasPopup,
      keyboard: hasPopup,
    });

    return hasPopup ? marker.bindPopup(popup) : marker;
  }

  /**
   * The full screen and mini map plugins create links that only react to Enter
   */
  function makeButton(link) {
    link.setAttribute('role', 'button');
    link.addEventListener('keydown', (event) => {
      if (event.key === ' ') {
        event.preventDefault();
        event.stopPropagation();
        if (!event.repeat) {
          link.click();
        }
      }
    });
  }

  /**
   * The map follows the size of its container, which is zero in a closed tab or accordion.
   * Its markers are centred again until the view is changed, by the visitor for example.
   */
  function followContainerSize(map, miniMap, fitMarkers) {
    let center = map.getCenter();
    let zoom = map.getZoom();
    let timer;
    new ResizeObserver(() => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        const container = map.getContainer();
        if (container.clientWidth === 0 || container.clientHeight === 0) {
          return;
        }
        // Leaflet moves the centre by some pixels when it adapts to a new size
        const isUnchanged = map.getZoom() === zoom && map.project(center).distanceTo(map.project(map.getCenter())) < 10;
        map.invalidateSize(false);
        miniMap?._miniMap.invalidateSize(false);
        if (isUnchanged) {
          fitMarkers();
          center = map.getCenter();
          zoom = map.getZoom();
        }
      }, 100);
    }).observe(map.getContainer());
  }

  /**
   * @returns {function(number): void} opens the popup of the marker with this position in the configuration
   */
  function createMap(element) {
    const config = JSON.parse(element.dataset.rtSimpleosm);
    const id = element.id.replace('map_', '');
    const isClustered = config.clusterLabel !== undefined;

    const map = L.map(element, config.mapOptions);
    map.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
    map.on('popupopen', ({ popup }) => {
      popup.getElement().querySelector('.leaflet-popup-close-button')?.setAttribute('aria-label', config.closePopupLabel);
    });
    const layers = createLayers(config.layers);
    layers.forEach((layer) => layer.addTo(map));

    if (config.zoomControl) {
      L.control.zoom(config.zoomControl).addTo(map);
    }

    const markers = config.markers.map(createMarker);
    const group = isClustered
      ? new L.MarkerClusterGroup({ clusterLabel: (cluster) => config.clusterLabel.replace('%s', cluster.getChildCount()) })
      : L.featureGroup();
    markers.forEach((marker) => group.addLayer(marker));
    const fitMarkers = () => map.fitBounds(group.getBounds(), { padding: [25, 25], maxZoom: config.zoom, animate: false });
    fitMarkers();
    if (config.showMarkers) {
      map.addLayer(group);
    }

    let miniMap = null;
    if (config.miniMap) {
      miniMap = new L.Control.MiniMap(createLayers(config.layers)[0], { toggleDisplay: true, strings: config.miniMap }).addTo(map);
      makeButton(miniMap.getContainer().querySelector('.leaflet-control-minimap-toggle-display'));
    }
    followContainerSize(map, miniMap, fitMarkers);

    if (config.fullscreen) {
      const fullscreen = new L.Control.Fullscreen(config.fullscreen).addTo(map);
      makeButton(fullscreen.getContainer().querySelector('a'));
    }
    // Below the full screen button
    if (config.satellite) {
      new L.Control.Satellite({
        layers,
        alternativeLayers: createLayers(config.satellite.layers),
        title: config.satellite.title,
      }).addTo(map);
    }

    window[`map_${id}`] = map;
    window[`mapMarkers_${id}`] = markers;
    element.dispatchEvent(new CustomEvent('rt-simpleosm:ready', { bubbles: true, detail: { map, markers } }));

    return (index) => {
      const marker = markers[index];
      if (isClustered) {
        // A marker inside a cluster has to be revealed before its popup can be opened
        group.zoomToShowLayer(marker, () => marker.openPopup());
      } else {
        marker.openPopup();
        map.setView(marker.getLatLng());
      }
    };
  }

  const createdMaps = new Map();

  /** Creates the map the first time only */
  function getMap(element) {
    if (!createdMaps.has(element)) {
      let openMarker = null;
      try {
        openMarker = createMap(element);
      } catch (error) {
        // The other maps of the page are still displayed
        console.error(`rt_simpleosm: ${element.id} cannot be displayed`, error);
      }
      createdMaps.set(element, openMarker);
    }

    return createdMaps.get(element);
  }

  const observer = new IntersectionObserver((entries) => {
    entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
      observer.unobserve(target);
      getMap(target);
    });
  }, { rootMargin: '300px' });

  document.querySelectorAll('[data-rt-simpleosm]').forEach((element) => {
    observer.observe(element);
    document.querySelectorAll(`[id^="mapMarker-${element.id.replace('map_', '')}-"]`).forEach((link) => {
      // The menu can be reached before the map
      link.addEventListener('click', () => getMap(element)?.(Number(link.id.split('-').pop())));
    });
  });
})();
