(() => {
  'use strict';
  const $ = (s, d = document) => d.querySelector(s), $$ = (s, d = document) => [...d.querySelectorAll(s)];
  const BASE = document.body.dataset.base;
  document.documentElement.classList.add('js');
  const CACERES = [39.4745, -6.3712], PROVINCIA = [[38.95, -7.6], [40.55, -4.9]];
  const el = (t, p = {}, ...h) => { const n = Object.assign(document.createElement(t), p); n.append(...h); return n; };
  const leer = (id) => { const n = document.getElementById(id); return n ? JSON.parse(n.textContent) : null; };
  const guardado = { leer() { try { return JSON.parse(localStorage.getItem('patitas-avisos') || '[]'); } catch { return []; } }, poner(l) { try { localStorage.setItem('patitas-avisos', JSON.stringify(l.slice(0, 40))); } catch {} } };
  const api = (r, p) => fetch(BASE + 'api/' + r + '?' + new URLSearchParams(p)).then((x) => x.json().then((j) => { if (!x.ok) throw new Error(j.error || 'Error'); return j; }));

  // ---------- Ubicación ----------
  const ubicar = () => new Promise((ok, mal) => {
    if (!navigator.geolocation) return mal(new Error('Este aparato no da la ubicación. Escribe la calle.'));
    navigator.geolocation.getCurrentPosition((p) => ok({ lat: p.coords.latitude, lng: p.coords.longitude, precision: p.coords.accuracy }),
      (e) => mal(new Error(e.code === 1 ? 'No tenemos permiso para ver tu ubicación. Actívalo en el navegador o escribe la calle.' : 'No hemos podido encontrar tu ubicación. Escribe la calle.')),
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 });
  });
  const dentro = (a, b) => a > PROVINCIA[0][0] && a < PROVINCIA[1][0] && b > PROVINCIA[0][1] && b < PROVINCIA[1][1];

  // ---------- Sugerencias de calles ----------
  function sugerencias(input, elegir, cerca) {
    const lista = document.getElementById(input.getAttribute('aria-controls'));
    let datos = [], i = -1, reloj, vez = 0;
    const cerrar = () => { lista.hidden = true; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); i = -1; };
    const marcar = (n) => { i = n; [...lista.children].forEach((l, k) => l.setAttribute('aria-selected', k === n)); const l = lista.children[n]; if (l) { input.setAttribute('aria-activedescendant', l.id); l.scrollIntoView({ block: 'nearest' }); } };
    const tomar = (n) => { const d = datos[n]; if (!d) return; input.value = d.zona ? d.t : `${d.t}, ${d.s}`; cerrar(); elegir(d); };
    const pintar = (nota) => {
      lista.replaceChildren(...(datos.length ? datos.map((d, k) => { const l = el('li', { id: lista.id + k }, d.t, el('small', { textContent: d.s })); l.setAttribute('role', 'option'); l.addEventListener('pointerdown', (e) => e.preventDefault()); l.addEventListener('click', () => tomar(k)); return l; }) : [el('li', { className: 'nada', textContent: nota })]));
      lista.hidden = false; input.setAttribute('aria-expanded', 'true');
    };
    input.addEventListener('input', () => {
      clearTimeout(reloj);
      const q = input.value.trim();
      if (q.length < 2) return cerrar();
      reloj = setTimeout(async () => {
        const yo = ++vez, c = cerca && cerca();
        try { const r = await api('calles', c ? { q, lat: c.lat, lng: c.lng } : { q }); if (yo !== vez) return; datos = r; i = -1; pintar('No encontramos esa calle en la provincia. Prueba con el pueblo o marca el mapa.'); }
        catch { if (yo === vez) { datos = []; pintar('No hay conexión con el callejero. Marca el punto en el mapa.'); } }
      }, 220);
    });
    input.addEventListener('keydown', (e) => {
      if (lista.hidden || !datos.length) { if (e.key === 'Enter' && !lista.hidden) e.preventDefault(); return; }
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); marcar((i + (e.key === 'ArrowDown' ? 1 : -1) + datos.length) % datos.length); }
      else if (e.key === 'Enter') { e.preventDefault(); tomar(i < 0 ? 0 : i); }
      else if (e.key === 'Escape') cerrar();
    });
    input.addEventListener('blur', () => setTimeout(cerrar, 150));
  }
  const punto = async (d) => (d.lat ? d : { ...d, ...(await api('punto', { id: d.id, tipo: d.tipo, q: d.q })) });

  // ---------- Mapas ----------
  const COLOR = { perdido: '#b5301f', visto: '#1a6690', encontrado: '#2a7046', refugio: '#633312', yo: '#26211d' };
  const chincheta = (tipo, n) => L.divIcon({ className: 'chincheta', iconSize: [32, 42], iconAnchor: [16, 41], popupAnchor: [0, -36], html: `<svg width="32" height="42" viewBox="0 0 32 42"><path fill="${COLOR[tipo]}" stroke="#fff" stroke-width="2" d="M16 1.500C8 1.5 2 7.5 2 15c0 10 14 25 14 25s14-15 14-25C30 7.5 24 1.5 16 1.500z"/>${n ? '' : '<circle cx="16" cy="15" r="5" fill="#fff"/>'}</svg>${n ? `<b>${n}</b>` : ''}` });
  function mapa(n, op = {}) {
    const calles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' });
    const aerea = L.tileLayer('https://www.ign.es/wmts/pnoa-ma?service=WMTS&request=GetTile&version=1.0.0&format=image/jpeg&layer=OI.OrthoimageCoverage&style=default&tilematrixset=GoogleMapsCompatible&tilematrix={z}&tilerow={y}&tilecol={x}', { maxZoom: 19, attribution: 'PNOA CC BY 4.0 scne.es' });
    const m = L.map(n, { layers: [calles], zoomControl: false, scrollWheelZoom: op.rueda ?? false, maxBounds: [[38, -9], [41.5, -3.5]], minZoom: 7, ...op.mapa }).setView(CACERES, 13);
    L.control.zoom({ position: 'bottomright', zoomInTitle: 'Acercar', zoomOutTitle: 'Alejar' }).addTo(m);
    L.control.layers({ Calles: calles, 'Foto aérea': aerea }, null, { position: 'topright' }).addTo(m);
    m.attributionControl.setPrefix('');
    return m;
  }

  // ---------- Elegir el lugar en un formulario ----------
  function lugar(caja) {
    const input = $('[name=direccion]', caja), lat = $('[name=lat]', caja), lng = $('[name=lng]', caja), est = $('[data-estado-lugar]', caja);
    const decir = (t, bien) => { est.textContent = t; est.classList.toggle('bien', !!bien); };
    let pin, m, posicion = null;
    const iniciar = () => {
      if (m) return m;
      m = mapa($('[data-mapa-elegir]', caja), { mapa: { tap: false } });
      m.on('click', (e) => poner(e.latlng.lat, e.latlng.lng, { mirar: true }));
      if (lat.value) poner(+lat.value, +lng.value, {});
      return m;
    };
    async function nombrar(a, b) {
      try { const d = await api('inversa', { lat: a, lng: b }); input.value = d.direccion; decir('Punto marcado: ' + d.direccion, true); }
      catch (e) { decir(dentro(a, b) ? 'Punto marcado en el mapa.' : 'Ese punto queda fuera de la provincia de Cáceres.', dentro(a, b)); }
    }
    function poner(a, b, { mirar, zoom } = {}) {
      iniciar();
      lat.value = a.toFixed(6); lng.value = b.toFixed(6); caja.classList.remove('con-error'); $(':scope > .error', caja)?.remove();
      if (!pin) { pin = L.marker([a, b], { icon: chincheta('yo'), draggable: true, autoPan: true }).addTo(m); pin.on('dragend', () => { const p = pin.getLatLng(); poner(p.lat, p.lng, { mirar: true }); }); }
      else pin.setLatLng([a, b]);
      if (zoom) m.setView([a, b], zoom); else if (!mirar) m.setView([a, b], Math.max(m.getZoom(), 16));
      if (mirar) nombrar(a, b); else decir('Punto marcado. Arrástralo si hace falta.', true);
    }
    sugerencias(input, async (d) => {
      decir('Buscando en el mapa…');
      try { const p = await punto(d); poner(p.lat, p.lng, { zoom: d.zona ? 14 : 17 }); if (d.zona) decir('Es el centro del pueblo. Mueve la chincheta al lugar exacto.', true); }
      catch { decir('No hemos podido situar esa calle. Toca el mapa para marcar el punto.'); }
    }, () => posicion);
    input.addEventListener('change', () => { if (!input.value.trim()) { lat.value = lng.value = ''; } });
    $('[data-ubicar]', caja).addEventListener('click', async (e) => {
      const b = e.currentTarget; b.disabled = true; decir('Buscando tu ubicación…');
      try { const p = await ubicar(); posicion = p; if (!dentro(p.lat, p.lng)) throw new Error('Estás fuera de la provincia de Cáceres. Escribe la calle.'); poner(p.lat, p.lng, { zoom: 17, mirar: true }); }
      catch (x) { decir(x.message); }
      b.disabled = false;
    });
    if ('IntersectionObserver' in window) new IntersectionObserver((v, o) => { if (v[0].isIntersecting) { iniciar(); o.disconnect(); } }, { rootMargin: '300px' }).observe(caja); else iniciar();
    caja.poner = poner; caja.vacio = () => !lat.value;
  }

  // ---------- Fotos: miniaturas, reducción y lugar guardado en la foto ----------
  async function gps(f) {
    try {
      const v = new DataView(await f.slice(0, 262144).arrayBuffer());
      if (v.getUint16(0) !== 0xffd8) return null;
      for (let o = 2; o < v.byteLength - 12;) {
        const t = v.getUint16(o), n = v.getUint16(o + 2);
        if (t === 0xffe1 && v.getUint32(o + 4) === 0x45786966) {
          const b = o + 10, le = v.getUint16(b) === 0x4949, u16 = (p) => v.getUint16(p, le), u32 = (p) => v.getUint32(p, le);
          const dir = (p, f2) => { for (let k = 0, c = u16(p); k < c; k++) f2(u16(p + 2 + k * 12), p + 2 + k * 12); };
          let g = 0, exif = 0, r = {}, cuando = null;
          dir(b + u32(b + 4), (id, p) => { if (id === 0x8825) g = b + u32(p + 8); if (id === 0x8769) exif = b + u32(p + 8); });
          if (exif) dir(exif, (id, p) => { if (id === 0x9003) { let s = ''; for (let k = 0; k < 19; k++) s += String.fromCharCode(v.getUint8(b + u32(p + 8) + k)); if (/^\d{4}:\d\d:\d\d \d\d:\d\d/.test(s)) cuando = s.slice(0, 10).replace(/:/g, '-') + 'T' + s.slice(11, 16); } });
          const grados = (p) => { const q = b + u32(p + 8), x = (k) => u32(q + k * 8) / (u32(q + k * 8 + 4) || 1); return x(0) + x(1) / 60 + x(2) / 3600; };
          if (g) dir(g, (id, p) => { if (id === 1 || id === 3) r[id] = String.fromCharCode(v.getUint8(p + 8)); if (id === 2 || id === 4) r[id] = grados(p); });
          const la = r[2] * (r[1] === 'S' ? -1 : 1), lo = r[4] * (r[3] === 'W' ? -1 : 1);
          return { lat: la || null, lng: lo || null, cuando };
        }
        if ((t & 0xff00) !== 0xff00) break;
        o += 2 + n;
      }
    } catch {}
    return null;
  }
  /** Reduce a 1600 px y comprime en WebP (o JPG si el navegador no sabe): de varios MB a unos 200 KB. */
  async function reducir(f, webp) {
    try {
      let im;
      try { im = await createImageBitmap(f, { imageOrientation: 'from-image' }); }
      catch { const u = URL.createObjectURL(f); im = new Image(); im.src = u; await im.decode(); URL.revokeObjectURL(u); }
      let w = im.naturalWidth || im.width, h = im.naturalHeight || im.height;
      const k = Math.min(1, 1600 / Math.max(w, h)), W = Math.round(w * k), H = Math.round(h * k);
      const pintar = (o, x, y) => { const c = el('canvas', { width: x, height: y }), g = c.getContext('2d'); g.imageSmoothingQuality = 'high'; g.fillStyle = '#fff'; g.fillRect(0, 0, x, y); g.drawImage(o, 0, 0, x, y); return c; };
      // A mitades: queda más nítido que de un salto
      let o = im; while (w > W * 2) { w = Math.round(w / 2); h = Math.round(h / 2); o = pintar(o, w, h); }
      const c = pintar(o, W, H); im.close?.();
      const sacar = (t, q) => new Promise((ok) => c.toBlob(ok, t, q));
      let b = webp ? await sacar('image/webp', 0.8) : null;
      if (!b || b.type !== 'image/webp') b = await sacar('image/jpeg', 0.82);
      if (!b || (b.size >= f.size && k === 1 && /jpe?g|webp/.test(f.type))) return f;
      return new File([b], b.type === 'image/webp' ? 'foto.webp' : 'foto.jpg', { type: b.type });
    } catch { return f; }
  }
  /** Petición con progreso de subida (fetch no lo da). */
  const enviar = (url, datos, cabecera, avance) => new Promise((ok, mal) => {
    const x = new XMLHttpRequest();
    x.open('POST', url); x.timeout = 120000; x.setRequestHeader(cabecera, '1');
    x.upload.onprogress = (e) => { if (e.lengthComputable) avance?.(e.loaded / e.total); };
    x.onload = () => ok({ estado: x.status, tipo: x.getResponseHeader('content-type') || '', texto: x.responseText });
    x.onerror = x.ontimeout = () => mal(new Error('red'));
    x.send(datos);
  });
  /** La muralla que se va levantando con el perro encima. */
  const muralla = (caja) => {
    const t = $('[data-carga-texto]', caja), m = $('.muralla', caja), i = $('i', m), perro = $('img', m);
    return (p, texto, clase = '') => {
      caja.hidden = p === null; if (p === null) return;
      const n = Math.round(p * 100);
      i.style.transform = `scaleX(${p})`; perro.style.left = `calc(${n}% - ${(n / 100) * 46}px)`;
      m.setAttribute('aria-valuenow', n); caja.className = 'carga ' + clase; t.textContent = texto;
    };
  };
  function fotos(caja) {
    const gal = $('[data-galeria]', caja), cam = $('[data-camara]', caja), mini = $('[data-miniaturas]', caja), max = +caja.dataset.max, webp = 'webp' in caja.dataset;
    const barra = muralla($('[data-carga]', caja));
    let l = [], activas = 0, esperando = [];
    const total = () => (l.length ? l.reduce((s, x) => s + (x.estado === 'lista' || x.estado === 'fallo' ? 1 : x.p * 0.94), 0) / l.length : 1);
    const acabada = () => l.every((x) => x.estado === 'lista' || x.estado === 'fallo');
    const resumen = () => {
      const listas = l.filter((x) => x.estado === 'lista').length, mal = l.filter((x) => x.estado === 'fallo').length, n = l.length;
      if (!n) barra(null);
      else if (!acabada()) barra(total(), l.some((x) => x.estado === 'subiendo' || x.estado === 'cola') ? `Subiendo ${n > 1 ? `${Math.min(listas + 1, n)} de ${n} fotos` : 'la foto'}, ${Math.round(total() * 100)} %` : 'Preparando la foto…', 'anda');
      else if (mal) barra(1, mal === 1 ? 'Una foto no se ha subido. Toca «Reintentar» o publica igualmente: la enviaremos con el aviso.' : `${mal} fotos no se han subido. Toca «Reintentar» o publica igualmente: las enviaremos con el aviso.`, 'mal');
      else barra(1, n === 1 ? 'Foto lista' : `${n} fotos listas`, 'bien');
      caja.progreso?.(total());
      if (acabada()) { esperando.forEach((f) => f()); esperando = []; }
    };
    const pintar = () => {
      mini.replaceChildren(...l.map((x, i) => {
        const quitar = el('button', { type: 'button', innerHTML: '<svg class="ic" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>' });
        quitar.setAttribute('aria-label', 'Quitar la foto ' + (i + 1));
        quitar.addEventListener('click', () => { x.quitada = true; URL.revokeObjectURL(x.u); l = l.filter((y) => y !== x); sincronizar(); });
        const f = el('figure', { className: 'f-' + x.estado }, el('img', { src: x.u, alt: 'Foto ' + (i + 1) }), el('i', { className: 'velo' }), quitar);
        x.nodo = f; f.style.setProperty('--p', x.p);
        if (x.estado === 'fallo') { const r = el('button', { type: 'button', className: 'otra', textContent: 'Reintentar' }); r.addEventListener('click', () => { x.estado = 'cola'; x.veces = 0; x.p = 0; sincronizar(); turno(); }); f.append(r); }
        if (x.ficha) f.append(el('input', { type: 'hidden', name: 'subidas[]', value: x.ficha }));
        return f;
      }));
    };
    // En el campo de archivos solo quedan las que no se han podido subir: irán con el formulario
    const sincronizar = () => { const t = new DataTransfer(); l.forEach((x) => { if (!x.ficha && x.f) t.items.add(x.f); }); gal.files = t.files; pintar(); resumen(); };
    async function subir(x) {
      x.estado = 'subiendo'; pintar();
      const d = new FormData(); d.append('foto', x.f); d.append('_f', caja.dataset.firma);
      try {
        const r = await enviar(caja.dataset.subir, d, 'X-Foto', (p) => { x.p = p; x.nodo?.style.setProperty('--p', p); resumen(); });
        const j = JSON.parse(r.texto);
        if (!j.f) { const e = new Error(j.error || 'Error'); e.fin = r.estado < 500; throw e; }
        x.ficha = j.f; x.estado = 'lista'; x.p = 1;
      } catch (e) {
        x.veces = (x.veces || 0) + 1; x.p = 0;
        if (e.fin || x.veces > 3) x.estado = 'fallo';
        else { x.estado = 'cola'; x.luego = Date.now() + 1500 * x.veces ** 2; setTimeout(turno, 1500 * x.veces ** 2 + 20); }
      }
    }
    // De dos en dos, para no saturar ni el móvil ni el servidor
    function turno() {
      while (activas < 2) {
        const x = l.find((y) => y.estado === 'cola' && (y.luego || 0) <= Date.now()); if (!x) break;
        activas++; subir(x).finally(() => { activas--; if (!x.quitada) sincronizar(); turno(); });
      }
    }
    async function sumar(archivos) {
      archivos = [...archivos].filter((f) => /^image\//.test(f.type) || /\.(hei[cf]|jpe?g|png|webp)$/i.test(f.name)).slice(0, max - l.length);
      const form = caja.closest('form'), sitio = form && $('[data-lugar]', form), cuando = form && $('[name=fecha]', form);
      caja.classList.remove('con-error'); $(':scope > .error', caja)?.remove();
      const nuevas = archivos.map((f) => ({ orig: f, f: null, u: URL.createObjectURL(f), estado: 'preparando', p: 0 }));
      l.push(...nuevas); sincronizar();
      for (const x of nuevas) {
        const d = await gps(x.orig);
        if (d && d.lat && sitio && sitio.vacio && sitio.vacio() && dentro(d.lat, d.lng)) sitio.poner(d.lat, d.lng, { mirar: true, zoom: 17 });
        if (d && d.cuando && cuando && !cuando.dataset.tocado && d.cuando <= cuando.value && /\/publicar\/(visto|encontrado)/.test(location.pathname)) cuando.value = d.cuando;
        x.f = await reducir(x.orig, webp); x.orig = null;
        if (x.quitada) continue;
        const u = x.u; x.u = URL.createObjectURL(x.f); URL.revokeObjectURL(u); x.estado = 'cola'; sincronizar(); turno();
      }
    }
    gal.addEventListener('change', () => { const a = [...gal.files]; sumar(a); });
    cam.addEventListener('change', async () => { const a = [...cam.files]; cam.value = ''; await sumar(a); });
    addEventListener('online', () => { l.forEach((x) => { if (x.estado === 'fallo' && x.f) { x.estado = 'cola'; x.veces = 0; } }); sincronizar(); turno(); });
    caja.cuantas = () => l.length;
    caja.terminar = (avance) => new Promise((ok) => { if (acabada()) return ok(); caja.progreso = avance; esperando.push(() => { caja.progreso = null; ok(); }); avance(total()); });
  }

  // ---------- Envío de formularios sin perder las fotos ----------
  const TEXTOS = { especie: 'Elige qué animal es.', lugar: 'Falta el lugar: elige una dirección de la lista, usa tu ubicación o toca el mapa.' };
  function formulario(f) {
    const limpiar = () => { $$('.error', f).forEach((n) => n.remove()); $$('.con-error', f).forEach((n) => n.classList.remove('con-error')); $('[data-errores]', f)?.remove(); };
    const fallo = (caja, t) => { caja.classList.add('con-error'); caja.append(el('p', { className: 'error', textContent: t })); return caja; };
    $$('[name=fecha]', f).forEach((n) => n.addEventListener('input', () => { n.dataset.tocado = 1; }));
    f.addEventListener('submit', async (e) => {
      e.preventDefault(); limpiar();
      const malos = [], sitio = $('[data-lugar]', f), esp = $('[name=especie]', f);
      if (sitio && sitio.vacio && sitio.vacio() && !/\/(panel|admin)\//.test(f.action)) malos.push(fallo(sitio, TEXTOS.lugar));
      if (esp && esp.type === 'radio' && !$('[name=especie]:checked', f)) malos.push(fallo(esp.closest('.campo'), TEXTOS.especie));
      if (malos.length) return (malos.sort((a, b) => a.compareDocumentPosition(b) & 4 ? -1 : 1)[0]).scrollIntoView({ behavior: 'smooth', block: 'start' });
      const b = $('.enviar button', f), t = b.innerHTML, panel = f.matches('[enctype]') ? hoja() : null;
      b.disabled = true; b.textContent = 'Enviando…';
      try {
        const cajas = $$('[data-fotos]', f);
        for (const c of cajas) if (c.terminar) await c.terminar((p) => panel?.(p * 0.9, `Subiendo las fotos, ${Math.round(p * 100)} %`, 'anda'));
        panel?.(0.92, 'Publicando…', 'anda');
        const r = await enviar(f.action, new FormData(f), 'X-Envio', (p) => panel?.(0.92 + p * 0.06, 'Publicando…', 'anda'));
        if (r.tipo.includes('json')) {
          const j = JSON.parse(r.texto);
          if (j.ir) { panel?.(1, 'Hecho', 'bien'); const d = new URL(j.ir, location.href); if (d.pathname === location.pathname && d.search === location.search) { location.hash = d.hash; location.reload(); } else location.href = d.href; return; }
        }
        panel?.(null);
        const d = new DOMParser().parseFromString(r.texto, 'text/html');
        const otro = $$('form', d).find((x) => x.getAttribute('action') === f.getAttribute('action')), res = otro && $('[data-errores]', otro);
        if (!res) { document.title = d.title; $('main').replaceWith($('main', d)); scrollTo(0, 0); return; }
        const viejos = $$('.campo', f), nuevos = $$('.campo', otro);
        let primero;
        nuevos.forEach((n, i) => { const m = $(':scope > .error', n); if (m && viejos[i] && !/Vuelve a añadir/.test(m.textContent)) { fallo(viejos[i], m.textContent); primero ??= viejos[i]; } });
        if (!primero) { (f.querySelector('h1,h2,.entrada') || f.firstElementChild).after(res); primero = res; }
        const ab = primero.closest('details'); if (ab) ab.open = true;
        primero.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } catch { panel?.(null); b.parentNode.append(el('p', { className: 'error', textContent: 'No hay conexión. No cierres la página y vuelve a tocar el botón cuando tengas cobertura.' })); }
      b.disabled = false; b.innerHTML = t;
    });
  }
  /** Panel con la muralla a pantalla completa mientras se publica. */
  function hoja() {
    let h = $('.hoja-carga');
    if (!h) { h = el('div', { className: 'hoja-carga' }, $('[data-carga]').cloneNode(true)); document.body.append(h); }
    const pone = muralla($('.carga', h));
    return (p, t, c) => { h.classList.toggle('ver', p !== null); if (p !== null) pone(p, t, c); };
  }

  // ---------- Arranque ----------
  $$('[data-lugar]').forEach(lugar);
  $$('[data-fotos]').forEach(fotos);
  $$('form[data-formulario]').forEach(formulario);
  $$('form[data-confirmar]').forEach((f) => f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirmar)) e.preventDefault(); }));
  $$('select[data-enviar]').forEach((s) => s.addEventListener('change', () => s.form.requestSubmit()));
  $$('select[data-otro]').forEach((s) => { const v = () => { $(s.dataset.otro).hidden = !!s.value; }; s.addEventListener('change', v); v(); });
  $('[data-errores]')?.focus();

  $$('form[data-filtros]').forEach((f) => {
    $$('select', f).forEach((s) => s.addEventListener('change', () => f.requestSubmit()));
    const caja = $('[data-lugar-filtro]', f); if (!caja) return;
    const t = $('[type=text]', caja), la = $('[name=lat]', caja), lo = $('[name=lng]', caja);
    const ir = (a, b) => { la.value = a; lo.value = b; f.requestSubmit(); };
    t.addEventListener('input', () => { la.value = lo.value = ''; });
    sugerencias(t, async (d) => { try { const p = await punto(d); ir(p.lat, p.lng); } catch { t.setCustomValidity(''); } });
    $$('[data-aqui]', f).forEach((b) => b.addEventListener('click', async () => {
      const x = t.placeholder; t.value = ''; t.placeholder = 'Buscando tu ubicación…';
      try { const p = await ubicar(); if (!dentro(p.lat, p.lng)) throw new Error('Estás fuera de la provincia. Escribe un pueblo.'); t.value = 'Mi ubicación'; ir(p.lat.toFixed(6), p.lng.toFixed(6)); } catch (e) { t.placeholder = x; alert(e.message); }
    }));
    f.addEventListener('submit', () => $$('input,select', f).forEach((n) => { if (!n.value) n.disabled = true; }));
    addEventListener('pageshow', () => $$('input,select', f).forEach((n) => { n.disabled = false; }));
  });
  $$('[data-cerca]').forEach((b) => b.addEventListener('click', async () => {
    const t = b.innerHTML; b.disabled = true; b.textContent = 'Buscando tu ubicación…';
    try { const p = await ubicar(); if (!dentro(p.lat, p.lng)) throw new Error('Estás fuera de la provincia de Cáceres. Busca por calle o pueblo en «Avisos».'); location.href = `${b.dataset.cerca}?lat=${p.lat.toFixed(6)}&lng=${p.lng.toFixed(6)}&lugar=Mi+ubicaci%C3%B3n`; }
    catch (e) { b.innerHTML = t; b.disabled = false; alert(e.message); }
  }));

  const enmarcar = (m, p, z = 15) => { if (p.length > 1) m.fitBounds(p, { paddingTopLeft: [34, 64], paddingBottomRight: [56, 34], maxZoom: z }); else if (p.length) m.setView(p[0], z); };
  const globo = (p) => { const c = el('div'), d = p.u ? el('a', { href: p.u }) : c; if (p.f) d.append(el('img', { src: p.f, alt: '' })); d.append(el('strong', { textContent: p.t }), el('span', { textContent: p.s || '' })); if (d !== c) c.append(d); return c; };
  if (window.L) {
    let n;
    if ((n = $('[data-mapa-lista]'))) {
      const m = mapa(n, { rueda: true }), l = leer('puntos') || [];
      l.forEach((p) => L.marker([p.lat, p.lng], { icon: chincheta(p.tipo), title: p.t }).addTo(m).bindPopup(globo(p), { maxWidth: 190 }));
      if (n.dataset.lat) { const c = [+n.dataset.lat, +n.dataset.lng]; L.circleMarker(c, { radius: 8, color: '#fff', weight: 3, fillColor: '#26211d', fillOpacity: 1 }).addTo(m); m.setView(c, 14); } else if (l.length) enmarcar(m, l.map((p) => [p.lat, p.lng]), 14); else m.setView([39.75, -6.15], 8);
    }
    if ((n = $('[data-mapa-aviso]'))) {
      const d = leer('aviso-mapa'), m = mapa(n), p = [[d.lat, d.lng]];
      d.pistas.forEach((x, i) => { p.push([x.lat, x.lng]); L.marker([x.lat, x.lng], { icon: chincheta('visto', i + 1) }).addTo(m).bindPopup(globo({ t: 'Visto aquí', s: x.t })); });
      if (p.length > 1) L.polyline(p, { color: COLOR.visto, weight: 3, dashArray: '2 8', lineCap: 'round' }).addTo(m);
      L.marker([d.lat, d.lng], { icon: chincheta(d.tipo), zIndexOffset: 500 }).addTo(m).bindPopup(globo({ t: d.t }));
      enmarcar(m, p, 16);
    }
    if ((n = $('[data-mapa-refugios]'))) { const m = mapa(n), l = leer('puntos-refugios') || []; l.forEach((p) => L.marker([p.lat, p.lng], { icon: chincheta('refugio'), title: p.t }).addTo(m).bindPopup(globo(p))); enmarcar(m, l.map((p) => [p.lat, p.lng]), 14); }
  }

  $$('[data-compartir]').forEach((b) => b.addEventListener('click', async () => {
    const d = { title: b.dataset.compartir, text: b.dataset.compartir, url: b.dataset.url };
    if (navigator.share) { try { await navigator.share(d); } catch {} return; }
    const t = b.innerHTML; try { await navigator.clipboard.writeText(`${d.text} ${d.url}`); b.textContent = 'Enlace copiado'; } catch { prompt('Copia este enlace:', d.url); } setTimeout(() => { b.innerHTML = t; }, 2200);
  }));

  const g = $('[data-guardar-aviso]');
  if (g) { const a = JSON.parse(g.dataset.guardarAviso); guardado.poner([a, ...guardado.leer().filter((x) => x.c !== a.c)]); }
  const mis = $('[data-mis-avisos]');
  if (mis) {
    const ya = $$('[data-codigo]', mis).map((n) => n.dataset.codigo), ul = $('ul', mis);
    guardado.leer().filter((a) => /^[a-z0-9]+$/.test(a.c) && /^[a-f0-9]+$/.test(a.f) && !ya.includes(a.c)).forEach((a) => ul.append(el('li', {}, el('div', {}, el('strong', { textContent: a.t }), el('span', { className: 'tenue', textContent: `${a.p}, ${a.d || ''}` })), el('a', { className: 'boton chico', href: mis.dataset.ruta + a.c + '/' + a.f, textContent: 'Gestionar' }))));
    $('[data-vacio]', mis).hidden = ul.children.length > 0;
  }
  $$('[data-olvidar]').forEach((b) => b.addEventListener('click', async () => {
    const d = new FormData(); d.append('_f', b.dataset.firma);
    try { await enviar(b.dataset.olvidar, d, 'X-Envio'); } catch { return; }
    const f = b.closest('form'); ['contacto', 'nombre', 'email', 'tel'].forEach((n) => { const c = f.elements[n]; if (c && c.type !== 'hidden') c.value = ''; });
    b.parentNode.textContent = 'Hecho: ya no guardamos tus datos en este aparato.';
  }));

  // ---------- Aviso de la app en el móvil ----------
  const bajar = $('[data-bajar]'), instalada = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  if (bajar && !instalada && matchMedia('(max-width: 899px)').matches) {
    let hasta = 0; try { hasta = +localStorage.getItem('patitas-app') || 0; } catch {}
    bajar.hidden = Date.now() < hasta;
    $('[data-cerrar-bajar]', bajar).addEventListener('click', () => { bajar.hidden = true; try { localStorage.setItem('patitas-app', Date.now() + 30 * 864e5); } catch {} });
  }

  // ---------- Gráficos de la administración ----------
  $$('[data-grafico]').forEach((g) => {
    const c = $('.columnas', g), l = [...c.children], o = $('output', g); let n = -1;
    const ver = (k) => {
      l[n]?.classList.remove('activa'); n = k; o.hidden = k < 0; if (k < 0) return;
      const x = l[k]; x.classList.add('activa'); o.replaceChildren(el('strong', { textContent: x.dataset.v }), el('span', { textContent: x.dataset.t }));
      const m = g.getBoundingClientRect(), r = x.getBoundingClientRect(), w = o.offsetWidth;
      o.style.left = Math.max(0, Math.min(m.width - w, r.left - m.left + r.width / 2 - w / 2)) + 'px';
    };
    const en = (e) => { const r = c.getBoundingClientRect(); ver(Math.max(0, Math.min(l.length - 1, Math.floor(((e.clientX - r.left) / r.width) * l.length)))); };
    c.addEventListener('pointermove', en); c.addEventListener('pointerdown', en); c.addEventListener('pointerleave', (e) => { if (e.pointerType !== 'touch') ver(-1); });
    c.addEventListener('focus', () => { if (n < 0 && c.matches(':focus-visible')) ver(l.length - 1); }); c.addEventListener('blur', () => ver(-1));
    c.addEventListener('keydown', (e) => { const d = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (d) { e.preventDefault(); ver(Math.max(0, Math.min(l.length - 1, n + d))); } });
  });

  document.addEventListener('click', (e) => { const d = $('.mas[open]'); if (d && !d.contains(e.target)) d.open = false; });
  let instalar; const bi = instalada ? [] : $$('[data-instalar]');
  addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); instalar = e; bi.forEach((b) => { b.hidden = false; }); });
  if (/iphone|ipad/i.test(navigator.userAgent)) bi.forEach((b) => { b.hidden = false; });
  bi.forEach((b) => b.addEventListener('click', () => { if (instalar) instalar.prompt(); else alert('Toca el botón Compartir del navegador y elige «Añadir a pantalla de inicio».'); }));
  if ('serviceWorker' in navigator && location.protocol === 'https:') navigator.serviceWorker.register(BASE + 'sw.js').catch(() => {});
})();
