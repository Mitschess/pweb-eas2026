/* ==================================================================
   GKI Kemang Pratama — interaksi & animasi (JavaScript murni)
   Peningkatan bertahap: tanpa berkas ini halaman tetap utuh dan terbaca.
   Skrip kecil di <head> setiap halaman memberi <html> kelas "js" (dan
   "intro-on" / "curtain-in") sebelum halaman digambar.
   Pilihan "kurangi gerak" di perangkat dihormati: semua gerak dimatikan,
   tetapi hitung mundur kebaktian tetap berjalan.
   ================================================================== */
(() => {
  'use strict';

  const html = document.documentElement;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
  const lerp = (a, b, t) => a + (b - a) * t;
  const range = (v, [i0, i1], [o0, o1]) => o0 + (o1 - o0) * clamp((v - i0) / (i1 - i0), 0, 1);
  const store = {
    get(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { sessionStorage.setItem(k, v); } catch (e) { /* abaikan */ } },
  };
  const hasIO = 'IntersectionObserver' in window;

  /* ---------------------------------------------------------------- */
  /* Satu loop animasi untuk semua efek berbasis gulir                 */
  /* ---------------------------------------------------------------- */
  const frames = []; // fn(scrollY, dt, moved)
  let lastY = scrollY;
  let lastT = performance.now();
  let dirty = true;
  addEventListener('resize', () => { dirty = true; });

  function loop(t) {
    const dt = Math.min(64, t - lastT) || 16.7;
    lastT = t;
    const y = scrollY;
    const moved = dirty || y !== lastY;
    lastY = y;
    dirty = false;
    for (const f of frames) f(y, dt, moved);
    requestAnimationFrame(loop);
  }

  /* ---------------------------------------------------------------- */
  /* Intro (sekali per sesi) & tirai perpindahan halaman               */
  /* ---------------------------------------------------------------- */
  function intro() {
    if (!html.classList.contains('intro-on')) return 0;
    store.set('gki-intro-seen', '1');
    html.classList.add('intro-lock');
    const el = $('.intro');
    let done = false;
    const out = () => {
      if (done) return;
      done = true;
      if (el) el.classList.add('is-out');
      html.classList.remove('intro-lock');
      setTimeout(() => html.classList.remove('intro-on'), 1200);
    };
    setTimeout(out, 2500);
    if (el) el.addEventListener('click', out); // ketuk untuk melewati
    addEventListener('keydown', (e) => { if (e.key === 'Escape') out(); });
    return 2.4;
  }

  function curtain() {
    const c = $('.curtain');
    if (html.classList.contains('curtain-in')) {
      requestAnimationFrame(() => requestAnimationFrame(() => html.classList.add('lift')));
    }
    if (reduce || !c) return;
    document.addEventListener('click', (e) => {
      const a = e.target.closest && e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      if ((a.target && a.target !== '_self') || a.hasAttribute('download')) return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin) return;
      if (url.pathname === location.pathname && url.search === location.search) return; // jangkar di halaman yang sama
      if (/\.(pdf|jpe?g|png|svg|webp|mp4|zip)$/i.test(url.pathname)) return;
      e.preventDefault();
      store.set('gki-nav', '1');
      html.classList.remove('curtain-in', 'lift'); // agar aturan .curtain-in.lift tidak menahan tirai
      c.classList.add('is-leaving');
      setTimeout(() => { location.href = a.href; }, 480);
    });
    // kembali lewat tombol Back (bfcache): buka lagi tirainya
    addEventListener('pageshow', (e) => {
      if (!e.persisted) return;
      c.classList.remove('is-leaving');
      html.classList.remove('curtain-in', 'lift');
    });
  }

  /* ---------------------------------------------------------------- */
  /* Navigasi: latar saat digulir, warna di atas bagian gelap,         */
  /* bersembunyi saat menggulir ke bawah. Menu HP tetap kotak centang.  */
  /* ---------------------------------------------------------------- */
  const DARK = '.xwin, .verse, .life, .closing, .dark-band, .history, .footer, [data-nav-dark]';

  function nav() {
    const bar = $('.nav');
    if (!bar) return;
    const check = $('#menu-toggle');
    const menu = $('#menu');
    const darks = $$(DARK);
    let last = scrollY;

    const update = () => {
      const y = scrollY;
      bar.classList.toggle('is-scrolled', y > 10);
      if (y !== last) bar.classList.toggle('is-hidden', y > 300 && y > last);
      last = y;
      const dark = darks.some((el) => {
        const r = el.getBoundingClientRect();
        return r.top <= 32 && r.bottom >= 32;
      });
      bar.classList.toggle('is-dark', dark);
    };
    addEventListener('scroll', update, { passive: true });
    addEventListener('resize', update);
    update();
    setTimeout(update, 600);

    if (!check) return;
    const sync = () => {
      bar.classList.toggle('is-open', check.checked);
      if (menu) menu.classList.toggle('is-open', check.checked);
    };
    const close = () => { if (check.checked) { check.checked = false; sync(); } };
    check.addEventListener('change', sync);
    if (menu) menu.addEventListener('click', (e) => { if (e.target.closest('a')) close(); });
    addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    matchMedia('(min-width: 1024px)').addEventListener('change', (e) => { if (e.matches) close(); });
    addEventListener('pageshow', sync);
    sync();
  }

  /* ---------------------------------------------------------------- */
  /* Muncul saat terlihat: judul, teks, foto, ayat                     */
  /* ---------------------------------------------------------------- */
  function reveals(delay) {
    // jeda berurutan untuk blok yang bersebelahan (mis. baris daftar)
    $$('.reveal').forEach((el) => {
      if (el.style.getPropertyValue('--d')) return;
      const sibs = Array.from(el.parentElement ? el.parentElement.children : []).filter((x) => x.classList.contains('reveal'));
      const i = sibs.indexOf(el);
      if (i > 0) el.style.setProperty('--d', Math.min(i * 0.08, 0.48).toFixed(2) + 's');
    });

    const onLoad = $$('.page-head .lines, .photo--eager');
    const onScroll = $$('.reveal, .lines, .photo').filter((el) => !onLoad.includes(el));
    const verses = $$('.verse__fig');
    const all = onScroll.concat(onLoad, verses);
    if (reduce || !hasIO) { all.forEach((el) => el.classList.add('is-in')); return; }

    const io = new IntersectionObserver((entries) => {
      for (const e of entries) if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
    }, { rootMargin: '0px 0px -8% 0px' });
    const vio = new IntersectionObserver((entries) => {
      for (const e of entries) if (e.isIntersecting) { e.target.classList.add('is-in'); vio.unobserve(e.target); }
    }, { threshold: 0.6 });

    // tunggu intro selesai agar animasi pertama tidak terjadi di balik layar pembuka
    setTimeout(() => {
      onScroll.forEach((el) => io.observe(el));
      verses.forEach((el) => vio.observe(el));
      onLoad.forEach((el) => el.classList.add('is-in'));
    }, delay * 1000 + 30);
  }

  /* ---------------------------------------------------------------- */
  /* Parallax foto, jeda ayat & galeri                                 */
  /* ---------------------------------------------------------------- */
  const progressOf = (r) => clamp((innerHeight - r.top) / (innerHeight + r.height), 0, 1);

  function parallaxOf(fig) {
    if (fig.dataset.parallax !== undefined) return Number(fig.dataset.parallax) || 0;
    if (fig.classList.contains('closing__photo')) return 10;
    if (fig.classList.contains('split__photo')) return 4;
    return 8;
  }

  function parallax() {
    if (reduce) return;
    const items = $$('.photo')
      .map((f) => ({ box: f, img: $('.photo__img', f), p: parallaxOf(f) }))
      .filter((o) => o.img && o.p > 0);
    items.forEach((o) => o.img.style.setProperty('--s', String(1 + o.p / 50)));
    $$('.verse').forEach((s) => { const img = $('.verse__img', s); if (img) items.push({ box: s, img, p: 12 }); });
    frames.push((y, dt, moved) => {
      if (!moved) return;
      for (const o of items) {
        const r = o.box.getBoundingClientRect();
        if (r.bottom < -100 || r.top > innerHeight + 100) continue;
        o.img.style.setProperty('--py', lerp(-o.p, o.p, progressOf(r)).toFixed(2) + '%');
      }
    });
  }

  function gallery() {
    if (reduce) return;
    const ranges = [[8, -22], [-18, 12], [14, -30]];
    $$('.gallery').forEach((g) => {
      const cols = $$('.gallery__col', g).map((c, i) => {
        const [a, b] = ranges[i % 3];
        return { c, a: Number(c.dataset.from ?? a), b: Number(c.dataset.to ?? b) };
      });
      frames.push((y, dt, moved) => {
        if (!moved) return;
        const r = g.getBoundingClientRect();
        if (r.bottom < -200 || r.top > innerHeight + 200) return;
        const p = progressOf(r);
        cols.forEach((o) => o.c.style.setProperty('--gy', lerp(o.a, o.b, p).toFixed(2) + '%'));
      });
    });
  }

  /* ---------------------------------------------------------------- */
  /* Beranda: jendela salib                                            */
  /* ---------------------------------------------------------------- */
  function crossWindow() {
    const sec = $('[data-xwin]');
    if (!sec || reduce) return;
    const q = (n) => $(`[data-x="${n}"]`, sec);
    const mask = q('mask'), img = q('img'), glow = q('glow'), shade = q('shade'), before = q('before'), after = q('after');
    if (!mask || !img) return;
    frames.push((y, dt, moved) => {
      if (!moved) return;
      const r = sec.getBoundingClientRect();
      if (r.bottom < 0 || r.top > innerHeight) return;
      const p = clamp(-r.top / (r.height - innerHeight), 0, 1);
      mask.style.setProperty('--mask', range(p, [0, 0.62], [34, 1400]).toFixed(2) + 'vmin');
      img.style.setProperty('--xs', range(p, [0, 0.75], [1.35, 1]).toFixed(4));
      glow.style.opacity = range(p, [0, 0.3], [1, 0]);
      before.style.opacity = range(p, [0, 0.14], [1, 0]);
      before.style.transform = `translateY(${range(p, [0, 0.14], [0, -30])}px)`;
      shade.style.opacity = range(p, [0.45, 0.75], [0, 0.55]);
      after.style.opacity = range(p, [0.6, 0.78], [0, 1]);
      after.style.transform = `translateY(${range(p, [0.6, 0.85], [40, 0])}px)`;
    });
  }

  /* ---------------------------------------------------------------- */
  /* Debu cahaya (canvas) yang menyingkir dari kursor / jari            */
  /* ---------------------------------------------------------------- */
  const pointer = { x: -9999, y: -9999 };
  addEventListener('pointermove', (e) => { pointer.x = e.clientX; pointer.y = e.clientY; }, { passive: true });
  addEventListener('pointerleave', () => { pointer.x = pointer.y = -9999; });

  function addDust() {
    const spots = [
      ['.xwin__sticky', 0.9, 'xwin__dust', '.xwin__mask'],
      ['.verse', 0.7, 'verse__dust', '.verse__vignette'],
      ['.closing', 0.6, 'closing__dust', '.closing__shade'],
      ['.dark-band', 0.8, 'dark-band__dust', null],
    ];
    spots.forEach(([sel, density, cls, after]) => {
      $$(sel).forEach((host) => {
        if ($('canvas[data-dust]', host)) return;
        const c = document.createElement('canvas');
        c.className = 'dust ' + cls;
        c.dataset.dust = String(density);
        c.setAttribute('aria-hidden', 'true');
        const ref = after && $(after, host);
        if (ref) ref.after(c); else host.prepend(c);
      });
    });
  }

  function lightDust() {
    if (reduce || !hasIO) return;
    addDust();
    const color = '246,214,160';
    const sprite = document.createElement('canvas');
    sprite.width = sprite.height = 64;
    const sc = sprite.getContext('2d');
    if (!sc) return;
    const g = sc.createRadialGradient(32, 32, 0, 32, 32, 32);
    g.addColorStop(0, `rgba(${color},1)`);
    g.addColorStop(0.25, `rgba(${color},0.55)`);
    g.addColorStop(1, `rgba(${color},0)`);
    sc.fillStyle = g;
    sc.fillRect(0, 0, 64, 64);
    const dpr = Math.min(devicePixelRatio || 1, 2);

    $$('canvas[data-dust]').forEach((canvas) => {
      const ctx = canvas.getContext('2d');
      if (!ctx) return;
      const density = parseFloat(canvas.dataset.dust) || 1;
      let w = 0, h = 0, ps = [], raf = 0, visible = false;

      const spawn = (anywhere) => {
        const by = -(Math.random() * 0.28 + 0.06);
        const bx = (Math.random() - 0.5) * 0.12;
        return { x: Math.random() * w, y: anywhere ? Math.random() * h : h + 12, r: Math.random() * 2.2 + 0.6, vx: bx, vy: by, bx, by, a: Math.random() * 0.55 + 0.25, t: Math.random() * Math.PI * 2 };
      };
      const resize = () => {
        const r = canvas.getBoundingClientRect();
        w = r.width; h = r.height;
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const n = Math.min(170, Math.round(((w * h) / 12000) * density));
        ps = Array.from({ length: n }, () => spawn(true));
      };
      const frame = () => {
        const rect = canvas.getBoundingClientRect();
        const mx = pointer.x - rect.left, my = pointer.y - rect.top;
        ctx.clearRect(0, 0, w, h);
        ctx.globalCompositeOperation = 'lighter';
        for (const p of ps) {
          const dx = p.x - mx, dy = p.y - my, d2 = dx * dx + dy * dy;
          if (d2 < 18000) { // debu menyingkir dari kursor / jari
            const d = Math.sqrt(d2) || 1, f = (1 - d2 / 18000) * 0.09;
            p.vx += (dx / d) * f; p.vy += (dy / d) * f;
          }
          p.vx += (p.bx - p.vx) * 0.02;
          p.vy += (p.by - p.vy) * 0.02;
          p.x += p.vx; p.y += p.vy; p.t += 0.018;
          if (p.y < -12 || p.x < -12 || p.x > w + 12) Object.assign(p, spawn(false));
          const s = p.r * 6;
          ctx.globalAlpha = p.a * (0.55 + 0.45 * Math.sin(p.t));
          ctx.drawImage(sprite, p.x - s / 2, p.y - s / 2, s, s);
        }
        ctx.globalAlpha = 1;
        raf = visible ? requestAnimationFrame(frame) : 0;
      };
      resize();
      if ('ResizeObserver' in window) new ResizeObserver(resize).observe(canvas);
      else addEventListener('resize', resize);
      new IntersectionObserver(([e]) => {
        visible = e.isIntersecting;
        if (visible && !raf) raf = requestAnimationFrame(frame);
      }).observe(canvas);
    });
  }

  /* ---------------------------------------------------------------- */
  /* Angka yang menghitung naik                                        */
  /* ---------------------------------------------------------------- */
  function counters(delay) {
    const els = $$('[data-count]');
    if (reduce || !els.length || !hasIO) return;
    els.forEach((el) => { el.textContent = '0'; });
    const io = new IntersectionObserver((entries) => {
      for (const e of entries) {
        if (!e.isIntersecting) continue;
        io.unobserve(e.target);
        const el = e.target, to = Number(el.dataset.count), t0 = performance.now(), dur = 2400;
        const step = (t) => {
          const p = Math.min(1, (t - t0) / dur);
          el.textContent = String(Math.round(to * (1 - Math.pow(1 - p, 4))));
          if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
      }
    }, { rootMargin: '0px 0px -10% 0px' });
    setTimeout(() => els.forEach((el) => io.observe(el)), delay * 1000);
  }

  /* ---------------------------------------------------------------- */
  /* Garis kemajuan baca                                               */
  /* ---------------------------------------------------------------- */
  function progressBar() {
    let bar = $('.progress');
    if (!bar) {
      bar = document.createElement('div');
      bar.className = 'progress';
      bar.setAttribute('aria-hidden', 'true');
      document.body.prepend(bar);
    }
    let p = 0;
    frames.push((y, dt) => {
      const max = html.scrollHeight - innerHeight;
      const target = max > 0 ? y / max : 0;
      p = reduce ? target : lerp(p, target, 1 - Math.pow(0.82, dt / 16.7));
      bar.style.setProperty('--p', p.toFixed(4));
    });
  }

  /* ---------------------------------------------------------------- */
  /* Jadwal kebaktian (WIB, Asia/Jakarta) — hitung mundur              */
  /* Jadwal dibaca dari HTML: kolom [data-times] (Beranda, Ibadah),    */
  /* atau dari teks "Minggu 07.00 · 10.00 · 19.00" di menu.            */
  /* ---------------------------------------------------------------- */
  function readServices() {
    const parse = (t) => { const m = /(\d{1,2})[.:](\d{2})/.exec(t || ''); return m ? { h: +m[1], m: +m[2], time: `${m[1].padStart(2, '0')}.${m[2]}` } : null; };
    const cols = $$('[data-times] [data-svc]');
    if (cols.length) {
      return cols.map((c, i) => {
        const t = parse(($('.times__time', c) || {}).textContent);
        return t && { ...t, name: (($('.times__name', c) || {}).textContent || `Kebaktian Umum ${i + 1}`).trim(), index: Number(c.dataset.svc) };
      }).filter(Boolean);
    }
    const info = $('.menu__info p');
    const times = info ? (info.textContent.match(/\d{1,2}[.:]\d{2}/g) || []) : [];
    return times.map((x, i) => ({ ...parse(x), name: `Kebaktian Umum ${i + 1}`, index: i }));
  }

  function services() {
    const list = readServices().sort((a, b) => (a.h * 60 + a.m) - (b.h * 60 + b.m));
    if (!list.length) return;

    let fmt;
    try {
      fmt = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Jakarta', weekday: 'short', hour: 'numeric', minute: 'numeric', second: 'numeric', hourCycle: 'h23' });
    } catch (e) { return; }
    const now = () => {
      const parts = fmt.formatToParts(new Date());
      const g = (t) => (parts.find((p) => p.type === t) || {}).value || '0';
      return { day: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(g('weekday')), sec: (+g('hour') % 24) * 3600 + +g('minute') * 60 + +g('second') };
    };
    const LIVE = 90 * 60; // dianggap berlangsung selama 90 menit
    const next = () => {
      const { day, sec } = now();
      if (day === 0) {
        for (const s of list) {
          const start = s.h * 3600 + s.m * 60;
          if (sec >= start && sec < start + LIVE) return { s, until: 0, live: true };
          if (sec < start) return { s, until: start - sec, live: false };
        }
      }
      const days = (7 - day) % 7 || 7;
      const s = list[0];
      return { s, until: days * 86400 - sec + s.h * 3600 + s.m * 60, live: false };
    };
    const rel = (s) => {
      const d = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60);
      if (d > 0) return `${d} hari ${h} jam lagi`;
      if (h > 0) return `${h} jam ${m} menit lagi`;
      return `${Math.max(m, 1)} menit lagi`;
    };

    // baris "Berikutnya …" di menu HP
    const info = $('.menu__info');
    let short = $('[data-next-short]');
    if (info && !short) {
      short = document.createElement('p');
      short.className = 'ta-r';
      short.dataset.nextShort = '';
      const first = $('p', info);
      if (first) first.after(short); else info.prepend(short);
    }
    const twoLines = (node, a, b) => { node.textContent = ''; node.append(a, document.createElement('br'), b); };

    const update = () => {
      const n = next();
      $$('[data-times] [data-svc]').forEach((col) => {
        const isNext = Number(col.dataset.svc) === n.s.index;
        col.classList.toggle('is-next', isNext);
        const r = $('[data-rel]', col);
        if (r) r.textContent = isNext ? (n.live ? '● Berlangsung' : rel(n.until)) : '\u00a0';
      });
      $$('[data-next-label]').forEach((x) => {
        x.textContent = n.live ? `Sedang berlangsung · ${n.s.name}` : `Kebaktian Minggu ${n.s.time} WIB · ${rel(n.until)}`;
      });
      if (short) n.live ? twoLines(short, 'Sedang berlangsung', n.s.name) : twoLines(short, `Berikutnya ${n.s.time}`, rel(n.until));
    };
    update();
    setInterval(update, 30000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) update(); });
  }

  /* ---------------------------------------------------------------- */
  /* Artikel: daftar bergerak halus saat kategori diganti              */
  /* (filternya sendiri tetap CSS murni dengan tombol radio)           */
  /* ---------------------------------------------------------------- */
  function filters() {
    const list = $('.alist');
    if (!list || reduce) return;
    $$('input.kat').forEach((r) => r.addEventListener('change', () => {
      list.classList.remove('refresh');
      void list.offsetWidth;
      list.classList.add('refresh');
    }));
  }

  /* ---------------------------------------------------------------- */
  /* Mulai                                                             */
  /* ---------------------------------------------------------------- */
  const delay = intro();
  curtain();
  nav();
  reveals(delay);
  setTimeout(() => { const h = $('[data-hero]'); if (h) h.classList.add('is-in'); }, delay * 1000 + 30);
  parallax();
  gallery();
  crossWindow();
  lightDust();
  counters(delay);
  progressBar();
  services();
  filters();
  requestAnimationFrame(loop);
})();

