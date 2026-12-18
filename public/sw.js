// Funciona con poca cobertura: guarda el diseño y enseña un aviso cuando no hay red
const CACHE = 'patitas-v1', BASE = new URL('./', location).pathname, FUERA = BASE + 'sin-conexion';
addEventListener('install', (e) => e.waitUntil(caches.open(CACHE).then((c) => c.addAll([FUERA, BASE + 'assets/img/trio.svg'])).then(() => skipWaiting())));
addEventListener('activate', (e) => e.waitUntil(caches.keys().then((k) => Promise.all(k.filter((x) => x !== CACHE).map((x) => caches.delete(x)))).then(() => clients.claim())));
addEventListener('fetch', (e) => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== location.origin) return;
  if (u.pathname.startsWith(BASE + 'assets/')) {
    e.respondWith(caches.match(e.request).then((r) => r || fetch(e.request).then((n) => { if (n.ok) { const k = n.clone(); caches.open(CACHE).then((c) => c.put(e.request, k)); } return n; })));
  } else if (e.request.mode === 'navigate') e.respondWith(fetch(e.request).catch(() => caches.match(FUERA)));
});
