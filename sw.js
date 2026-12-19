/*
 * Service worker GKI Kemang Pratama (PWA + baca luring).
 * Didaftarkan dari halaman publik; berlaku untuk seluruh situs (scope "/").
 *
 * Strategi:
 *  - Halaman (navigasi) & /warta : jaringan dulu, kalau gagal pakai salinan tersimpan, lalu offline.html
 *  - CSS, JS & manifest situs ini : jaringan dulu (selalu versi terbaru setelah deploy), salinan hanya saat luring
 *  - Gambar & font situs ini : stale-while-revalidate
 *  - Google Fonts : cache-first
 *  - /admin, /api, permintaan selain GET, video & Range : TIDAK pernah disentuh/disimpan
 *
 * Ubah VERSION setiap kali daftar PRECACHE atau logika di bawah berubah,
 * agar cache lama dibersihkan saat service worker baru aktif.
 */
const VERSION = 'gki-2026-12-20-6';
const PRECACHE = `${VERSION}-precache`;
const PAGES = `${VERSION}-pages`;
const ASSETS = `${VERSION}-assets`;
const FONTS = `${VERSION}-fonts`;
const OFFLINE_URL = '/offline.html';

const PRECACHE_URLS = [
  '/',
  '/tentang',
  '/ibadah',
  '/persekutuan',
  '/artikel',
  '/permohonan',
  '/kontak',
  OFFLINE_URL,
  '/manifest.webmanifest',
  '/assets/css/style.css',
  '/assets/js/main.js',
  '/assets/img/favicon.svg',
  '/assets/img/icons/icon-192.png',
  '/assets/img/icons/icon-512.png',
  '/assets/img/icons/icon-maskable-512.png',
  '/assets/img/icons/apple-touch-icon.png',
];

const MAX_ENTRIES = { [PAGES]: 40, [ASSETS]: 80, [FONTS]: 30 };

self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const cache = await caches.open(PRECACHE);
    // Satu per satu: berkas yang belum ada (mis. main.js) tidak menggagalkan pemasangan.
    await Promise.all(PRECACHE_URLS.map(async (url) => {
      try {
        const res = await fetch(new Request(url, { cache: 'reload' }));
        if (res.ok && !res.redirected) await cache.put(url, res);
      } catch (err) { /* abaikan; akan dicoba lagi saat dibuka */ }
    }));
    await self.skipWaiting();
  })());
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keep = new Set([PRECACHE, PAGES, ASSETS, FONTS]);
    const names = await caches.keys();
    await Promise.all(names.filter((n) => n.startsWith('gki-') && !keep.has(n)).map((n) => caches.delete(n)));
    await self.clients.claim();
  })());
});

self.addEventListener('message', (event) => {
  if (event.data === 'SKIP_WAITING' || (event.data && event.data.type === 'SKIP_WAITING')) self.skipWaiting();
});

function isPrivatePath(pathname) {
  return /^\/(admin|api|inc|storage)(\.php)?(\/|$)/i.test(pathname);
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;            // POST form, dll.: biarkan ke jaringan
  if (req.headers.has('range')) return;        // video/streaming
  const url = new URL(req.url);

  if (url.origin === self.location.origin) {
    if (isPrivatePath(url.pathname)) return;   // dashboard admin: jangan pernah disimpan
    if (/\/admin\.(css|js)$/i.test(url.pathname)) return;
    if (req.mode !== 'navigate' && req.referrer && isPrivatePath(new URL(req.referrer).pathname)) return; // berkas yang diminta halaman admin
    if (url.pathname === '/sw.js') return;
    if (url.pathname.startsWith('/_vercel/')) return; // skrip analitik Vercel: selalu dari jaringan
    if (/\.(mp4|webm|mov|m4v)$/i.test(url.pathname)) return;

    if (req.mode === 'navigate' || /^\/warta(\.php)?\/?$/.test(url.pathname)) {
      event.respondWith(networkFirst(event, req));
      return;
    }
    if (/\.(css|js|mjs|webmanifest|json)$/i.test(url.pathname)) {
      // tampilan & skrip harus selalu yang terbaru; cache hanya cadangan saat luring
      event.respondWith(networkFirst(event, req, ASSETS, true));
      return;
    }
    if (/\.(png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|otf)$/i.test(url.pathname)) {
      event.respondWith(staleWhileRevalidate(event, req, ASSETS));
    }
    return;
  }

  if (url.hostname === 'fonts.googleapis.com' || url.hostname === 'fonts.gstatic.com') {
    event.respondWith(cacheFirst(req, FONTS));
  }
  // asal lain (gambar luar, peta, dll.): langsung ke jaringan
});

async function networkFirst(event, req, cacheName = PAGES, revalidate = false) {
  const cache = await caches.open(cacheName);
  try {
    // revalidate: lewati cache HTTP browser (tetap murah karena server menjawab 304 bila tidak berubah)
    const res = await fetch(revalidate ? new Request(req, { cache: 'no-cache' }) : req);
    if (res && res.ok && !res.redirected && res.type === 'basic') {
      const noStore = /no-store|private/i.test(res.headers.get('Cache-Control') || '');
      if (!noStore) {
        event.waitUntil(cache.put(req, res.clone()).then(() => trim(cacheName)));
      }
    }
    return res;
  } catch (err) {
    const cached = (await caches.match(req, { ignoreSearch: false }))
      || (await caches.match(req, { ignoreSearch: true }));
    if (cached) return cached;
    if (req.mode === 'navigate') {
      const offline = await caches.match(OFFLINE_URL);
      if (offline) return offline;
    }
    return new Response('Sedang luring', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
  }
}

async function staleWhileRevalidate(event, req, cacheName) {
  const cache = await caches.open(cacheName);
  const cached = await caches.match(req);
  const network = fetch(req).then((res) => {
    if (res && res.ok && res.type === 'basic') {
      return cache.put(req, res.clone()).then(() => trim(cacheName)).then(() => res);
    }
    return res;
  }).catch(() => undefined);
  if (cached) {
    event.waitUntil(network);
    return cached;
  }
  const res = await network;
  return res || new Response('', { status: 504 });
}

async function cacheFirst(req, cacheName) {
  const cached = await caches.match(req);
  if (cached) return cached;
  try {
    const res = await fetch(req);
    // status 0 = respons "opaque" (font tanpa CORS); tetap aman disimpan untuk font
    if (res && (res.ok || res.type === 'opaque')) {
      const cache = await caches.open(cacheName);
      await cache.put(req, res.clone());
      trim(cacheName);
    }
    return res;
  } catch (err) {
    return cached || new Response('', { status: 504 });
  }
}

async function trim(cacheName) {
  const max = MAX_ENTRIES[cacheName];
  if (!max) return;
  const cache = await caches.open(cacheName);
  const keys = await cache.keys();
  for (let i = 0; i < keys.length - max; i++) await cache.delete(keys[i]);
}
