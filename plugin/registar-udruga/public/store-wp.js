/* Javni dio čita podatke iz WordPressa (REST /registar/v1/podaci).
 * Isto sučelje kao prototipov shared/store.js, pa je kod javnog dijela isti u oba.
 * REST vraća samo objavljene udruge i samo javna polja; filtrira poslužitelj. */
(function () {
  const CFG = window.RUD_CFG || {};
  const DEFAULT_SETTINGS = { javno: { adresa: true, oib: false, telefon: true, email: true, web: true, mreze: true, karta: true } };
  let cache = null;

  function load() {
    if (!cache) cache = fetch(CFG.api + 'podaci', { headers: { Accept: 'application/json' } })
      .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(d => Object.assign({ settings: DEFAULT_SETTINGS, log: [], views: {} }, d))
      .catch(e => { cache = null; throw e; }); // neuspjelo učitavanje se ne pamti, pa Pokušaj ponovno stvarno ponovi zahtjev
    return cache;
  }

  /* Zbirni brojač otvaranja: samo id i vrsta. Bez kolačića, bez IP-a, bez pojmova pretrage.
   * Isti profil u istoj kartici broji se jednom. */
  const seen = new Set();
  function count(id, kind) {
    const k = kind + ':' + id;
    if (seen.has(k)) return;
    seen.add(k);
    try {
      fetch(CFG.api + 'brojac', { method: 'POST', keepalive: true, headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: Number(id), kind }) }).catch(() => {});
    } catch (e) {}
  }

  const esc = v => String(v == null ? '' : v)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

  const safeUrl = v => {
    if (!v) return null;
    let u = String(v).trim().split(/[\s,]+/)[0];
    if (!/^https?:\/\//i.test(u)) u = 'https://' + u.replace(/^\/+/, '');
    try { const p = new URL(u); return /^https?:$/.test(p.protocol) ? p.href : null; } catch { return null; }
  };

  const noop = () => {};
  window.RUD = { load, count, esc, safeUrl, DEFAULT_SETTINGS, save: noop, add: noop, setSettings: noop, reset: noop };
})();
