/**
 * Wires the Google Places Autocomplete widget onto any address <input>
 * marked with data-places-autocomplete on the page. Used on the jobseeker
 * and employer sign-up forms and the employer company-profile edit form.
 *
 * Each input can optionally carry:
 *   data-lat-input="some_id"  -> id of a hidden <input> to receive latitude
 *   data-lng-input="some_id"  -> id of a hidden <input> to receive longitude
 *
 * When someone picks a suggestion, we fill the text field with Google's
 * formatted address and stash the coordinates in those hidden fields so
 * they travel to the server with the rest of the form. If someone just
 * types free text and never picks a suggestion, the address still submits
 * as plain text — we simply have no coordinates for it, and the map on job
 * listings falls back to text/photo only (see render_address_with_photo()).
 *
 * Called as the callback for the Maps JS API <script> tag (see
 * includes/header.php), so it only runs once the API has finished loading.
 */
function initPlacesAutocomplete() {
  var inputs = document.querySelectorAll('[data-places-autocomplete]');
  if (!inputs.length) return;
  if (!window.google || !google.maps || !google.maps.places) return;

  // Bias suggestions toward Pagadian City / Zamboanga del Sur, since that's
  // where this platform's employers and job seekers are based — people can
  // still search and pick anywhere, this just ranks nearby results first.
  var pagadianBounds = new google.maps.LatLngBounds(
    { lat: 7.75, lng: 123.35 },
    { lat: 7.90, lng: 123.55 }
  );

  inputs.forEach(function (input) {
    var latInput = input.dataset.latInput ? document.getElementById(input.dataset.latInput) : null;
    var lngInput = input.dataset.lngInput ? document.getElementById(input.dataset.lngInput) : null;

    var autocomplete = new google.maps.places.Autocomplete(input, {
      fields: ['formatted_address', 'geometry'],
      componentRestrictions: { country: 'ph' },
      bounds: pagadianBounds,
    });

    autocomplete.addListener('place_changed', function () {
      var place = autocomplete.getPlace();
      if (!place || !place.geometry || !place.geometry.location) {
        // Someone typed and pressed Enter without picking a suggestion —
        // leave their text alone and clear any stale coordinates so we
        // don't submit coordinates for a place they didn't actually pick.
        if (latInput) latInput.value = '';
        if (lngInput) lngInput.value = '';
        return;
      }
      if (place.formatted_address) input.value = place.formatted_address;
      if (latInput) latInput.value = place.geometry.location.lat();
      if (lngInput) lngInput.value = place.geometry.location.lng();
      // If this field has a paired map-picker pin (see map-picker.js), move
      // it to match the picked suggestion instead of leaving it unplaced.
      if (latInput && window.mapPickerSetLocation) {
        window.mapPickerSetLocation(latInput.id, place.geometry.location.lat(), place.geometry.location.lng());
      }
    });

    // If they edit the text after picking a suggestion, the coordinates no
    // longer necessarily match — clear them rather than silently keep
    // pointing a map at the old spot.
    input.addEventListener('input', function () {
      if (latInput) latInput.value = '';
      if (lngInput) lngInput.value = '';
    });
  });
}
window.initPlacesAutocomplete = initPlacesAutocomplete;