/* Aplikasi (PWA): daftarkan service worker untuk cache & mode luring */
if ('serviceWorker' in navigator) addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));

/* Ajakan memasang aplikasi: banner kecil di bawah layar, muncul sekali.
   - Chrome/Edge/Samsung Internet (Android & desktop): tombol "Pasang" membuka dialog pasang bawaan browser.
   - iPhone/iPad (Safari): browser tidak punya dialog pasang, jadi banner berisi petunjuk Bagikan → Tambahkan ke Layar Utama.
   Tidak muncul bila situs sudah dibuka sebagai aplikasi, atau bila ditolak dalam 14 hari terakhir. */
(() => {
  const KEY = 'gki-ajakan-pasang';
  const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  let ditolak = 0;
  try { ditolak = Number(localStorage.getItem(KEY)) || 0; } catch (e) { /* mode privat */ }
  if (standalone || Date.now() - ditolak < 14 * 864e5) return;

  const ua = navigator.userAgent;
  const ios = /iPhone|iPad|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const iosSafari = ios && /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/.test(ua);
  let deferred = null;
  let shown = false;

  const tutup = (simpan) => {
    const el = document.querySelector('.pasang');
    if (el) { el.classList.remove('is-on'); setTimeout(() => el.remove(), 500); }
    if (simpan) try { localStorage.setItem(KEY, String(Date.now())); } catch (e) { /* abaikan */ }
  };

  const tampil = () => {
    if (shown || document.documentElement.classList.contains('intro-on')) return;
    shown = true;
    const el = document.createElement('aside');
    el.className = 'pasang';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-label', 'Pasang aplikasi GKI Kemang Pratama');
    const share = '<svg viewBox="0 0 24 24" aria-hidden="true" class="pasang__share"><path d="M12 15V3m0 0L8 7m4-4 4 4M6 11H5v10h14V11h-1" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>';
    el.innerHTML =
      '<img src="/assets/img/icons/icon-192.png" alt="" width="48" height="48" class="pasang__icon">' +
      '<div class="pasang__text"><p class="pasang__title">Pasang <i>GKI Kemang Pratama</i> di HP?</p>' +
      (deferred
        ? '<p class="pasang__sub">Jadwal ibadah & warta jadi sekali ketuk, tetap terbuka tanpa internet.</p></div>' +
          '<div class="pasang__btns"><button type="button" class="pasang__yes label">Pasang</button><button type="button" class="pasang__no label">Nanti</button></div>'
        : '<p class="pasang__sub">Ketuk ' + share + ' <b>Bagikan</b>, lalu pilih <b>Tambahkan ke Layar Utama</b>.</p></div>' +
          '<div class="pasang__btns"><button type="button" class="pasang__no label">Mengerti</button></div>');
    document.body.appendChild(el);
    requestAnimationFrame(() => requestAnimationFrame(() => el.classList.add('is-on')));
    el.querySelector('.pasang__no').addEventListener('click', () => tutup(true));
    const yes = el.querySelector('.pasang__yes');
    if (yes) yes.addEventListener('click', async () => {
      const d = deferred;
      deferred = null;
      tutup(false);
      if (!d) return;
      d.prompt();
      const pilihan = await d.userChoice.catch(() => null);
      if (!pilihan || pilihan.outcome !== 'accepted') try { localStorage.setItem(KEY, String(Date.now())); } catch (e) { /* abaikan */ }
    });
  };

  // muncul beberapa detik setelah halaman (dan intro) selesai, agar tidak menutupi pembuka
  const nanti = () => setTimeout(function cek() {
    if (document.documentElement.classList.contains('intro-on')) return setTimeout(cek, 1000);
    tampil();
  }, 6000);

  addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault(); // tahan dialog bawaan; dibuka dari tombol "Pasang"
    deferred = e;
    if (!shown) nanti();
  });
  addEventListener('appinstalled', () => { tutup(false); try { localStorage.setItem(KEY, String(Date.now() + 3650 * 864e5)); } catch (e) { /* abaikan */ } });
  if (iosSafari) addEventListener('load', nanti);
})();

