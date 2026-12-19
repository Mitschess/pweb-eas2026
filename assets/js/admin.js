/* Dashboard presensi: kirim otomatis filter, konfirmasi hapus, total langsung */
(() => {
  const fmt = new Intl.NumberFormat('id-ID');

  document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => { if (!el.validity || el.validity.valid) el.form.submit(); });
  });

  document.querySelectorAll('form[data-confirm]').forEach((f) => {
    f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });

  /* Input presensi: jumlah per baris (peran), per kolom (pria/wanita), per kegiatan, dan total semua */
  document.querySelectorAll('form[data-sum]').forEach((f) => {
    const out = f.querySelector('[data-sum-total]');
    const show = (el, n, dash = true) => { if (el) el.textContent = dash && !n ? '–' : fmt.format(n); };
    const val = (i) => { const v = parseInt(i.value, 10); return v > 0 ? v : 0; };
    const update = () => {
      let all = 0;
      f.querySelectorAll('[data-keg]').forEach((keg) => {
        const col = [0, 0];
        let filled = false;
        keg.querySelectorAll('[data-row]').forEach((row) => {
          let t = 0;
          row.querySelectorAll('input[data-g]').forEach((i) => {
            const v = val(i);
            col[Number(i.dataset.g)] += v;
            t += v;
            if (i.value !== '') filled = true;
          });
          show(row.querySelector('[data-row-total]'), t);
        });
        const grand = col[0] + col[1];
        keg.querySelectorAll('[data-col-total]').forEach((c) => show(c, col[Number(c.dataset.colTotal)]));
        show(keg.querySelector('[data-grand-total]'), grand);
        // data lama tanpa rincian tetap dihitung selama tabelnya belum diisi
        const legacy = keg.querySelector('[data-legacy]');
        const kegTotal = !filled && legacy ? Number(legacy.dataset.legacy) : grand;
        show(keg.querySelector('[data-keg-total]'), kegTotal, !filled && !legacy);
        all += kegTotal;
      });
      out.textContent = fmt.format(all);
    };
    f.addEventListener('input', update);
    update();
  });
})();
