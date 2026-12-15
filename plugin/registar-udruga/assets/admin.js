/* Uređivanje udruge: karta s oznakom koja se povlači, logo iz medijske knjižnice, brojač znakova, najviše 3 interesa. */
(function ($) {
  const B = (window.RUD_ADMIN || {}).base || '', M = (window.RUD_ADMIN || {}).map || B + 'basemap/';
  const $lat = $('#rud_lat'), $lng = $('#rud_lng'), $man = $('#rud_pin_rucno');

  function style() {
    maplibregl.addProtocol('pmtiles', new pmtiles.Protocol().tile);
    const flavor = basemaps.namedFlavor('light');
    const pgz = basemaps.layers('protomaps', flavor, { lang: 'hr' }), oko = basemaps.layers('okolica', flavor, { lang: 'hr' });
    const okoL = l => Object.assign({}, l, { id: 'oko-' + l.id });
    return { version: 8, glyphs: M + 'fonts/{fontstack}/{range}.pbf', sprite: M + 'sprites/v4/light',
      sources: {
        okolica: { type: 'vector', url: 'pmtiles://' + M + 'okolica.pmtiles' },
        protomaps: { type: 'vector', url: 'pmtiles://' + M + 'pgz.pmtiles', attribution: '© OpenStreetMap' } },
      layers: [ ...oko.filter(l => l.type === 'background'), ...oko.filter(l => l.type !== 'background' && l.type !== 'symbol').map(okoL),
        ...pgz.filter(l => l.type !== 'background' && l.type !== 'symbol'), ...oko.filter(l => l.type === 'symbol').map(okoL),
        ...pgz.filter(l => l.type === 'symbol') ] };
  }

  const el = document.getElementById('rud-map');
  if (el && window.maplibregl) {
    const has = () => $lat.val() !== '' && $lng.val() !== '' && !isNaN(+$lat.val()) && !isNaN(+$lng.val());
    const map = new maplibregl.Map({ container: el, style: style(), center: has() ? [+$lng.val(), +$lat.val()] : [14.44, 45.33],
      zoom: has() ? 15 : 9, maxBounds: [[13.0, 44.0], [16.6, 46.1]], attributionControl: { compact: true }, cooperativeGestures: true,
      locale: { 'NavigationControl.ZoomIn': 'Približi', 'NavigationControl.ZoomOut': 'Udalji', 'NavigationControl.ResetBearing': 'Vrati na sjever', 'AttributionControl.ToggleAttribution': 'Prikaži ili sakrij izvore podataka', 'AttributionControl.MapFeedback': 'Povratna informacija o karti', 'LogoControl.Title': 'MapLibre logotip', 'CooperativeGesturesHandler.WindowsHelpText': 'Za zumiranje drži Ctrl i vrti kotačić', 'CooperativeGesturesHandler.MacHelpText': 'Za zumiranje drži ⌘ i vrti kotačić', 'CooperativeGesturesHandler.MobileHelpText': 'Karta se pomiče s dva prsta' } });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');
    const marker = new maplibregl.Marker({ draggable: true, color: '#035dac' });
    const $prec = $('#rud_precision');
    const put = (ll, manual) => {
      marker.setLngLat(ll).addTo(map);
      $lat.val(ll.lat.toFixed(7)); $lng.val(ll.lng.toFixed(7));
      if (manual) { $man.val('1'); $prec.val(''); }
    };

    // adresa -> oznaka na karti: gumb i automatski kad se adresa promijeni, osim ako je oznaku ručno postavio urednik
    const A = window.RUD_ADMIN || {}, COARSE = A.coarse || [];
    const $addr = $('#rud_address'), $btn = $('#rud-geo'), $msg = $('#rud-geo-msg');
    let lastQ = '';
    const geocode = () => {
      const q = ($addr.val() || '').trim();
      if (!q) { $msg.text('Prvo upišite adresu sjedišta (ulica i broj, mjesto).'); $addr.trigger('focus'); return; }
      lastQ = q; $btn.prop('disabled', true); $msg.text('Tražim adresu…');
      $.post(A.ajax, { action: 'rud_geokod', nonce: A.geoNonce, q: q }).done(r => {
        if (!r || !r.success) { $msg.text((r && r.data && r.data.msg) || 'Adresa nije pronađena.'); return; }
        const h = r.data.hits[0];
        if (!h) { $msg.text('Adresa nije pronađena. Provjerite upis (ulica i broj, mjesto) ili postavite oznaku klikom na kartu.'); return; }
        const coarse = COARSE.indexOf(h.type) !== -1;
        put({ lat: +h.lat, lng: +h.lng }, false);
        $man.val(''); $prec.val(h.type);
        map.flyTo({ center: [+h.lng, +h.lat], zoom: coarse ? 14 : 17, duration: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 800 });
        $msg.text(coarse
          ? 'Adresa je pronađena samo približno (' + h.label + '). Takva se oznaka ne prikazuje na javnoj karti: povucite je na točno mjesto.'
          : 'Oznaka je postavljena: ' + h.label + '. Provjerite je na karti i spremite.');
      }).fail(() => $msg.text('Pretraživanje adresa trenutno ne radi. Postavite oznaku klikom na kartu.'))
        .always(() => $btn.prop('disabled', false));
    };
    $btn.on('click', geocode);
    $addr.on('change', () => {
      const q = ($addr.val() || '').trim();
      if (!q || q === lastQ) return;
      if ($man.val() === '1') { $msg.text('Adresa je promijenjena, a oznaku je ručno postavio urednik. Kliknite "Pronađi adresu na karti" ako je želite premjestiti.'); return; }
      geocode();
    });
    if (has()) marker.setLngLat([+$lng.val(), +$lat.val()]).addTo(map);
    marker.on('dragend', () => put(marker.getLngLat(), true));
    map.on('click', e => put(e.lngLat, true));
    $lat.add($lng).on('change', () => { if (has()) { marker.setLngLat([+$lng.val(), +$lat.val()]).addTo(map); map.easeTo({ center: [+$lng.val(), +$lat.val()] }); $man.val('1'); $prec.val(''); } });
    $('#rud-clear-pin').on('click', () => { marker.remove(); $lat.val(''); $lng.val(''); $man.val(''); $prec.val(''); $msg.text('Oznaka je uklonjena s karte.'); });
  }

  // logo
  let frame;
  $('#rud-logo-pick').on('click', e => {
    e.preventDefault();
    frame = frame || wp.media({ title: 'Logo udruge', button: { text: 'Postavi logo' }, library: { type: 'image' }, multiple: false });
    frame.off('select').on('select', () => {
      const a = frame.state().get('selection').first().toJSON();
      $('#rud_logo').val(a.id);
      $('#rud-logo-img').attr('src', (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url)).prop('hidden', false);
      $('#rud-logo-rm').prop('hidden', false); $('#rud-logo-pick').text('Zamijeni logo');
    });
    frame.open();
  });
  $('#rud-logo-rm').on('click', () => { $('#rud_logo').val(''); $('#rud-logo-img').prop('hidden', true).attr('src', ''); $('#rud-logo-rm').prop('hidden', true); $('#rud-logo-pick').text('Odaberi logo'); });

  // brojač znakova opisa
  $('[data-count]').each(function () {
    const $t = $(this), $n = $('#' + $t.data('count')), max = +$t.attr('maxlength');
    const upd = () => $n.text($t.val().length + ' / ' + max + ' znakova');
    $t.on('input', upd); upd();
  });

  // najviše N kvačica (interesi)
  $('.rud-checks[data-max]').each(function () {
    const $g = $(this), max = +$g.data('max');
    const $msg = $('<p class="description" role="status" hidden>Najviše ' + max + ' interesa. Odznačite jedan da biste odabrali drugi.</p>').insertAfter($g);
    const upd = () => { const n = $g.find(':checked').length; $g.find('input:not(:checked)').prop('disabled', n >= max); $msg.prop('hidden', n < max); };
    $g.on('change', upd); upd();
  });
})(jQuery);

/* WordPress ne zna naziv statusa "arhivirano" u kutiji Objavi */
jQuery(function ($) {
  if ($('#original_post_status').val() === 'arhivirano') $('#post-status-display').text('Arhivirano');
});
