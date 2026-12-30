/* Sesuaikan lembar A4 dengan lebar layar HP. Hasil cetak tidak terpengaruh. */
(() => {
  const sheets = [...document.querySelectorAll('.sheet, .sheet-peringkat')];
  const bar = document.querySelector('.toolbar');
  if (!sheets.length || !bar) return;
  let fit = true;
  const btn = document.createElement('button');
  btn.type = 'button';
  bar.insertBefore(btn, bar.querySelector('.primary'));

  const apply = () => {
    const narrow = window.innerWidth <= 900;
    btn.style.display = narrow ? '' : 'none';
    btn.textContent = fit ? 'Perbesar' : 'Pas layar';
    document.body.classList.toggle('pv-fit', narrow);
    sheets.forEach((s) => {
      s.style.removeProperty('--pv-zoom');
      if (!narrow || !fit) return;
      const avail = document.documentElement.clientWidth - 16;
      const w = s.offsetWidth;
      if (w > avail) s.style.setProperty('--pv-zoom', String(avail / w));
    });
  };
  btn.addEventListener('click', () => { fit = !fit; apply(); });
  window.addEventListener('resize', apply);
  apply();
})();
