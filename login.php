<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';
require_once __DIR__ . '/lib/Security.php';
require_once __DIR__ . '/lib/Config.php';
require_once __DIR__ . '/lib/SekolahStore.php';

Auth::startSession();
Security::sendHeaders(false);

if (Auth::check()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((string) ($_POST['username'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    try {
        Auth::login($user, $pass);
        $next = (string) ($_POST['next'] ?? $_GET['next'] ?? 'index.php');
        if ($next === '' || !preg_match('#^[a-zA-Z0-9_./?-]+$#', $next) || str_contains($next, '..')) {
            $next = 'index.php';
        }
        header('Location: ' . $next);
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$store = new SekolahStore();
$sekolah = 'Rekap RDM';
$available = [];
$usage = [
    'total_slots' => 0,
    'pernah' => 0,
    'sedang_pakai' => 0,
    'siap' => 0,
    'history' => [],
];
try {
    // Branding login = Sekolah 1 (utama), bukan sekolah sesi terakhir
    $utama = $store->get('SCH01') ?? $store->active();
    $sekolah = (string) (($utama['nama'] ?? '') !== '' ? $utama['nama'] : $sekolah);
    $available = $store->availableForLogin(5);
    $usage = $store->usageStats();
} catch (Throwable) {
}

$next = (string) ($_GET['next'] ?? 'index.php');
$esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$v = static fn (string $f): string => $f . '?v=' . filemtime(__DIR__ . '/' . $f);
$fmtAt = static function (string $iso): string {
    $t = $iso !== '' ? strtotime($iso) : false;
    return $t ? date('d/m/Y', $t) : '—';
};
$historyPreview = array_slice($usage['history'] ?? [], 0, 5);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <meta name="theme-color" content="#7a4a2a" />
  <title>Login — <?= $esc($sekolah) ?></title>
  <link rel="stylesheet" href="<?= $v('assets/style.css') ?>" />
</head>
<body class="login-page">
  <main class="login">
    <section class="login-art">
      <div class="brand">
        <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21V5"/><path d="M8 13l3-3 2.5 2L16 8.5"/></svg></span>
        <div class="brand-text"><strong>Rekap RDM</strong><small><?= $esc($sekolah) ?></small></div>
      </div>
      <div class="login-copy">
        <h1>Rekap nilai rapor dalam satu dasbor.</h1>
        <p>Nilai per semester, peringkat siswa, dan nilai ijazah langsung dari leger RDM.</p>
      </div>
      <div class="login-usage">
        <h2>Statistik pemakaian</h2>
        <div class="login-usage-stats">
          <span><strong><?= (int) ($usage['pernah'] ?? 0) ?></strong>pernah memakai</span>
          <span><strong><?= (int) ($usage['sedang_pakai'] ?? 0) ?></strong>sedang dipakai</span>
          <span><strong><?= (int) ($usage['siap'] ?? 0) ?></strong>siap dipakai</span>
        </div>
        <?php if ($historyPreview !== []): ?>
          <ul class="login-usage-history">
            <?php foreach ($historyPreview as $h): ?>
              <li>
                <span><?= $esc((string) ($h['nama'] ?? $h['id'] ?? '')) ?></span>
                <span class="meta"><?= $esc($fmtAt((string) ($h['last_at'] ?? ''))) ?><?php if ((int) ($h['times'] ?? 1) > 1): ?> · <?= (int) $h['times'] ?>×<?php endif; ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p>Belum ada sekolah (selain Sekolah 1) yang tercatat memakai aplikasi.</p>
        <?php endif; ?>
      </div>
      <svg class="login-wave" viewBox="0 0 400 120" fill="none" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 95 C60 80 80 30 140 45 S230 100 280 55 360 20 400 12 V120 H0z" fill="rgba(255,255,255,.12)"/>
        <path d="M0 95 C60 80 80 30 140 45 S230 100 280 55 360 20 400 12" stroke="#fff" stroke-width="3" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
        <path d="M0 110 C70 100 110 70 170 80 S270 70 320 80 370 50 400 45" stroke="rgba(255,255,255,.5)" stroke-width="2" stroke-dasharray="6 6" vector-effect="non-scaling-stroke"/>
      </svg>
    </section>

    <section class="login-form-wrap">
      <form class="login-form" method="post" id="loginForm">
        <h2>Selamat datang</h2>
        <p class="sub">Masuk dengan akun yang diberikan administrator.</p>
        <?php if ($error !== ''): ?>
          <div class="login-error" role="alert"><?= $esc($error) ?></div>
        <?php endif; ?>
        <input type="hidden" name="next" value="<?= $esc($next) ?>" />
        <label class="flabel">Username
          <input class="field" type="text" name="username" id="username" required autofocus maxlength="40" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Masukkan username" value="<?= $esc((string) ($_POST['username'] ?? '')) ?>" />
        </label>
        <div class="flabel"><label for="password">Password</label>
          <span class="pw"><input class="field" type="password" name="password" id="password" required maxlength="100" autocomplete="current-password" placeholder="Masukkan password" />
          <button type="button" id="pwToggle" aria-label="Tampilkan atau sembunyikan password">Lihat</button></span>
        </div>
        <button type="submit" class="btn primary">Masuk</button>
      </form>

      <?php if ($available !== []): ?>
        <?php
          $nAvail = count($available);
          $judulAvail = $nAvail === 1
            ? '1 sekolah siap dipakai'
            : ($nAvail . ' sekolah siap dipakai');
        ?>
        <div class="login-recent">
          <h2><?= $esc($judulAvail) ?></h2>
          <p>Pilih sekolah yang belum terpakai, lalu masuk dengan akun di samping dan password <code>Admin123</code>. Setelah dipakai, data Excel &amp; nama otomatis reset dalam 7 hari (kecuali Sekolah 1). Sekolah terpakai tetap bisa login manual.</p>
          <ul class="login-recent-list">
            <?php foreach ($available as $r): ?>
              <li>
                <button type="button" class="js-pick-school" data-username="<?= $esc((string) ($r['admin_username'] ?? '')) ?>" title="Isi username admin sekolah ini">
                  <span>
                    <span class="nama"><?= $esc((string) ($r['nama'] ?? '')) ?></span>
                    <span class="meta"><?= $esc((string) ($r['id'] ?? '')) ?></span>
                  </span>
                  <?php if (($r['admin_username'] ?? '') !== ''): ?>
                    <span class="akun"><?= $esc((string) $r['admin_username']) ?></span>
                  <?php endif; ?>
                </button>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php else: ?>
        <div class="login-recent">
          <h2>Sekolah siap dipakai</h2>
          <p>Semua slot (selain Sekolah 1) sudah terpakai. Sekolah terpakai tetap bisa dimasuki dengan username <code>adminN</code> dan password-nya.</p>
        </div>
      <?php endif; ?>
      <p class="login-credit">Aplikasi ini dibuat oleh <strong>DIAL</strong></p>
    </section>
  </main>
  <script src="<?= $v('assets/login.js') ?>" defer></script>
</body>
</html>
