/* ==================================================================
   GKI Kemang Pratama — interaksi & animasi (JavaScript murni)
   ================================================================== */
(() => {
  'use strict';

  const html = document.documentElement;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
  const lerp = (a, b, t) => a + (b - a) * t;
  const range = (v, [i0, i1], [o0, o1]) => o0 + (o1 - o0) * clamp((v - i0) / (i1 - i0), 0, 1);
  const wrap = (min, max, v) => { const r = max - min; return ((((v - min) % r) + r) % r) + min; };
  const store = {
    get(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { sessionStorage.setItem(k, v); } catch (e) { /* abaikan */ } },
  };

  /* ---------------------------------------------------------------- */
  /* Satu loop animasi untuk semua efek berbasis scroll                */
  /* ---------------------------------------------------------------- */
  const frames = []; // fn(scrollY, dt, moved)
  let lastY = scrollY;
  let lastT = performance.now();
  let velocity = 0; // px/detik, dihaluskan
  let dirty = true;
  addEventListener('resize', () => { dirty = true; });

  function loop(t) {
    const dt = Math.min(64, t - lastT) || 16.7;
    lastT = t;
    const y = scrollY;
    const moved = dirty || y !== lastY;
    const v = ((y - lastY) / dt) * 1000;
    velocity = lerp(velocity, v, 1 - Math.pow(0.8, dt / 16.7));
    if (Math.abs(velocity) < 0.5) velocity = 0;
    lastY = y;
    dirty = false;
    for (const f of frames) f(y, dt, moved);
    requestAnimationFrame(loop);
  }

  /* ---------------------------------------------------------------- */
  /* Gulir halus untuk roda mouse                                      */
  /* ---------------------------------------------------------------- */
  function smoothWheel() {
    if (reduce || !fine) return;
    let target = scrollY;
    let current = scrollY;
    let active = false;
    const max = () => html.scrollHeight - innerHeight;

    addEventListener('wheel', (e) => {
      if (e.ctrlKey || e.deltaY === 0 || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
      if (html.classList.contains('intro-lock') || html.style.overflow === 'hidden') return;
      if (e.target.closest && e.target.closest('textarea, select')) return;
      e.preventDefault();
      if (!active) target = current = scrollY;
      const d = e.deltaMode === 1 ? e.deltaY * 40 : e.deltaMode === 2 ? e.deltaY * innerHeight : e.deltaY;
      target = clamp(target + d, 0, max());
      active = true;
    }, { passive: false });

    // keyboard, scrollbar, atau lompatan anchor: ikuti posisi asli
    addEventListener('scroll', () => { if (!active) target = current = scrollY; }, { passive: true });
    addEventListener('keydown', () => { active = false; });

    frames.push((y, dt) => {
      if (!active) return;
      current = lerp(current, target, 1 - Math.pow(0.9, dt / 16.7));
      if (Math.abs(target - current) < 0.5) { current = target; active = false; }
      scrollTo(0, current);
    });
  }

  /* ---------------------------------------------------------------- */
  /* Intro & tirai perpindahan halaman                                 */
  /* ---------------------------------------------------------------- */
  function intro() {
    if (!html.classList.contains('intro-on')) return 0;
    store.set('gki-intro-seen', '1');
    html.classList.add('intro-lock');
    const el = $('.intro');
    setTimeout(() => {
      el.classList.add('is-out');
      html.classList.remove('intro-lock');
      setTimeout(() => html.classList.remove('intro-on'), 1200);
    }, 2500);
    return 2.4;
  }

  function curtain() {
    const c = $('.curtain');
    if (html.classList.contains('curtain-in')) {
      requestAnimationFrame(() => requestAnimationFrame(() => html.classList.add('lift')));
    }
    if (reduce) return;
    document.addEventListener('click', (e) => {
      const a = e.target.closest && e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      if ((a.target && a.target !== '_self') || a.hasAttribute('download')) return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin) return;
      if (url.pathname === location.pathname && url.search === location.search) return; // anchor di halaman yang sama
      if (/\.(pdf|jpe?g|png|svg|webp)$/i.test(url.pathname)) return;
      e.preventDefault();
      store.set('gki-nav', '1');
      c.classList.add('is-leaving');
      setTimeout(() => { location.href = a.href; }, 480);
    });
    addEventListener('pageshow', (e) => { if (e.persisted) c.classList.remove('is-leaving'); });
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
  function reveals(delay) {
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

    setTimeout(() => onLoad.forEach((el) => el.classList.add('is-in')), delay * 1000 + 30);
  }

  /* ---------------------------------------------------------------- */
  /* Parallax foto & galeri                                            */
  /* ---------------------------------------------------------------- */
  const progressOf = (r) => clamp((innerHeight - r.top) / (innerHeight + r.height), 0, 1); // 'start end' → 'end start'

  function parallax() {
    if (reduce) return;
    const items = $$('[data-photo]')
      .filter((f) => Number(f.dataset.parallax) > 0)
      .map((f) => ({ box: f, img: $('.photo__img', f), p: Number(f.dataset.parallax) }))
      .concat($$('[data-verse]').map((s) => ({ box: s, img: $('[data-verse-img]', s), p: 12 })));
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
    $$('[data-gallery]').forEach((g) => {
      const cols = $$('.gallery__col', g).map((c) => ({ c, a: Number(c.dataset.from), b: Number(c.dataset.to) }));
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
  /* Hero: jendela salib                                               */
  /* ---------------------------------------------------------------- */
  function crossWindow() {
    const sec = $('[data-xwin]');
    if (!sec || reduce) return;
    const q = (n) => $(`[data-x="${n}"]`, sec);
    const mask = q('mask'), img = q('img'), glow = q('glow'), shade = q('shade'), before = q('before'), after = q('after');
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
  /* Sejarah: scroll horizontal                                        */
  /* ---------------------------------------------------------------- */
  function historyScroller() {
    const outer = $('[data-history]');
    if (!outer) return;
    const track = $('[data-track]', outer);
    const bar = $('[data-bar]', outer);
    let dist = 0;
    let barP = 0;
    const measure = () => {
      if (getComputedStyle(outer).display === 'none') return;
      dist = Math.max(0, track.scrollWidth - innerWidth);
      outer.style.height = reduce ? 'auto' : `calc(100vh + ${dist}px)`;
      dirty = true;
    };
    measure();
    addEventListener('resize', measure);
    addEventListener('load', measure);
    if (reduce) return;
    frames.push((y, dt, moved) => {
      if (!dist) return;
      const r = outer.getBoundingClientRect();
      if (r.bottom < 0 || r.top > innerHeight) return;
      const p = clamp(-r.top / (r.height - innerHeight), 0, 1);
      if (moved) track.style.transform = `translate3d(${(-p * dist).toFixed(1)}px,0,0)`;
      barP = lerp(barP, p, 1 - Math.pow(0.85, dt / 16.7));
      bar.style.setProperty('--hp', barP.toFixed(4));
    });
  }

  /* ---------------------------------------------------------------- */
  /* Indeks pelayanan: foto mengikuti kursor                           */
  /* ---------------------------------------------------------------- */
  function ministryPreview() {
    if (!fine) return;
    const rot = [-3, 2, -1.5, 3, -2.5, 1.5];
    $$('[data-mindex]').forEach((root) => {
      const prev = $('.mindex__preview', root);
      const card = $('.mindex__card', prev);
      const img = $('img', card);
      let tx = 0, ty = 0, x = 0, y = 0, on = false, raf = 0;
      const tick = () => {
        x = lerp(x, tx, 0.18);
        y = lerp(y, ty, 0.18);
        prev.style.transform = `translate3d(${x}px,${y}px,0)`;
        raf = Math.abs(x - tx) + Math.abs(y - ty) > 0.3 ? requestAnimationFrame(tick) : 0;
      };
      root.addEventListener('mousemove', (e) => {
        tx = e.clientX; ty = e.clientY;
        if (!raf) raf = requestAnimationFrame(tick);
      });
      $$('.mindex__item', root).forEach((li, i) => {
        li.addEventListener('mouseenter', (e) => {
          const src = li.dataset.photo;
          if (!src) { prev.classList.remove('is-on'); on = false; return; }
          if (!on) { x = tx = e.clientX; y = ty = e.clientY; prev.style.transform = `translate3d(${x}px,${y}px,0)`; }
          if (img.getAttribute('src') !== src) img.src = src;
          img.className = src.includes('archive.org') ? 'is-archive' : 'is-warm';
          card.style.setProperty('--r', rot[i % 6] + 'deg');
          prev.classList.add('is-on');
          on = true;
        });
      });
      root.addEventListener('mouseleave', () => { prev.classList.remove('is-on'); on = false; });
    });
  }

  /* ---------------------------------------------------------------- */
  /* Marquee yang ikut kecepatan & arah scroll                         */
  /* ---------------------------------------------------------------- */
  function marquees() {
    if (reduce) return;
    $$('[data-marquee]').forEach((m) => {
      const track = $('.marquee__track', m);
      const speed = parseFloat(m.dataset.speed) || 2;
      let base = 0, dir = 1, visible = true;
      new IntersectionObserver(([e]) => { visible = e.isIntersecting; }).observe(m);
      frames.push((y, dt) => {
        if (!visible) return;
        const f = (velocity / 1000) * 4;
        if (f < -0.01) dir = -1; else if (f > 0.01) dir = 1;
        let move = dir * speed * (dt / 1000);
        move += move * Math.abs(f);
        base -= move;
        const skew = clamp((-velocity / 2500) * 7, -7, 7);
        track.style.transform = `translate3d(${wrap(-25, 0, base).toFixed(3)}%,0,0) skewX(${skew.toFixed(2)}deg)`;
      });
    });
  }

  /* ---------------------------------------------------------------- */
  /* Debu cahaya (canvas)                                              */
  /* ---------------------------------------------------------------- */
  const pointer = { x: -9999, y: -9999 };
  addEventListener('pointermove', (e) => { pointer.x = e.clientX; pointer.y = e.clientY; }, { passive: true });

  function lightDust() {
    if (reduce) return;
    const color = '246,214,160';
    const sprite = document.createElement('canvas');
    sprite.width = sprite.height = 64;
    const sc = sprite.getContext('2d');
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
          if (d2 < 18000) {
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
      new ResizeObserver(resize).observe(canvas);
      new IntersectionObserver(([e]) => {
        visible = e.isIntersecting;
        if (visible && !raf) raf = requestAnimationFrame(frame);
      }).observe(canvas);
    });
  }

  /* ---------------------------------------------------------------- */
  /* Kursor kustom & tombol magnet                                     */
  /* ---------------------------------------------------------------- */
  function cursor() {
    if (!fine || reduce) return;
    const c = $('.cursor');
    const ring = $('.cursor__ring', c);
    const dot = $('.cursor__dot', c);
    html.classList.add('has-cursor');
    c.classList.add('is-hidden');
    let mx = -100, my = -100, rx = -100, ry = -100;
    addEventListener('pointermove', (e) => {
      if (e.pointerType !== 'mouse') return;
      mx = e.clientX; my = e.clientY;
      dot.style.transform = `translate3d(${mx}px,${my}px,0)`;
      c.classList.remove('is-hidden');
    }, { passive: true });
    addEventListener('pointerover', (e) => {
      const t = e.target;
      c.classList.toggle('is-hover', !!(t.closest && t.closest('a, button, [data-cursor], label')));
    }, { passive: true });
    html.addEventListener('pointerleave', () => c.classList.add('is-hidden'));
    addEventListener('pointerdown', () => c.classList.add('is-down'));
    addEventListener('pointerup', () => c.classList.remove('is-down'));
    frames.push((y, dt) => {
      const k = 1 - Math.pow(0.75, dt / 16.7);
      rx = lerp(rx, mx, k); ry = lerp(ry, my, k);
      ring.style.transform = `translate3d(${rx.toFixed(1)}px,${ry.toFixed(1)}px,0)`;
    });
  }

  function magnetic() {
    if (!fine || reduce) return;
    $$('.magnetic').forEach((el) => {
      let tx = 0, ty = 0, x = 0, y = 0, vx = 0, vy = 0, raf = 0;
      const tick = () => {
        vx = (vx + (tx - x) * 0.16) * 0.72;
        vy = (vy + (ty - y) * 0.16) * 0.72;
        x += vx; y += vy;
        el.style.transform = `translate3d(${x.toFixed(2)}px,${y.toFixed(2)}px,0)`;
        raf = Math.abs(tx - x) + Math.abs(ty - y) + Math.abs(vx) + Math.abs(vy) > 0.05 ? requestAnimationFrame(tick) : 0;
      };
      el.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        const r = el.getBoundingClientRect();
        tx = (e.clientX - (r.left - x + r.width / 2)) * 0.3;
        ty = (e.clientY - (r.top - y + r.height / 2)) * 0.3;
        if (!raf) raf = requestAnimationFrame(tick);
      });
      el.addEventListener('pointerleave', () => { tx = ty = 0; if (!raf) raf = requestAnimationFrame(tick); });
    });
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
  /* Filter (pelayanan & warta) dan tanya jawab                        */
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
        let n = 0;
        $$('[data-group]', target).forEach((item) => {
          const show = v === 'Semua' || item.dataset.group === v;
          item.hidden = !show;
          const no = $('.mindex__no', item);
          if (no) no.textContent = show ? String(++n).padStart(2, '0') : '';
        });
        target.classList.remove('refresh');
        void target.offsetWidth;
        target.classList.add('refresh');
        history.replaceState(null, '', a.getAttribute('href'));
      });
    });
  }

  function faq() {
    $$('[data-faq]').forEach((root) => {
      root.addEventListener('click', (e) => {
        const btn = e.target.closest('.faq__q');
        if (!btn) return;
        const item = btn.parentElement;
        const opening = !item.classList.contains('is-open');
        $$('.faq__item', root).forEach((it) => {
          const o = it === item && opening;
          it.classList.toggle('is-open', o);
          $('.faq__q', it).setAttribute('aria-expanded', String(o));
          $('.faq__sign', it).textContent = o ? '—' : '+';
        });
      });
    });
  }

  /* ---------------------------------------------------------------- */
  /* Mulai                                                             */
  /* ---------------------------------------------------------------- */
  const delay = intro();
  curtain();
  nav();
  reveals(delay);
  setTimeout(() => { const h = $('[data-hero]'); if (h) h.classList.add('is-in'); }, delay * 1000 + 30);
  smoothWheel();
  parallax();
  gallery();
  crossWindow();
  historyScroller();
  ministryPreview();
  marquees();
  lightDust();
  cursor();
  magnetic();
  counters();
  progressBar();
  services();
  filters();
  faq();
  requestAnimationFrame(loop);
})();
