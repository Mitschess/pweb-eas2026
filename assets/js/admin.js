/* Dashboard presensi: kirim otomatis filter, konfirmasi hapus, total langsung */
(() => {
  document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => { if (!el.validity || el.validity.valid) el.form.submit(); });
  });

  document.querySelectorAll('form[data-confirm]').forEach((f) => {
    f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });

  document.querySelectorAll('form[data-sum]').forEach((f) => {
    const out = f.querySelector('[data-sum-total]');
    const inputs = f.querySelectorAll('input[type="number"]');
    const fmt = new Intl.NumberFormat('id-ID');
    const update = () => {
      let t = 0;
      inputs.forEach((i) => { const v = parseInt(i.value, 10); if (v > 0) t += v; });
      out.textContent = fmt.format(t);
    };
    f.addEventListener('input', update);
    update();
  });
})();
