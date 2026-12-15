/* Boja interesa: provjera kontrasta bijelog teksta (WCAG 2.x) prije slanja obrasca, ista formula kao na poslužitelju. */
(function ($) {
  function contrast(hex) {
    const m = /^#([0-9a-f]{6})$/i.exec(hex || '');
    if (!m) return 21;
    let l = 0;
    [0.2126, 0.7152, 0.0722].forEach(function (w, i) {
      const c = parseInt(m[1].substr(i * 2, 2), 16) / 255;
      l += w * (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
    });
    return 1.05 / (l + 0.05);
  }
  function check(e) {
    const $f = $(e.target).closest('form'), $c = $f.find('#rud_boja');
    if (!$c.length) return;
    const v = $c.val(), r = contrast(v);
    $f.find('.rud-boja-err').remove();
    if (r >= 4.5) return;
    e.preventDefault(); e.stopImmediatePropagation();
    const msg = 'Boja ' + v + ' je presvijetla za bijeli tekst (kontrast ' + r.toFixed(1).replace('.', ',') + ' : 1, treba najmanje 4,5 : 1). Odaberite tamniju boju.';
    $('<div class="notice notice-error inline rud-boja-err" role="alert"><p></p></div>').find('p').text(msg).end().insertAfter($c.closest('.form-field, td'));
    $c.attr('aria-invalid', 'true').trigger('focus');
    if (window.wp && wp.a11y) wp.a11y.speak(msg, 'assertive');
    return false;
  }
  document.addEventListener('click', function (e) { if (e.target && e.target.id === 'submit' && e.target.closest('#addtag')) check(e); }, true);
  document.addEventListener('submit', function (e) { if (e.target && e.target.id === 'edittag') check(e); }, true);
  $(document).on('input change', '#rud_boja', function () { $(this).removeAttr('aria-invalid').closest('form').find('.rud-boja-err').remove(); });
})(jQuery);
