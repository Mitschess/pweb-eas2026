/* ==================================================================
   GKI Kemang Pratama — interaksi & animasi (JavaScript murni)
   ================================================================== */
(() => {
  'use strict';

  const html = document.documentElement;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const lerp = (a, b, t) => a + (b - a) * t;

  /* ---------------------------------------------------------------- */
  /* Loop animasi (dipakai garis kemajuan baca)                        */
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
  /* Video pembuka di beranda: tombol jeda / putar                     */
  /* ---------------------------------------------------------------- */
  function introVideo() {
    const v = $('[data-intro-video]');
    const btn = $('[data-video-toggle]');
    if (!v || !btn) return;
    const sync = () => { btn.textContent = v.paused ? 'Putar' : 'Jeda'; };
    if (reduce) v.pause(); // pengguna yang meminta gerak dikurangi: video tidak diputar otomatis
    btn.addEventListener('click', () => { if (v.paused) v.play(); else v.pause(); });
    v.addEventListener('play', sync);
    v.addEventListener('pause', sync);
    sync();
  }

  /* ---------------------------------------------------------------- */
  /* Navigasi                                                          */
  /* ---------------------------------------------------------------- */
  function nav() {
    const bar = $('[data-nav]');
    const menu = $('#menu');
    const toggle = $('.nav__toggle');
    const label = $('[data-toggle-label]');
    const darks = $$('[data-nav-dark]');
    let last = scrollY;
    let open = false;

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

    const set = (o) => {
      open = o;
      bar.classList.toggle('is-open', o);
      toggle.setAttribute('aria-expanded', String(o));
      toggle.setAttribute('aria-label', o ? 'Tutup menu' : 'Buka menu');
      label.textContent = o ? 'Tutup' : 'Menu';
      html.style.overflow = o ? 'hidden' : '';
      if (o) {
        menu.hidden = false;
        void menu.offsetHeight; // paksa reflow agar transisi berjalan
        menu.classList.add('is-open');
      } else {
        menu.classList.remove('is-open');
        setTimeout(() => { if (!open) menu.hidden = true; }, 700);
      }
    };
    toggle.addEventListener('click', () => set(!open));
    menu.addEventListener('click', (e) => { if (e.target.closest('a')) set(false); });
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && open) set(false); });
    matchMedia('(min-width: 1024px)').addEventListener('change', (e) => { if (e.matches && open) set(false); });
  }

  /* ---------------------------------------------------------------- */
  /* Muncul saat terlihat                                              */
  /* ---------------------------------------------------------------- */
  function reveals() {
    const onScroll = $$('.reveal, .lines[data-inview], .photo:not(.photo--eager)');
    const onLoad = $$('.lines[data-onload], .photo--eager');
    const verses = $$('.verse__fig');
    const all = onScroll.concat(onLoad, verses);
    if (reduce || !('IntersectionObserver' in window)) { all.forEach((el) => el.classList.add('is-in')); return; }

    const io = new IntersectionObserver((entries) => {
      for (const e of entries) if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
    }, { rootMargin: '0px 0px -8% 0px' });
    onScroll.forEach((el) => io.observe(el));

    const vio = new IntersectionObserver((entries) => {
      for (const e of entries) if (e.isIntersecting) { e.target.classList.add('is-in'); vio.unobserve(e.target); }
    }, { threshold: 0.6 });
    verses.forEach((el) => vio.observe(el));

    setTimeout(() => onLoad.forEach((el) => el.classList.add('is-in')), 30);
  }

  /* ---------------------------------------------------------------- */
  /* Angka yang menghitung naik                                        */
  /* ---------------------------------------------------------------- */
  function counters() {
    const els = $$('[data-count]');
    if (reduce || !els.length || !('IntersectionObserver' in window)) return;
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
    els.forEach((el) => io.observe(el));
  }

  /* ---------------------------------------------------------------- */
  /* Garis kemajuan baca                                               */
  /* ---------------------------------------------------------------- */
  function progressBar() {
    const bar = $('.progress');
    let p = 0;
    frames.push((y, dt) => {
      const max = html.scrollHeight - innerHeight;
      const target = max > 0 ? y / max : 0;
      p = reduce ? target : lerp(p, target, 1 - Math.pow(0.82, dt / 16.7));
      bar.style.setProperty('--p', p.toFixed(4));
    });
  }

  /* ---------------------------------------------------------------- */
  /* Jadwal kebaktian (WIB) — hitung mundur                            */
  /* ---------------------------------------------------------------- */
  function services() {
    const el = $('#services');
    if (!el) return;
    const list = JSON.parse(el.textContent || '[]');
    if (!list.length) return;

    const now = () => {
      const parts = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Jakarta', weekday: 'short', hour: 'numeric', minute: 'numeric', second: 'numeric', hourCycle: 'h23' }).formatToParts(new Date());
      const g = (t) => (parts.find((p) => p.type === t) || {}).value || '0';
      return { day: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(g('weekday')), sec: +g('hour') * 3600 + +g('minute') * 60 + +g('second') };
    };
    const next = () => {
      const { day, sec } = now();
      const LIVE = 90 * 60;
      if (day === 0) {
        for (let i = 0; i < list.length; i++) {
          const start = list[i].h * 3600 + list[i].m * 60;
          if (sec >= start && sec < start + LIVE) return { s: list[i], index: i, until: 0, live: true };
          if (sec < start) return { s: list[i], index: i, until: start - sec, live: false };
        }
      }
      const days = (7 - day) % 7 || 7;
      return { s: list[0], index: 0, until: days * 86400 - sec + list[0].h * 3600 + list[0].m * 60, live: false };
    };
    const rel = (s) => {
      const d = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60);
      if (d > 0) return `${d} hari ${h} jam lagi`;
      if (h > 0) return `${h} jam ${m} menit lagi`;
      return `${Math.max(m, 1)} menit lagi`;
    };
    const twoLines = (node, a, b) => {
      node.textContent = '';
      node.append(a, document.createElement('br'), b);
    };
    const update = () => {
      const n = next();
      $$('[data-times] [data-svc]').forEach((col) => {
        const isNext = Number(col.dataset.svc) === n.index;
        col.classList.toggle('is-next', isNext);
        $('[data-rel]', col).textContent = isNext ? (n.live ? '● Berlangsung' : rel(n.until)) : ' ';
      });
      $$('[data-next-label]').forEach((x) => { x.textContent = n.live ? 'Sedang berlangsung' : `Minggu ${n.s.time} WIB · ${rel(n.until)}`; });
      const short = $('[data-next-short]');
      if (short) n.live ? twoLines(short, 'Sedang berlangsung', n.s.name) : twoLines(short, `Berikutnya ${n.s.time}`, rel(n.until));
    };
    update();
    setInterval(update, 30000);
  }

  /* ---------------------------------------------------------------- */
  /* Filter kategori artikel dan tanya jawab                           */
  /* ---------------------------------------------------------------- */
  function filters() {
    $$('[data-filter]').forEach((bar) => {
      const target = $('[data-filter-target]', bar.closest('section'));
      bar.addEventListener('click', (e) => {
        const a = e.target.closest('a[data-value]');
        if (!a) return;
        e.preventDefault();
        const v = a.dataset.value;
        $$('a', bar).forEach((x) => x.classList.toggle('is-active', x === a));
        $$('[data-group]', target).forEach((item) => {
          item.hidden = !(v === 'Semua' || item.dataset.group === v);
        });
        target.classList.remove('refresh');
        void target.offsetWidth;
        target.classList.add('refresh');
        history.replaceState(null, '', a.getAttribute('href'));
      });
    });
  }

  /* ---------------------------------------------------------------- */
  /* Mulai                                                             */
  /* ---------------------------------------------------------------- */
  introVideo();
  nav();
  reveals();
  counters();
  progressBar();
  services();
  filters();
  requestAnimationFrame(loop);
})();
