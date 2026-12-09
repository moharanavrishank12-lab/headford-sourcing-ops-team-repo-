// HeadFord Ops: menu toggle, filter auto-submit, confirm boxes, QR code.
(function () {
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-toggle]');
    if (t) { var el = document.getElementById(t.getAttribute('data-toggle')); if (el) { el.classList.toggle('open'); t.setAttribute('aria-expanded', el.classList.contains('open')); } }
  });
  document.addEventListener('change', function (e) { if (e.target.matches('[data-autosubmit]') && e.target.form) e.target.form.submit(); });
  document.addEventListener('submit', function (e) {
    var f = e.target, msg = f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });
  var q = document.getElementById('qr');
  if (q && typeof qrcode !== 'undefined') { var qr = qrcode(0, 'M'); qr.addData(q.getAttribute('data-uri')); qr.make(); q.innerHTML = qr.createSvgTag(5, 8); }
})();
