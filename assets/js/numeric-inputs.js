// Restricts any input marked class="numeric-only" (phone numbers, PWD ID
// numbers, etc.) to digits only — letters and symbols are stripped as the
// person types, and paste is sanitized too, rather than only being caught
// after the fact by server-side validation.
document.addEventListener('DOMContentLoaded', function () {
  function sanitize(el) {
    var digitsOnly = el.value.replace(/\D/g, '');
    if (digitsOnly !== el.value) { el.value = digitsOnly; }
  }
  document.querySelectorAll('input.numeric-only').forEach(function (el) {
    sanitize(el);
    el.addEventListener('input', function () { sanitize(el); });
    el.addEventListener('paste', function () {
      setTimeout(function () { sanitize(el); }, 0);
    });
  });
});
