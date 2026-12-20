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

/* Editor warta & artikel ala blog: toolbar + contenteditable, isinya disalin ke <textarea name="isi"> saat disimpan.
   Server tetap menyaring HTML-nya (inc/konten.php), jadi editor ini hanya kenyamanan menulis. */
(() => {
  const MAKS = 4 * 1024 * 1024; // sama dengan MEDIA_MAKS di server

  /* Unggah berkas ke admin (aksi=media_unggah) → {url, mime} */
  async function unggah(file, endpoint, csrf) {
    // dikirim mentah (bukan base64) agar berkas 4 MB tetap di bawah batas kiriman Vercel 4,5 MB
    const url = new URL(endpoint, location.href);
    url.searchParams.set('aksi', 'media_unggah');
    url.searchParams.set('nama', file.name || 'berkas');
    const resp = await fetch(url, {
      method: 'POST', body: file, credentials: 'same-origin',
      headers: { 'Content-Type': 'application/octet-stream', 'X-CSRF-Token': csrf },
    });
    let j = null;
    try { j = await resp.json(); } catch { /* bukan JSON: sesi habis atau galat server */ }
    if (!j) throw new Error('Unggahan gagal. Sesi mungkin habis; muat ulang halaman lalu coba lagi.');
    if (!j.ok) throw new Error(j.pesan || 'Unggahan gagal.');
    return j;
  }

  /* Lampiran langsung ke folder Google Drive gereja: server membuat sesi unggah, browser mengirim isinya ke Google */
  async function unggahDrive(file, endpoint, csrf, kemajuan) {
    const kirim = async (data) => {
      const resp = await fetch(endpoint, { method: 'POST', body: new URLSearchParams({ csrf, ...data }), credentials: 'same-origin' });
      let j = null;
      try { j = await resp.json(); } catch { /* sesi habis */ }
      if (!j) throw new Error('Unggahan gagal. Sesi mungkin habis; muat ulang halaman lalu coba lagi.');
      if (!j.ok) throw new Error(j.pesan || 'Unggahan gagal.');
      return j;
    };
    const mulai = await kirim({ aksi: 'gd_mulai', nama: file.name || 'lampiran.pdf', mime: file.type || 'application/pdf', ukuran: String(file.size) });
    const hasil = await new Promise((res, rej) => {
      const x = new XMLHttpRequest();
      x.open('PUT', mulai.sesi);
      x.upload.onprogress = (e) => { if (e.lengthComputable && kemajuan) kemajuan(Math.round((e.loaded / e.total) * 100)); };
      x.onload = () => {
        let j = null;
        try { j = JSON.parse(x.responseText); } catch { /* bukan JSON */ }
        if (x.status >= 200 && x.status < 300 && j && j.id) res(j); else rej(new Error('Google Drive menolak berkas (' + x.status + ').'));
      };
      x.onerror = () => rej(new Error('Koneksi ke Google Drive terputus. Coba lagi.'));
      x.send(file);
    });
    return kirim({ aksi: 'gd_selesai', id: hasil.id });
  }

  /* Perkecil foto di browser (maks. 1600 px, JPEG 0,85) agar cepat dimuat; GIF & berkas kecil dibiarkan */
  async function perkecil(file, maks = 1600) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return file;
    const img = await createImageBitmap(file).catch(() => null);
    if (!img) return file;
    const skala = Math.min(1, maks / Math.max(img.width, img.height));
    if (skala === 1 && file.size < 400 * 1024) return file;
    const c = document.createElement('canvas');
    c.width = Math.round(img.width * skala);
    c.height = Math.round(img.height * skala);
    const g = c.getContext('2d');
    if (file.type !== 'image/jpeg') { g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); } // latar transparan → putih
    g.drawImage(img, 0, 0, c.width, c.height);
    const blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.85));
    if (!blob || blob.size >= file.size) return file;
    return new File([blob], (file.name || 'gambar').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
  }

  function pilihBerkas(accept) {
    return new Promise((res) => {
      const i = document.createElement('input');
      i.type = 'file';
      i.accept = accept;
      i.addEventListener('change', () => res(i.files && i.files[0] ? i.files[0] : null));
      i.click();
    });
  }

  const ALAT = [
    ['bold', 'B', 'Tebal (Ctrl+B)'], ['italic', 'I', 'Miring (Ctrl+I)'], ['underline', 'U', 'Garis bawah (Ctrl+U)'],
    '|', ['h2', 'H2', 'Judul bagian'], ['h3', 'H3', 'Subjudul'], ['p', '¶', 'Paragraf biasa'], ['blockquote', '“ ”', 'Kutipan / ayat'],
    '|', ['insertUnorderedList', '•', 'Daftar berpoin'], ['insertOrderedList', '1.', 'Daftar bernomor'],
    '|', ['link', 'Tautan', 'Sisipkan tautan'], ['gambar', 'Gambar', 'Sisipkan gambar'], ['insertHorizontalRule', '—', 'Garis pemisah'],
    '|', ['removeFormat', 'Tx', 'Hapus format'], ['undo', '↶', 'Batalkan (Ctrl+Z)'], ['redo', '↷', 'Ulangi (Ctrl+Y)'],
  ];

  document.querySelectorAll('textarea[data-editor]').forEach((ta) => {
    const endpoint = ta.dataset.upload;
    const csrf = ta.dataset.csrf;
    const wrap = document.createElement('div');
    wrap.className = 'ed';
    const bar = document.createElement('div');
    bar.className = 'ed__bar';
    bar.setAttribute('role', 'toolbar');
    bar.setAttribute('aria-label', 'Format teks');
    const area = document.createElement('div');
    area.className = 'ed__area prosa';
    area.contentEditable = 'true';
    area.setAttribute('role', 'textbox');
    area.setAttribute('aria-multiline', 'true');
    area.setAttribute('aria-label', 'Isi');
    area.dataset.placeholder = ta.placeholder || '';
    area.innerHTML = ta.value.trim() || '<p><br></p>';
    const status = document.createElement('p');
    status.className = 'ed__status label mute';
    status.setAttribute('aria-live', 'polite');

    ALAT.forEach((a) => {
      if (a === '|') { const s = document.createElement('span'); s.className = 'ed__sep'; bar.append(s); return; }
      const [cmd, teks, judul] = a;
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'ed__btn ed__btn--' + cmd;
      b.textContent = teks;
      b.title = judul;
      b.setAttribute('aria-label', judul);
      b.dataset.cmd = cmd;
      bar.append(b);
    });

    ta.hidden = true;
    ta.after(wrap);
    wrap.append(bar, area, status);
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch { /* lama */ }

    let simpanRange = null;
    const ingat = () => {
      const s = getSelection();
      if (s.rangeCount && area.contains(s.anchorNode)) simpanRange = s.getRangeAt(0).cloneRange();
    };
    const pulihkan = () => {
      area.focus();
      if (simpanRange) { const s = getSelection(); s.removeAllRanges(); s.addRange(simpanRange); }
    };
    area.addEventListener('keyup', ingat);
    area.addEventListener('mouseup', ingat);
    area.addEventListener('input', () => { ingat(); sinkron(); });
    bar.addEventListener('mousedown', (e) => { if (e.target.closest('.ed__btn')) e.preventDefault(); }); // jangan hilangkan seleksi

    function sinkron() {
      const kosong = area.textContent.trim() === '' && !area.querySelector('img,hr');
      ta.value = kosong ? '' : area.innerHTML;
      // placeholder hanya bila benar-benar kosong: daftar, judul, atau kutipan kosong sudah dianggap mulai menulis
      area.classList.toggle('is-empty', kosong && !area.querySelector('ul,ol,blockquote,h2,h3,figure'));
    }

    async function sisipGambar(file) {
      if (!file) return;
      status.textContent = 'Mengunggah gambar…';
      try {
        const kecil = await perkecil(file);
        if (kecil.size > MAKS) throw new Error('Gambar terlalu besar (maks. 4 MB).');
        const j = await unggah(kecil, endpoint, csrf);
        pulihkan();
        const alt = (file.name || '').replace(/\.\w+$/, '').replace(/[-_]+/g, ' ');
        document.execCommand('insertHTML', false, `<figure><img src="${j.url}" alt="${alt.replace(/"/g, '')}"><figcaption><br></figcaption></figure><p><br></p>`);
        status.textContent = 'Gambar ditambahkan. Klik di bawah gambar untuk menulis keterangan.';
        sinkron();
      } catch (err) {
        status.textContent = err.message;
      }
    }

    bar.addEventListener('click', async (e) => {
      const b = e.target.closest('.ed__btn');
      if (!b) return;
      const cmd = b.dataset.cmd;
      pulihkan();
      if (cmd === 'h2' || cmd === 'h3' || cmd === 'p' || cmd === 'blockquote') {
        const sekarang = (document.queryCommandValue('formatBlock') || '').toLowerCase();
        document.execCommand('formatBlock', false, sekarang === cmd && cmd !== 'p' ? 'p' : cmd);
      } else if (cmd === 'link') {
        const u = prompt('Alamat tautan (https://… atau /ibadah):', 'https://');
        if (u && u !== 'https://') {
          if (getSelection().isCollapsed) document.execCommand('insertHTML', false, `<a href="${u.replace(/"/g, '')}">${u.replace(/</g, '&lt;')}</a>`);
          else document.execCommand('createLink', false, u);
        }
      } else if (cmd === 'gambar') {
        ingat();
        await sisipGambar(await pilihBerkas('image/*'));
      } else {
        document.execCommand(cmd, false, null);
      }
      ingat();
      sinkron();
      perbaruiAktif();
    });

    function perbaruiAktif() {
      const blok = (document.queryCommandValue('formatBlock') || '').toLowerCase();
      bar.querySelectorAll('.ed__btn').forEach((b) => {
        const c = b.dataset.cmd;
        let on = false;
        try {
          if (['bold', 'italic', 'underline', 'insertUnorderedList', 'insertOrderedList'].includes(c)) on = document.queryCommandState(c);
          else if (['h2', 'h3', 'blockquote'].includes(c)) on = blok === c;
        } catch { /* abaikan */ }
        b.classList.toggle('is-on', on);
        b.setAttribute('aria-pressed', String(on));
      });
    }
    document.addEventListener('selectionchange', () => { if (area.contains(getSelection().anchorNode)) perbaruiAktif(); });

    // Tempel: gambar dari clipboard diunggah; teks dari Word/web dirapikan ke teks + paragraf
    area.addEventListener('paste', (e) => {
      const cd = e.clipboardData;
      if (!cd) return;
      const f = [...cd.files].find((x) => x.type.startsWith('image/'));
      if (f) { e.preventDefault(); ingat(); sisipGambar(f); return; }
      const html = cd.getData('text/html');
      if (!html) return; // teks polos: biarkan browser
      e.preventDefault();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      doc.querySelectorAll('script,style,meta,link,title,o\\:p').forEach((n) => n.remove());
      doc.querySelectorAll('*').forEach((n) => {
        [...n.attributes].forEach((a) => { if (!(n.tagName === 'A' && a.name === 'href') && !(n.tagName === 'IMG' && (a.name === 'src' || a.name === 'alt'))) n.removeAttribute(a.name); });
      });
      document.execCommand('insertHTML', false, doc.body.innerHTML);
      sinkron();
    });
    // Seret-lepas gambar ke editor
    area.addEventListener('drop', (e) => {
      const f = e.dataTransfer && [...e.dataTransfer.files].find((x) => x.type.startsWith('image/'));
      if (!f) return;
      e.preventDefault();
      const r = document.caretRangeFromPoint ? document.caretRangeFromPoint(e.clientX, e.clientY) : null;
      if (r) simpanRange = r;
      sisipGambar(f);
    });

    ta.form.addEventListener('submit', sinkron);
    sinkron();
  });

  /* Kolom unggah: gambar sampul artikel / lampiran PDF warta */
  document.querySelectorAll('[data-upload-field]').forEach((box) => {
    const accept = box.dataset.accept;
    const input = box.querySelector('.upl__url');
    const prev = box.querySelector('.upl__preview');
    const btn = box.querySelector('.upl__btn');
    const hapus = box.querySelector('.upl__hapus');
    const hint = box.querySelector('.fld__hint');
    const asli = hint ? hint.textContent : '';
    btn.hidden = false;
    const set = (u) => {
      input.value = u;
      if (prev) { prev.src = u; prev.hidden = !u; }
      hapus.hidden = !u;
    };
    btn.addEventListener('click', async () => {
      let f = await pilihBerkas(accept);
      if (!f) return;
      btn.disabled = true;
      if (hint) hint.textContent = 'Mengunggah…';
      try {
        let j;
        if (box.dataset.drive) {
          if (f.size > 100 * 1024 * 1024) throw new Error('Berkas terlalu besar (maks. 100 MB).');
          j = await unggahDrive(f, box.dataset.upload, box.dataset.csrf, (n) => { if (hint) hint.textContent = 'Mengunggah ke Google Drive… ' + n + '%'; });
        } else {
          if (accept.startsWith('image')) f = await perkecil(f);
          if (f.size > MAKS) throw new Error('Berkas terlalu besar (maks. 4 MB).');
          j = await unggah(f, box.dataset.upload, box.dataset.csrf);
        }
        set(j.url);
        if (hint) hint.textContent = (box.dataset.drive ? 'Tersimpan di Google Drive: ' : 'Terunggah: ') + (f.name || 'berkas') + '. Jangan lupa simpan.';
      } catch (err) {
        if (hint) hint.textContent = err.message;
      } finally {
        btn.disabled = false;
      }
    });
    hapus.addEventListener('click', () => { set(''); if (hint) hint.textContent = asli; });
    input.addEventListener('input', () => { hapus.hidden = !input.value; });
  });
})();

/* Aplikasi "Presensi GKI": service worker situs (tidak pernah menyimpan halaman admin) agar bisa dipasang,
   dan "Ingat saya" otomatis dicentang bila dibuka dari aplikasi yang sudah terpasang. */
(() => {
  if ('serviceWorker' in navigator) addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
  const app = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  if (app) document.querySelectorAll('[data-ingat]').forEach((c) => { c.checked = true; });
})();
