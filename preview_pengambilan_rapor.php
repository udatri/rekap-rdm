<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';
require_once __DIR__ . '/lib/RekapService.php';
require_once __DIR__ . '/lib/Config.php';

Auth::guardPage();

/**
 * Preview / cetak daftar pengambilan rapor per kelas.
 * Kolom orang tua/wali dikosongkan untuk diisi tangan.
 * Tanda tangan bernomor selang-seling (ganjil kiri, genap kanan) agar ada ruang tanda tangan.
 * Query: tahun_ajaran, semester_ke, kelas, print=1
 */
try {
    $tahun = trim((string) ($_GET['tahun_ajaran'] ?? ''));
    $semesterKe = trim((string) ($_GET['semester_ke'] ?? ''));
    $kelas = trim((string) ($_GET['kelas'] ?? ''));
    if ($semesterKe === '' || $kelas === '' || str_starts_with($kelas, 'tingkat:')) {
        throw new InvalidArgumentException('Pilih semester dan kelas terlebih dahulu.');
    }

    $service = new RekapService();
    $data = $service->ensureData(false);
    $rekap = $service->rekapPerSemester($data, [
        'tahun_ajaran' => $tahun,
        'semester_ke' => $semesterKe,
        'kelas' => $kelas,
    ]);

    $group = null;
    foreach ($rekap['groups'] ?? [] as $g) {
        if ((string) ($g['semester_ke'] ?? '') !== $semesterKe) {
            continue;
        }
        if (trim((string) ($g['kelas'] ?? '')) !== $kelas) {
            continue;
        }
        if ($tahun !== '' && (string) ($g['tahun_ajaran'] ?? '') !== $tahun) {
            continue;
        }
        $group = $g;
        break;
    }
    if ($group === null) {
        throw new InvalidArgumentException('Data kelas tidak ditemukan untuk filter yang dipilih.');
    }

    $sekolah = $service->sekolahAktif();
    $siswa = is_array($group['siswa'] ?? null) ? $group['siswa'] : [];
    usort($siswa, static fn ($a, $b) => strcasecmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? '')));

    $madrasah = trim((string) ($sekolah['nama'] ?? ''));
    if ($madrasah === '') {
        $madrasah = (string) ($data['madrasah'] ?? Config::get('madrasah', 'MAN 4 Sleman'));
    }
    $logoUrl = (string) ($sekolah['logo_url'] ?? '');
    $dinasKop = trim((string) ($sekolah['dinas'] ?? ''));
    $alamatKop = trim((string) ($sekolah['alamat'] ?? ''));
    if ($alamatKop === '') {
        $alamatKop = trim((string) ($sekolah['keterangan'] ?? ''));
    }
    $autoPrint = isset($_GET['print']) && $_GET['print'] === '1';
    $esc = static fn (string $t): string => htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $waliKey = 'rdm_wali_kelas:' . $tahun . '|' . $semesterKe . '|' . $kelas;
    $pages = array_chunk($siswa, 36);
    if ($pages === []) {
        $pages = [[]];
    }
    foreach ($pages as &$pageRows) {
        while (count($pageRows) < 36) {
            $pageRows[] = null;
        }
    }
    unset($pageRows);
} catch (Throwable $e) {
    http_response_code($e instanceof InvalidArgumentException ? 400 : 500);
    echo '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>Error</title>'
        . '<body style="font-family:sans-serif;padding:2rem">'
        . '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p><a href="javascript:history.back()">Kembali</a></p></body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pengambilan Rapor — <?= $esc($kelas) ?> SEM <?= $esc($semesterKe) ?></title>
  <style>
    :root { --ink: #1a1a1a; --line: #222; }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      background: #e8e4dc;
      color: var(--ink);
      font-family: "Times New Roman", Times, serif;
      font-size: 11pt;
      line-height: 1.2;
    }
    .toolbar {
      position: sticky;
      top: 0;
      z-index: 10;
      display: flex;
      gap: 0.5rem;
      justify-content: flex-end;
      padding: 0.65rem 1rem;
      background: #2c2118;
    }
    .toolbar a, .toolbar button {
      font-family: system-ui, sans-serif;
      font-size: 0.85rem;
      border: 0;
      border-radius: 6px;
      padding: 0.45rem 0.85rem;
      cursor: pointer;
      text-decoration: none;
      color: #2c2118;
      background: #f3e4d2;
    }
    .toolbar button.primary { background: #c9a227; color: #1a1208; font-weight: 600; }
    .hint {
      margin-right: auto;
      font-family: system-ui, sans-serif;
      font-size: 0.8rem;
      color: #f3e4d2;
    }
    .sheet {
      width: 210mm;
      height: 297mm;
      max-width: calc(100% - 1.5rem);
      margin: 1rem auto 2rem;
      background: #fff;
      padding: 10mm;
      box-shadow: 0 8px 28px rgba(0,0,0,.12);
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }
    .kop {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 2.5mm;
      margin: 0 0 1.2mm;
      padding-bottom: 1mm;
      border-bottom: 1.6px solid #222;
      text-align: center;
      flex: 0 0 auto;
    }
    .kop .logo { width: 12mm; height: 12mm; object-fit: contain; flex-shrink: 0; }
    .kop-dinas { font-size: 8pt; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; line-height: 1.05; }
    .kop-nama { font-size: 11pt; font-weight: 700; letter-spacing: 0.02em; line-height: 1.05; }
    .kop-ket { font-size: 7.5pt; line-height: 1.05; }
    h1 {
      margin: 0.6mm 0 0;
      text-align: center;
      font-size: 12pt;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      line-height: 1.1;
      flex: 0 0 auto;
    }
    .sub {
      margin: 0 0 1.4mm;
      text-align: center;
      font-size: 9pt;
      line-height: 1.15;
      flex: 0 0 auto;
    }
    table.ambil {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
    }
    table.ambil th, table.ambil td {
      border: 1px solid var(--line);
      padding: 0 1mm;
      vertical-align: middle;
    }
    table.ambil thead th {
      text-align: center;
      font-weight: 700;
      text-transform: uppercase;
      background: #f7f7f7;
      font-size: 8.5pt;
      height: 6.2mm;
      padding: 0 1mm;
      line-height: 1.1;
    }
    table.ambil col.no { width: 9mm; }
    table.ambil col.nama { width: 40%; }
    table.ambil col.wali { width: 28%; }
    table.ambil col.tt { width: 14%; }
    td.no {
      text-align: center;
      font-size: 8pt;
      font-weight: 400;
    }
    td.nama, td.wali, td.no {
      height: 5.85mm;
      padding: 0 1mm;
      font-size: 8pt;
      line-height: 1.05;
      white-space: nowrap;
      overflow: hidden;
    }
    td.nama {
      font-weight: 400;
      text-transform: uppercase;
    }
    td.tt {
      position: relative;
      font-weight: 400;
      padding: 0;
    }
    td.tt .no {
      position: absolute;
      line-height: 1;
    }
    td.tt-odd .no { top: 0.5mm; left: 1.2mm; font-size: 8pt; }
    td.tt-even .no { right: 1.2mm; bottom: 0.5mm; font-size: 8pt; }
    tr.solo td.nama, tr.solo td.wali, tr.solo td.no { height: 11.7mm; }
    .ttd {
      margin-top: auto;
      display: flex;
      justify-content: flex-end;
      flex: 0 0 auto;
      padding-top: 2mm;
    }
    .ttd-box {
      width: 72mm;
      text-align: center;
      font-size: 10pt;
    }
    .ttd-box p { margin: 0; }
    .ttd-space { height: 12mm; }
    .ttd-line {
      display: flex;
      align-items: baseline;
      gap: 1.5mm;
      margin: 0.3mm 0;
      text-align: left;
    }
    .ttd-line span { width: 11mm; flex: 0 0 auto; }
    .ttd-line input {
      flex: 1;
      min-width: 0;
      width: 100%;
      font: inherit;
      font-weight: 400;
      color: inherit;
      text-align: left;
      border: 0;
      border-bottom: 1px dotted #444;
      background: transparent;
      padding: 0;
    }
    .ttd-line input:focus { outline: none; border-bottom-color: #111; background: #fffdf6; }
    @media print {
      body { background: #fff; }
      .toolbar { display: none !important; }
      .sheet {
        width: 210mm;
        height: 297mm;
        max-width: none;
        margin: 0;
        box-shadow: none;
        overflow: hidden;
        break-after: page;
        page-break-after: always;
      }
      .sheet:last-of-type {
        break-after: auto;
        page-break-after: auto;
      }
      .ttd-line input {
        background: transparent !important;
        border-bottom: 1px solid #000 !important;
      }
      @page { size: A4 portrait; margin: 0; }
    }
  </style>
  <meta name="theme-color" content="#3b4fe0">
  <link rel="stylesheet" href="assets/preview.css?v=<?= filemtime(__DIR__ . '/assets/preview.css') ?>" media="screen">
</head>
<body data-wali-key="<?= $esc($waliKey) ?>">
  <div class="toolbar">
    <span class="hint">Satu halaman A4 memuat 36 siswa. Nama dan NIP wali kelas bisa diisi di lembar ini.</span>
    <a href="javascript:history.back()">Kembali</a>
    <button type="button" class="primary" onclick="window.print()">Cetak / PDF</button>
  </div>

  <?php $nomorAwal = 0; ?>
  <?php foreach ($pages as $chunk): ?>
  <div class="sheet">
    <div class="kop">
      <?php if ($logoUrl !== ''): ?>
        <img class="logo" src="<?= $esc($logoUrl) ?>" alt="Logo">
      <?php endif; ?>
      <div>
        <?php if ($dinasKop !== ''): ?>
          <div class="kop-dinas"><?= $esc(strtoupper($dinasKop)) ?></div>
        <?php endif; ?>
        <div class="kop-nama"><?= $esc(strtoupper($madrasah)) ?></div>
        <?php if ($alamatKop !== ''): ?>
          <div class="kop-ket"><?= $esc($alamatKop) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <h1>Daftar Pengambilan Rapor</h1>
    <p class="sub">
      Kelas <?= $esc($kelas) ?>
      · SEM <?= $esc($semesterKe) ?> <?= $esc((string) ($group['semester'] ?? '')) ?>
      · <?= $esc((string) ($group['tahun_ajaran'] ?? $tahun)) ?>
    </p>

    <table class="ambil">
      <colgroup>
        <col class="no">
        <col class="nama">
        <col class="wali">
        <col class="tt">
        <col class="tt">
      </colgroup>
      <thead>
        <tr>
          <th>No</th>
          <th>Nama Peserta Didik</th>
          <th>Nama Orang Tua/Wali</th>
          <th colspan="2">Tanda Tangan</th>
        </tr>
      </thead>
      <tbody>
        <?php
        for ($i = 0; $i < 36; $i += 2):
            $left = $chunk[$i] ?? null;
            $right = $chunk[$i + 1] ?? null;
            $nLeft = $nomorAwal + $i + 1;
            $nRight = $nomorAwal + $i + 2;
            $namaLeft = is_array($left) ? (string) ($left['nama'] ?? '') : '';
            $namaRight = is_array($right) ? (string) ($right['nama'] ?? '') : '';
        ?>
        <tr>
          <td class="no"><?= $nLeft ?></td>
          <td class="nama"><?= $esc($namaLeft) ?></td>
          <td class="wali"></td>
          <td class="tt tt-odd" rowspan="2"><span class="no"><?= $nLeft ?></span></td>
          <td class="tt tt-even" rowspan="2"><span class="no"><?= $nRight ?></span></td>
        </tr>
        <tr>
          <td class="no"><?= $nRight ?></td>
          <td class="nama"><?= $esc($namaRight) ?></td>
          <td class="wali"></td>
        </tr>
        <?php
        endfor;
        $nomorAwal += 36;
        ?>
      </tbody>
    </table>

    <div class="ttd">
      <div class="ttd-box">
        <p>Wali Kelas,</p>
        <div class="ttd-space"></div>
        <label class="ttd-line"><span>Nama</span><input type="text" data-wali="nama" aria-label="Nama wali kelas" autocomplete="off"></label>
        <label class="ttd-line"><span>NIP</span><input type="text" data-wali="nip" aria-label="NIP wali kelas" autocomplete="off"></label>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <script>
    (function () {
      const key = document.body.dataset.waliKey || '';
      const fields = Array.from(document.querySelectorAll('[data-wali]'));
      const read = () => {
        try { return JSON.parse(localStorage.getItem(key) || '{}') || {}; }
        catch (e) { return {}; }
      };
      const writeAll = (nama, nip) => {
        fields.forEach((el) => {
          el.value = el.dataset.wali === 'nip' ? nip : nama;
        });
      };
      const saved = read();
      writeAll(String(saved.nama || ''), String(saved.nip || ''));
      fields.forEach((el) => {
        el.addEventListener('input', () => {
          const namaEl = document.querySelector('[data-wali="nama"]');
          const nipEl = document.querySelector('[data-wali="nip"]');
          const nextNama = el.dataset.wali === 'nama' ? el.value : (namaEl ? namaEl.value : '');
          const nextNip = el.dataset.wali === 'nip' ? el.value : (nipEl ? nipEl.value : '');
          fields.forEach((other) => {
            if (other === el) return;
            other.value = other.dataset.wali === 'nip' ? nextNip : nextNama;
          });
          try { localStorage.setItem(key, JSON.stringify({ nama: nextNama, nip: nextNip })); }
          catch (e) {}
        });
      });
    })();
  </script>
  <?php if ($autoPrint): ?>
  <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
  <?php endif; ?>
<script src="assets/preview.js?v=<?= filemtime(__DIR__ . '/assets/preview.js') ?>"></script>
</body>
</html>
