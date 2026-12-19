/* Dashboard presensi: kirim otomatis filter, konfirmasi hapus, total langsung, grafik tren */
(() => {
  const fmt = new Intl.NumberFormat('id-ID');

  document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => { if (!el.validity || el.validity.valid) el.form.submit(); });
  });

  document.querySelectorAll('form[data-confirm]').forEach((f) => {
    f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });

  document.querySelectorAll('form[data-sum]').forEach((f) => {
    const out = f.querySelector('[data-sum-total]');
    const inputs = f.querySelectorAll('input[type="number"]');
    const update = () => {
      let t = 0;
      inputs.forEach((i) => { const v = parseInt(i.value, 10); if (v > 0) t += v; });
      out.textContent = fmt.format(t);
    };
    f.addEventListener('input', update);
    update();
  });

  /* ---------- Grafik garis tren per kegiatan (SVG, tanpa pustaka luar) ---------- */
  const NS = 'http://www.w3.org/2000/svg';
  const node = (name, attrs, parent) => {
    const n = document.createElementNS(NS, name);
    Object.entries(attrs).forEach(([k, v]) => n.setAttribute(k, String(v)));
    if (parent) parent.appendChild(n);
    return n;
  };
  const text = (parent, str, attrs) => { node('text', attrs, parent).textContent = str; };

  /** Batas atas sumbu yang "bulat" (1; 1,5; 2; … 10 × 10^n), setengahnya tetap bilangan bulat */
  const niceMax = (v) => {
    if (v <= 10) return 10;
    const p = 10 ** Math.floor(Math.log10(v));
    const m = v / p;
    return [1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10].find((s) => m <= s) * p;
  };

  const drawTrend = (fig) => {
    let data;
    try { data = JSON.parse(fig.dataset.trend || '[]'); } catch { return; }
    if (!Array.isArray(data) || !data.length) return;

    const W = Math.max(260, Math.round(fig.clientWidth));
    const narrow = W < 480;
    const H = narrow ? 190 : 230;
    const pad = { t: 24, r: narrow ? 18 : 24, b: 28, l: 38 };
    const pw = W - pad.l - pad.r;
    const ph = H - pad.t - pad.b;
    const vals = data.map((d) => Number(d.v) || 0);
    const max = niceMax(Math.max(...vals) * 1.1);
    const x = (i) => pad.l + (data.length === 1 ? pw / 2 : (i * pw) / (data.length - 1));
    const y = (v) => pad.t + ph - (v / max) * ph;
    const avg = vals.reduce((a, b) => a + b, 0) / vals.length;

    const svg = node('svg', {
      viewBox: `0 0 ${W} ${H}`, width: W, height: H, role: 'img',
      'aria-label': `Grafik kehadiran ${fig.dataset.trendName || ''}: ${data.length} data, rata-rata ${fmt.format(Math.round(avg))}`,
    });

    // garis bantu: 0, setengah, maksimum
    [0, 0.5, 1].forEach((f) => {
      const yy = y(max * f);
      node('line', { class: f === 0 ? 'base' : 'grid', x1: pad.l, x2: W - pad.r, y1: yy, y2: yy }, svg);
      text(svg, fmt.format(max * f), { x: pad.l - 6, y: yy + 3, 'text-anchor': 'end' });
    });

    const pts = vals.map((v, i) => [x(i), y(v)]);
    const line = pts.map((p) => p.map((n) => n.toFixed(1)).join(',')).join(' ');
    if (pts.length > 1) {
      node('path', { class: 'area', d: `M${pts[0][0]},${y(0)} L${line.replace(/ /g, ' L')} L${pts[pts.length - 1][0]},${y(0)} Z` }, svg);
      node('polyline', { class: 'line', points: line }, svg);
    }

    // rata-rata
    const ya = y(avg);
    node('line', { class: 'avg', x1: pad.l, x2: W - pad.r, y1: ya, y2: ya }, svg);
    // label di kiri, di sisi garis yang tidak tertutup titik pertama
    text(svg, `rata² ${fmt.format(Math.round(avg))}`, { class: 'avg-label', x: pad.l + 6, y: vals[0] >= avg ? ya + 13 : ya - 5, 'text-anchor': 'start' });

    // label tanggal: sebanyak yang muat, label terakhir selalu tampil
    const step = Math.ceil(data.length / Math.max(2, Math.floor(pw / 48)));
    data.forEach((d, i) => {
      if ((data.length - 1 - i) % step === 0) text(svg, d.d, { x: x(i), y: H - 8, 'text-anchor': 'middle' });
    });

    // titik + tooltip (title) yang bisa dijangkau keyboard
    const last = data.length - 1;
    data.forEach((d, i) => {
      const g = node('g', {}, svg);
      const hit = node('circle', { class: 'hit', cx: x(i), cy: y(vals[i]), r: narrow ? 10 : 12, tabindex: 0 }, g);
      node('title', {}, hit).textContent = `${d.t}: ${fmt.format(vals[i])} orang`;
      node('circle', { class: i === last ? 'dot dot--last' : 'dot', cx: x(i), cy: y(vals[i]), r: narrow ? 3 : 3.5 }, g);
    });

    // angka pada titik terakhir & tertinggi
    const peak = vals.indexOf(Math.max(...vals));
    [...new Set([peak, last])].forEach((i) => {
      const anchor = x(i) > W - pad.r - 20 ? 'end' : x(i) < pad.l + 20 ? 'start' : 'middle';
      text(svg, fmt.format(vals[i]), { class: 'val', x: x(i), y: y(vals[i]) - 10, 'text-anchor': anchor });
    });

    const old = fig.querySelector('svg');
    if (old) old.remove();
    fig.prepend(svg);
    fig.classList.add('is-drawn');
  };

  document.querySelectorAll('[data-trend]').forEach((fig) => {
    drawTrend(fig);
    if ('ResizeObserver' in window) {
      let w = fig.clientWidth;
      let raf = 0;
      new ResizeObserver(() => {
        if (fig.clientWidth === w) return;
        w = fig.clientWidth;
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(() => drawTrend(fig));
      }).observe(fig);
    }
  });
})();
