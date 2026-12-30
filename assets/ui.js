/* Penyesuaian tampilan HP: tabel menjadi kartu, dengan pilihan kembali ke tabel. */
(() => {
  const view = document.getElementById('view');
  if (!view) return;

  const mq = window.matchMedia('(max-width: 640px)');
  const STORE = 'rdm_mobile_view';
  let mode = 'kartu';
  try { if (localStorage.getItem(STORE) === 'tabel') mode = 'tabel'; } catch (_) { /* abaikan */ }

  const SWITCHABLE = new Set(['leger', 'semua', 'ijazah', 'ijazah-detail', 'ujian']);
  const sortScroll = [];

  const headerLabel = (th) => {
    const first = th.querySelector('.th-sort > span');
    return (first ? first.textContent : th.textContent).trim();
  };

  /** Peran tiap kolom pada tampilan kartu. */
  function rolesFor(table, labels) {
    const kind = table.dataset.m;
    const n = labels.length;
    const roles = labels.map(() => 'f');
    const set = (i, r) => { if (i >= 0 && i < n) roles[i] = r; };
    const range = (a, b, r) => { for (let i = a; i < b; i++) set(i, r); };
    switch (kind) {
      case 'leger': // No, NIS, NISN, Nama, JK, ...mapel, Jumlah, Rata, Rank
        set(0, 'hide'); set(1, 'x'); set(2, 'f'); set(3, 'title'); set(4, 'x');
        range(5, n - 3, 'x'); set(n - 1, 'rank');
        break;
      case 'semua': // Rank, NISN, Nama, Kelas, #Sem, ...sem, Total, Rata
        set(0, 'rank'); set(1, 'x'); set(2, 'title'); set(3, 'wide'); set(4, 'x');
        range(5, n - 2, 'x');
        break;
      case 'ijazah': // #, NISN, Nama, Kelas, ...mapel, Rata
        set(0, 'rank'); set(2, 'title'); set(3, 'hide');
        range(4, n - 1, 'x');
        break;
      case 'ijazah-detail':
        set(0, 'rank'); set(1, 'title'); set(n - 1, 'wide');
        break;
      case 'ujian': // No, NIS, NISN, Nama, JK, Nilai, Catatan
        set(0, 'rank'); set(3, 'title'); set(5, 'input'); set(6, 'input2');
        break;
      default: {
        const t = Number(table.dataset.mTitle || 1);
        set(0, 'hide'); set(t, 'title');
        labels.forEach((l, i) => { if (l === 'Aksi') set(i, 'act'); });
      }
    }
    return roles;
  }

  function decorate(table) {
    if (table.dataset.mReady) return;
    table.dataset.mReady = '1';
    const ths = [...(table.tHead?.rows[0]?.cells || [])];
    const labels = ths.map(headerLabel);
    const roles = rolesFor(table, labels);
    const extra = roles.filter((r) => r === 'x').length;
    const hasRank = roles.includes('rank');
    const sortable = ths.some((th) => th.querySelector('.sort-btn'));
    table.classList.add('m-cards');
    if (hasRank) table.classList.add('m-has-rank');
    if (sortable) table.classList.add('m-sortable');
    ths.forEach((th, i) => {
      const btn = th.querySelector('.sort-btn');
      if (!btn) return;
      th.classList.add('m-sort');
      if (btn.classList.contains('active')) th.classList.add('m-sorted');
      if (labels[i] === '#') th.dataset.mLabel = 'Rank';
    });
    if (sortable) {
      // Kolom ringkasan didahulukan pada deretan urutan di HP.
      roles.forEach((r, i) => { if (r !== 'x') ths[i].classList.add('m-first'); });
    }

    const kind = table.dataset.m;
    const moreText = kind === 'semua' ? 'Nilai per semester' : 'Nilai per mapel';
    const apply = (row, isFoot) => {
      const cells = [...row.cells];
      if (cells.length === 1 && cells[0].colSpan > 1) {
        row.classList.add('m-empty');
        return;
      }
      let col = 0;
      cells.forEach((td) => {
        let role = roles[col] || 'f';
        let label = labels[col] || '';
        if (isFoot) {
          if (td.colSpan > 1) role = 'title';
          else if (!td.textContent.trim()) role = 'hide';
          else role = 'f';
        } else if (kind === 'ijazah-detail' && role === 'wide' && !td.querySelector('.ket-warn')) {
          role = 'hide';
        } else if (role === 'act' && !td.querySelector('button, a')) {
          role = 'hide';
        }
        td.dataset.r = role;
        if (role !== 'title' && role !== 'rank' && role !== 'act' && role !== 'hide') td.dataset.l = label;
        col += td.colSpan;
      });
      if (extra && !isFoot) {
        const td = document.createElement('td');
        td.className = 'm-more';
        td.dataset.r = 'more';
        td.innerHTML = `<button type="button" data-m-more aria-expanded="false">${moreText}</button>`;
        row.appendChild(td);
      }
    };
    [...(table.tBodies[0]?.rows || [])].forEach((row) => apply(row, false));
    [...(table.tFoot?.rows || [])].forEach((row) => apply(row, true));
  }

  function addSwitch(table) {
    const wrap = table.closest('.table-wrap');
    if (!wrap || !SWITCHABLE.has(table.dataset.m) || wrap.previousElementSibling?.classList.contains('m-switch')) return;
    const bar = document.createElement('div');
    bar.className = 'm-switch';
    bar.innerHTML = '<span>Tampilan</span><div class="seg" role="group" aria-label="Tampilan data">'
      + '<button type="button" data-m-view="kartu">Kartu</button><button type="button" data-m-view="tabel">Tabel</button></div>';
    wrap.before(bar);
  }

  function sync() {
    view.classList.toggle('m-table', mode === 'tabel');
    if (!mq.matches) return;
    view.querySelectorAll('table[data-m]').forEach((table, i) => {
      const fresh = !table.dataset.mReady;
      addSwitch(table);
      decorate(table);
      if (fresh && sortScroll[i]) {
        const tr = table.tHead?.rows[0];
        if (tr) tr.scrollLeft = sortScroll[i];
      }
    });
    view.querySelectorAll('[data-m-view]').forEach((b) => {
      const on = b.dataset.mView === mode;
      b.classList.toggle('on', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  }

  view.addEventListener('click', (e) => {
    const sw = e.target.closest('[data-m-view]');
    if (sw) {
      const top = sw.getBoundingClientRect().top;
      mode = sw.dataset.mView;
      try { localStorage.setItem(STORE, mode); } catch (_) { /* abaikan */ }
      sync();
      window.scrollBy(0, sw.getBoundingClientRect().top - top);
      return;
    }
    const more = e.target.closest('[data-m-more]');
    if (more) {
      const open = more.closest('tr').classList.toggle('m-open');
      more.setAttribute('aria-expanded', open ? 'true' : 'false');
      return;
    }
    const th = e.target.closest('th.m-sort');
    if (th && mq.matches) {
      const tables = [...view.querySelectorAll('table[data-m]')];
      sortScroll.length = 0;
      tables.forEach((t, i) => { sortScroll[i] = t.tHead?.rows[0]?.scrollLeft || 0; });
      if (!e.target.closest('.sort-btn')) th.querySelector('.sort-btn')?.click();
    }
  });

  new MutationObserver(sync).observe(view, { childList: true });
  mq.addEventListener('change', sync);
  sync();
})();
