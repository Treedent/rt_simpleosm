/**
 * Leaflet control of the extension rt_simpleosm: button that switches between two sets of tile layers,
 * the map style and the satellite view.
 *
 * new L.Control.Satellite({ layers: [...], alternativeLayers: [...], title: { false: '...', true: '...' } }).addTo(map);
 *
 * "layers" are those already on the map. The others are only loaded when the button is used.
 */
L.Control.Satellite = L.Control.extend({
  options: {
    position: 'topleft',
    layers: [],
    alternativeLayers: [],
    // What a click displays: "false" with the original layers, "true" with the alternative ones
    title: { false: 'Satellite view', true: 'Map view' },
  },

  onAdd: function () {
    const container = L.DomUtil.create('div', 'leaflet-control-satellite leaflet-bar leaflet-control');
    this._isSwitched = false;
    this._link = L.DomUtil.create('a', 'leaflet-control-satellite-button', container);
    this._link.href = '#';
    this._link.setAttribute('role', 'button');
    this._updateTitle();
    L.DomEvent.disableClickPropagation(container);
    L.DomEvent.on(this._link, 'click', this._onClick, this);
    L.DomEvent.on(this._link, 'keydown', this._onKeyDown, this);

    return container;
  },

  onRemove: function () {
    L.DomEvent.off(this._link, 'click', this._onClick, this);
    L.DomEvent.off(this._link, 'keydown', this._onKeyDown, this);
  },

  toggle: function () {
    const { layers, alternativeLayers } = this.options;
    (this._isSwitched ? alternativeLayers : layers).forEach((layer) => layer.remove());
    this._isSwitched = !this._isSwitched;
    // Same order as in the list: labels are drawn over the imagery
    (this._isSwitched ? alternativeLayers : layers).forEach((layer) => layer.addTo(this._map));
    this._updateTitle();

    return this;
  },

  _onClick: function (event) {
    L.DomEvent.preventDefault(event);
    this.toggle();
  },

  // A link only reacts to Enter, a button also to the space bar
  _onKeyDown: function (event) {
    if (event.key === ' ' && !event.repeat) {
      this._onClick(event);
    }
  },

  _updateTitle: function () {
    const title = this.options.title[this._isSwitched];
    this._link.title = title;
    this._link.setAttribute('aria-label', title);
  },
});
