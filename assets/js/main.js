/* ==================================================================
   GKI Kemang Pratama — interaksi situs (JavaScript murni)
   ================================================================== */
(() => {
  'use strict';

  const html = document.documentElement;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  /* ---------------------------------------------------------------- */
  /* Video pembuka di beranda                                          */
  /* ---------------------------------------------------------------- */
  function introVideo() {
    const v = $('[data-intro-video]');
    // pengguna yang meminta gerak dikurangi: video tidak diputar otomatis (poster yang tampil)
    if (v && reduce) v.pause();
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
    let open = false;

    // Latar menu atas muncul setelah digulir, dan teksnya terang di atas bagian gelap.
    const update = () => {
      bar.classList.toggle('is-scrolled', scrollY > 10);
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
  services();
  filters();
})();
