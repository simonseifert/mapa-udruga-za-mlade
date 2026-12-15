/* Zajednička pohrana za demo.
 *
 * Javni dio i /admin/ čitaju iste podatke: data/registar.json + izmjene iz localStorage.
 * Tako se u prezentaciji može urediti udruga u adminu i odmah pokazati na javnom dijelu.
 * U produkciji ovo zamjenjuje WordPress baza (post type "udruga" + REST).
 *
 * VAŽNO za produkciju: demo šalje pregledniku sva polja (i OIB, i neobjavljene zapise),
 * a "javna polja" samo skrivaju prikaz. To je ovdje prihvatljivo jer su svi podaci već
 * javni otvoreni podaci (data.rijeka.hr + Registar udruga RH). U pluginu javni REST
 * mora vraćati SAMO objavljene zapise i SAMO polja koja je Grad odobrio, filtrirano na
 * poslužitelju. Interna polja i nacrti dostupni su samo prijavljenim urednicima.
 */
(function () {
  const KEY = 'rud:v2';
  const BASE = (document.currentScript && document.currentScript.dataset.base) || '/';

  // Polja koja Grad odlučuje prikazati javno (točka 7.: "odlučiti koja su polja javna, a koja interna").
  const DEFAULT_SETTINGS = {
    javno: { adresa: true, oib: false, telefon: true, email: true, web: true, mreze: true, karta: true },
  };

  const read = () => {
    try { return JSON.parse(localStorage.getItem(KEY)) || {}; } catch { return {}; }
  };
  const write = s => localStorage.setItem(KEY, JSON.stringify(s));
  const state = () => Object.assign({ byId: {}, added: [], log: [], settings: null, views: {} }, read());

  let base = null;

  async function load() {
    if (!base) base = await fetch(BASE + 'data/registar.json').then(r => r.json());
    const s = state();
    // ugovor §4: bez precizne lokacije nema oznake (isti popis kao RUD_Model::PIN_COARSE u pluginu)
    const COARSE = ['locality', 'neighbourhood', 'suburb', 'hamlet', 'city_district', 'city', 'town', 'village', 'county', 'state', 'postcode', 'no-result'];
    const pin = it => COARSE.includes(it.precision) ? Object.assign(it, { lat: null, lng: null }) : it;
    const items = base.items.map(it => pin(Object.assign({}, it, s.byId[it.id] || {})))
      .concat(s.added.map(it => Object.assign({}, it, s.byId[it.id] || {})));
    return {
      generated: base.generated,
      sifrarnik: base.sifrarnik,
      items,
      settings: s.settings || DEFAULT_SETTINGS,
      log: s.log,
      views: s.views,
    };
  }

  function save(id, patch, user, action) {
    const s = state();
    const today = new Date().toISOString().slice(0, 10);
    s.byId[id] = Object.assign({}, s.byId[id] || {}, patch, { azurirano: today, azurirao: user });
    s.log.unshift({ t: new Date().toISOString(), user, action, target: id });
    write(s);
  }

  function add(rec, user) {
    const s = state();
    const id = 10000 + s.added.length + 1;
    const today = new Date().toISOString().slice(0, 10);
    const r = Object.assign({ id, objava: 'nacrt', azurirano: today, azurirao: user }, rec);
    s.added.push(r);
    s.log.unshift({ t: new Date().toISOString(), user, action: 'dodano', target: id });
    write(s);
    return r;
  }

  function setSettings(settings, user) {
    const s = state();
    s.settings = settings;
    s.log.unshift({ t: new Date().toISOString(), user, action: 'postavke javnih polja', target: null });
    write(s);
  }

  // Zbirni brojač (točka 6.): samo broj otvaranja, bez IP-a, kolačića ili pojmova pretrage.
  function count(id, kind) {
    const s = state();
    const k = kind + ':' + id;
    s.views[k] = (s.views[k] || 0) + 1;
    write(s);
  }

  function reset() { localStorage.removeItem(KEY); }

  // Sigurno umetanje teksta u HTML. Svi podaci idu kroz ovo.
  const esc = v => String(v == null ? '' : v)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

  // Samo http(s) poveznice, ništa drugo (javascript:, data: ...).
  const safeUrl = v => {
    if (!v) return null;
    let u = String(v).trim().split(/[\s,]+/)[0];
    if (!/^https?:\/\//i.test(u)) u = 'https://' + u.replace(/^\/+/, '');
    try { const p = new URL(u); return /^https?:$/.test(p.protocol) ? p.href : null; } catch { return null; }
  };

  window.RUD = { load, save, add, setSettings, count, reset, esc, safeUrl, DEFAULT_SETTINGS };
})();
