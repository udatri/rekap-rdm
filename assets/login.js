(() => {
  const userEl = document.getElementById('username');
  const passEl = document.getElementById('password');
  const toggle = document.getElementById('pwToggle');
  toggle?.addEventListener('click', () => {
    const show = passEl.type === 'password';
    passEl.type = show ? 'text' : 'password';
    toggle.textContent = show ? 'Tutup' : 'Lihat';
  });
  document.querySelectorAll('.js-pick-school').forEach((btn) => {
    btn.addEventListener('click', () => {
      const user = btn.getAttribute('data-username') || '';
      if (user) userEl.value = user;
      (user ? passEl : userEl).focus();
    });
  });

  // Di layar sempit, statistik diletakkan di bawah formulir agar login langsung terlihat.
  const usage = document.querySelector('.login-usage');
  const art = document.querySelector('.login-art');
  const credit = document.querySelector('.login-credit');
  const mq = window.matchMedia('(max-width: 900px)');
  const place = () => {
    if (mq.matches) credit.before(usage);
    else art.insertBefore(usage, art.querySelector('.login-wave'));
  };
  mq.addEventListener('change', place);
  place();
})();
