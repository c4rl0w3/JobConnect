/**
 * Wires an interactive Google Map with a draggable pin onto any element
 * marked with data-map-picker, alongside the free-text address field
 * handled by places-autocomplete.js. Typing/picking an address gets a
 * business most of the way there, but the exact building entrance often
 * sits away from the geocoded point — this lets the employer drop a pin
 * on the precise spot so job seekers can actually find it.
 *
 * Each data-map-picker container must carry:
 *   data-lat-input="id"       -> hidden <input> to receive latitude
 *   data-lng-input="id"       -> hidden <input> to receive longitude
 * and may carry:
 *   data-address-input="id"   -> the free-text address field it's paired
 *                                 with; dropping/dragging the pin reverse-
 *                                 geocodes into it if it's still empty.
 *
 * Unlike the autocomplete field, the pin does NOT write to the hidden lat/
 * lng inputs just by being shown at a default location — those only get
 * filled once the person actually drags the marker, clicks the map, or
 * picks an address suggestion. That keeps "pin your location" a real,
 * checkable step (see the required-field check in map-picker's callers)
 * rather than something that's silently already satisfied on page load.
 *
 * Exposes window.mapPickerSetLocation(latInputId, lat, lng, address) so
 * places-autocomplete.js can move the pin (and mark it confirmed) when
 * someone picks a suggestion from the text field instead of the map.
 *
 * Called as part of the combined Maps API callback in includes/header.php.
 */
(function () {
  var pickers = {}; // latInputId -> { map, marker, statusEl }

  // Pagadian City center — shown until a real coordinate exists.
  var DEFAULT_CENTER = { lat: 7.8257, lng: 123.4373 };

  function setStatus(statusEl, confirmed) {
    if (!statusEl) return;
    if (confirmed) {
      statusEl.textContent = 'Pin placed \u2713';
      statusEl.classList.add('map-picker-status-ok');
    } else {
      statusEl.textContent = 'Not pinned yet — drag the marker or tap the map.';
      statusEl.classList.remove('map-picker-status-ok');
    }
  }

  function confirmLocation(entry, latLng, reverseGeocode) {
    entry.latInput.value = latLng.lat();
    entry.lngInput.value = latLng.lng();
    // A real, user-driven pin exists now — fire native events so any other
    // listener (form validation, etc.) watching these inputs sees the change.
    entry.latInput.dispatchEvent(new Event('change', { bubbles: true }));
    setStatus(entry.statusEl, true);

    if (reverseGeocode && entry.addressInput && !entry.addressInput.value.trim() && entry.geocoder) {
      entry.geocoder.geocode({ location: latLng }, function (results, status) {
        if (status === 'OK' && results && results[0]) {
          entry.addressInput.value = results[0].formatted_address;
        }
      });
    }
  }

  function buildPicker(container) {
    var latInput = document.getElementById(container.dataset.latInput);
    var lngInput = document.getElementById(container.dataset.lngInput);
    if (!latInput || !lngInput) return;
    var addressInput = container.dataset.addressInput ? document.getElementById(container.dataset.addressInput) : null;
    var statusEl = container.parentElement ? container.parentElement.querySelector('.map-picker-status') : null;

    var hasExisting = latInput.value !== '' && lngInput.value !== '' && !isNaN(parseFloat(latInput.value));
    var start = hasExisting
      ? { lat: parseFloat(latInput.value), lng: parseFloat(lngInput.value) }
      : DEFAULT_CENTER;

    var map = new google.maps.Map(container, {
      center: start,
      zoom: hasExisting ? 17 : 14,
      streetViewControl: false,
      mapTypeControl: false,
      fullscreenControl: false,
    });
    var marker = new google.maps.Marker({
      position: start,
      map: map,
      draggable: true,
      title: 'Drag to your organization\u2019s exact location',
    });

    var entry = {
      map: map,
      marker: marker,
      latInput: latInput,
      lngInput: lngInput,
      addressInput: addressInput,
      statusEl: statusEl,
      geocoder: new google.maps.Geocoder(),
    };
    pickers[container.dataset.latInput] = entry;

    setStatus(statusEl, hasExisting);

    marker.addListener('dragend', function () {
      confirmLocation(entry, marker.getPosition(), true);
    });
    map.addListener('click', function (e) {
      marker.setPosition(e.latLng);
      confirmLocation(entry, e.latLng, true);
    });
  }

  function initMapPicker() {
    var containers = document.querySelectorAll('[data-map-picker]');
    if (!containers.length) return;
    if (!window.google || !google.maps) return;
    containers.forEach(buildPicker);
  }

  window.initMapPicker = initMapPicker;

  // Google calls this when the API key is rejected (wrong referrer, API not enabled, billing).
  // The address box keeps working as plain text; matching then falls back to comparing address words.
  window.gm_authFailure = function () {
    [].forEach.call(document.querySelectorAll('[data-map-picker]'), function (el) {
      el.classList.add('is-failed');
      el.textContent = 'Google Maps could not load, so you can type the address instead. Ask the site admin to check the Maps API key.';
    });
  };

  window.mapPickerSetLocation = function (latInputId, lat, lng) {
    var entry = pickers[latInputId];
    if (!entry) return;
    var pos = { lat: lat, lng: lng };
    entry.marker.setPosition(pos);
    entry.map.setCenter(pos);
    entry.map.setZoom(17);
    // The address field itself already has the picked suggestion's text,
    // so don't overwrite it with a reverse-geocoded string.
    confirmLocation(entry, entry.marker.getPosition(), false);
  };

  // Single entry point for the Maps API callback in includes/header.php —
  // runs both this file's and places-autocomplete.js's setup once the API
  // has loaded, regardless of which order the two scripts happened to load.
  window.initGoogleMapsWidgets = function () {
    if (window.initPlacesAutocomplete) window.initPlacesAutocomplete();
    initMapPicker();
  };
})();