/* Tombol "Salin tautan" di halaman baca warta/artikel */
document.addEventListener('click', async (e) => {
  const b = e.target.closest('[data-salin]');
  if (!b) return;
  const asli = b.textContent;
  try {
    if (navigator.share && matchMedia('(pointer: coarse)').matches) {
      await navigator.share({ title: document.title, url: b.dataset.salin });
      return;
    }
    await navigator.clipboard.writeText(b.dataset.salin);
    b.textContent = 'Tersalin ✓';
  } catch {
    if (!navigator.share) { prompt('Salin tautan ini:', b.dataset.salin); }
  }
  setTimeout(() => { b.textContent = asli; }, 2000);
});

/* Warta: pemutar YouTube baru dimuat saat video diklik (youtube-nocookie, tanpa cookie pelacak sebelum diputar) */
document.addEventListener('click', (e) => {
  const a = e.target.closest('[data-yt]');
  if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
  const daftar = a.classList.contains('yt__item'); // video dari daftar Warta: diputar di pemutar besar
  const fig = daftar ? document.querySelector('.yt__utama') : null;
  const box = daftar ? fig && fig.querySelector('.yt__play, .yt__frame') : a;
  if (!box) return;
  e.preventDefault();
  const id = a.dataset.yt;
  const frame = document.createElement('div');
  frame.className = 'yt__frame';
  const f = document.createElement('iframe');
  f.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}?autoplay=1&rel=0`;
  f.title = a.dataset.ytJudul || 'Video YouTube';
  f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
  f.allowFullscreen = true;
  frame.append(f);
  box.replaceWith(frame);
  if (daftar) { // tampilkan judul & tanggalnya di bawah pemutar
    fig.querySelector('.yt__vjudul').textContent = a.dataset.ytJudul || '';
    fig.querySelector('figcaption .label').textContent = a.dataset.ytTgl || '';
    document.querySelectorAll('.yt__item').forEach((x) => x.classList.toggle('is-on', x === a));
    if (fig.getBoundingClientRect().top < 0) fig.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
});

/* Beranda: postingan terbaru Instagram gereja (dari /instagram-terbaru, API resmi Instagram) */
(() => {
  const sec = document.querySelector('[data-ig]');
  if (!sec) return;
  const grid = sec.querySelector('[data-ig-grid]');
  const tgl = (s) => {
    const d = new Date(s + 'T00:00:00');
    return isNaN(d) ? '' : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
  };
  const muat = () => fetch('/instagram-terbaru', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : null))
    .then((j) => {
      if (!j || !Array.isArray(j.posts) || !j.posts.length) return;
      if (j.akun && /^[\w.]+$/.test(j.akun)) {
        const a = sec.querySelector('[data-ig-akun]');
        a.href = `https://www.instagram.com/${j.akun}/`;
        a.firstChild.textContent = `@${j.akun} `;
      }
      j.posts.slice(0, 6).forEach((p, i) => {
        if (!/^https:\/\/(www\.)?instagram\.com\//.test(p.url) || !/^https:\/\//.test(p.gambar)) return;
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = p.url; a.target = '_blank'; a.rel = 'noreferrer'; a.className = 'ig__item';
        a.style.setProperty('--i', i);
        const fig = document.createElement('span'); fig.className = 'ig__img';
        const img = document.createElement('img');
        img.src = p.gambar; img.alt = p.teks ? p.teks.slice(0, 120) : 'Postingan Instagram'; img.loading = 'lazy'; img.decoding = 'async';
        img.referrerPolicy = 'no-referrer';
        img.addEventListener('error', () => li.remove());
        fig.append(img);
        if (p.video) { const v = document.createElement('span'); v.className = 'ig__video'; v.setAttribute('aria-hidden', 'true'); v.textContent = '▶'; fig.append(v); }
        const cap = document.createElement('span'); cap.className = 'ig__cap';
        const d = document.createElement('span'); d.className = 'label mute'; d.textContent = tgl(p.tanggal);
        const t = document.createElement('span'); t.className = 'ig__teks'; t.textContent = p.teks || '';
        cap.append(d, t);
        a.append(fig, cap);
        li.append(a);
        grid.append(li);
      });
      if (grid.children.length) sec.hidden = false;
    })
    .catch(() => {});
  // dimuat saat bagian ini hampir terlihat, agar tidak memperlambat awal halaman
  if ('IntersectionObserver' in window) {
    const ob = new IntersectionObserver((es) => { if (es.some((e) => e.isIntersecting)) { ob.disconnect(); muat(); } }, { rootMargin: '800px 0px' });
    ob.observe(sec.previousElementSibling || sec);
  } else muat();
})();
