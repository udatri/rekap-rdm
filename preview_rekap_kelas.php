<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';
require_once __DIR__ . '/lib/RekapService.php';
require_once __DIR__ . '/lib/Config.php';

Auth::guardPage();

/**
 * Preview / cetak rekap nilai satu kelas pada satu semester, plus daftar rangking.
 * Query: tahun_ajaran, semester_ke, kelas, print=1 untuk auto-print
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
    $cetak = $service->sekolahStore()->blokCetak($sekolah);
    $kktp = $rekap['kktp'] ?? $service->getKktp($data);
    $kktpMap = [];
    foreach ($kktp['tingkat'] ?? [] as $t) {
        $kode = strtoupper((string) ($t['kode'] ?? ''));
        if ($kode !== '' && isset($t['nilai']) && is_numeric($t['nilai'])) {
            $kktpMap[$kode] = (float) $t['nilai'];
        }
    }
    $tingkat = RekapService::kelasTingkat($kelas) ?? '';
    $kktpNilai = ($tingkat !== '' && isset($kktpMap[$tingkat])) ? $kktpMap[$tingkat] : null;

    $subjects = array_values($group['subjects'] ?? []);
    $siswa = $group['siswa'] ?? [];
    usort($siswa, static function ($a, $b) {
        return strcasecmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? ''));
    });

    $sumSub = [];
    $nSub = [];
    foreach ($siswa as $s) {
        $scores = is_array($s['scores'] ?? null) ? $s['scores'] : [];
        foreach ($subjects as $sub) {
            $v = $scores[$sub] ?? null;
            if ($v !== null && is_numeric($v) && (float) $v > 0) {
                $sumSub[$sub] = ($sumSub[$sub] ?? 0) + (float) $v;
                $nSub[$sub] = ($nSub[$sub] ?? 0) + 1;
            }
        }
    }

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
    $ringkasan = is_array($group['ringkasan'] ?? null) ? $group['ringkasan'] : [];
    $subCount = count($subjects);
    $legerFont = $subCount > 18 ? '7pt' : ($subCount > 12 ? '7.5pt' : '8.5pt');

    $esc = static fn (string $t): string => htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $fmt0 = static function ($v): string {
        if ($v === null || $v === '' || !is_numeric($v)) {
            return '—';
        }
        return number_format((float) round((float) $v), 0, ',', '.');
    };
    $fmt1 = static function ($v): string {
        if ($v === null || $v === '' || !is_numeric($v)) {
            return '—';
        }
        return number_format((float) round((float) $v, 1), 1, ',', '.');
    };
    $scoreClass = static function ($v) use ($kktpNilai): string {
        if ($v === null || $v === '' || !is_numeric($v) || $kktpNilai === null) {
            return '';
        }
        return ((float) round((float) $v) < $kktpNilai) ? ' bawah' : '';
    };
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
  <title>Rekap Nilai Kelas <?= $esc($kelas) ?> — SEM <?= $esc($semesterKe) ?></title>
  <style>
    :root { --ink: #1a1a1a; --line: #222; --muted: #555; }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      background: #e8e4dc;
      color: var(--ink);
      font-family: "Times New Roman", Times, serif;
      font-size: 11pt;
      line-height: 1.25;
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
      color: #fff;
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
    .sheet {
      background: #fff;
      margin: 1rem auto 2rem;
      box-shadow: 0 8px 28px rgba(0,0,0,.12);
    }
    .sheet-leger {
      width: 297mm;
      max-width: calc(100% - 1.5rem);
      padding: 10mm 8mm 12mm;
      page: leger;
      overflow: auto;
    }
    .sheet-rank {
      width: 210mm;
      height: 297mm;
      max-width: calc(100% - 1.5rem);
      padding: 10mm;
      page: rank;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }
    .sheet-rank .kop {
      gap: 2mm;
      margin-bottom: 1mm;
      padding-bottom: 1mm;
      flex: 0 0 auto;
    }
    .sheet-rank .kop .logo { width: 12mm; height: 12mm; }
    .sheet-rank .kop-dinas { font-size: 8pt; line-height: 1.05; }
    .sheet-rank .kop-nama { font-size: 11pt; line-height: 1.05; }
    .sheet-rank .kop-ket { font-size: 7.5pt; line-height: 1.05; }
    .sheet-rank h1 {
      margin: 0.4mm 0 1mm;
      font-size: 12pt;
      line-height: 1.1;
      flex: 0 0 auto;
    }
    .sheet-rank .meta {
      margin: 0 0 1.2mm;
      font-size: 9pt;
      flex: 0 0 auto;
    }
    .sheet-rank .meta td { padding: 0 0.3rem 0 0; line-height: 1.15; }
    .sheet-rank table.rank {
      margin: 0;
      font-size: 8.5pt;
      flex: 0 0 auto;
    }
    .sheet-rank table.rank th,
    .sheet-rank table.rank td {
      height: 5.5mm;
      padding: 0 0.8mm;
      font-size: 8.5pt;
      line-height: 1;
      white-space: nowrap;
      overflow: hidden;
    }
    .sheet-rank table.rank thead th { height: 6mm; }
    .sheet-rank .rank-foot {
      margin-top: auto;
      flex: 0 0 auto;
    }
    .sheet-rank .note { margin: 1mm 0 0; }
    .sheet-rank .ttd { margin-top: 1.5mm; }
    .sheet-rank .ttd-space { height: 12mm; }
    .sheet-rank .ttd-box { font-size: 10pt; }
    h1 {
      margin: 0.15rem 0 0.35rem;
      text-align: center;
      font-size: 14pt;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }
    .sheet-rank h1 { font-size: 12pt; margin: 0.4mm 0 1mm; }
    .kop {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.75rem;
      margin-bottom: 0.45rem;
      padding-bottom: 0.4rem;
      border-bottom: 2.5px solid #222;
      text-align: center;
    }
    .kop .logo { width: 54px; height: 54px; object-fit: contain; flex-shrink: 0; }
    .kop-dinas { font-size: 9pt; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; }
    .kop-nama { font-size: 13pt; font-weight: 700; letter-spacing: 0.03em; }
    .kop-ket { font-size: 8.5pt; color: #444; }
    .meta {
      width: 100%;
      border-collapse: collapse;
      margin: 0 0 0.45rem;
      font-size: 10pt;
    }
    .meta td { padding: 0.05rem 0.35rem 0.05rem 0; vertical-align: top; }
    .meta .lab { width: 6.2rem; white-space: nowrap; }
    .meta .sep { width: 0.6rem; }
    table.leger, table.rank {
      width: 100%;
      border-collapse: collapse;
      font-size: <?= $esc($legerFont) ?>;
    }
    table.rank { font-size: 11pt; margin-top: 0.4rem; }
    table.leger th, table.leger td,
    table.rank th, table.rank td {
      border: 1px solid var(--line);
      padding: 0.12rem 0.18rem;
      vertical-align: middle;
    }
    table.leger thead th, table.rank thead th {
      text-align: center;
      font-weight: 700;
      background: #f4f4f4;
    }
    table.leger td.num, table.rank td.num, table.leger th.num { text-align: center; }
    table.leger td.nilai {
      font-size: 1.3em;
      line-height: 1;
    }
    table.leger td.nama { text-align: left; white-space: nowrap; }
    table.leger td.nama .nisn { display: block; font-size: 0.85em; color: #444; font-weight: 400; }
    table.leger thead th.sub {
      font-size: 7.5pt;
      font-weight: 700;
      white-space: nowrap;
      padding: 0.28rem 0.2rem;
    }
    table.leger tbody tr:nth-child(even) td { background: #fafafa; }
    table.leger tr.avg td, table.rank tr.avg td { font-weight: 700; background: #eee; }
    table.leger .bawah, table.rank .bawah { color: #c62828; font-weight: 700; }
    table.rank td.nama { text-align: left; }
    table.rank tr.top td { font-weight: 700; }
    .note { margin: 0.45rem 0 0; font-size: 8pt; color: var(--muted); }
    .ttd {
      display: flex;
      margin-top: 8mm;
      page-break-inside: avoid;
      break-inside: avoid;
    }
    .ttd-spacer { flex: 1; }
    .ttd-box { width: 78mm; text-align: center; font-size: 10pt; }
    .ttd-box p { margin: 0.08rem 0; }
    .ttd-space { height: 16mm; }
    @media print {
      body { background: #fff; }
      .toolbar { display: none !important; }
      .sheet {
        width: auto;
        max-width: none;
        margin: 0;
        box-shadow: none;
      }
      .sheet-leger { padding: 0; }
      .sheet-rank {
        width: 210mm;
        height: 297mm;
        max-width: none;
        margin: 0;
        padding: 10mm;
        overflow: hidden;
        page-break-before: always;
        break-before: page;
        page-break-after: auto;
        break-after: auto;
      }
      table.leger thead { display: table-header-group; }
      table.leger tr, table.rank tr { break-inside: avoid; page-break-inside: avoid; }
      .kop-ket, .note, td.nama .nisn { color: #000 !important; }
      @page leger { size: A4 landscape; margin: 8mm; }
      @page rank { size: A4 portrait; margin: 0; }
    }
  </style>
  <meta name="theme-color" content="#3b4fe0">
  <link rel="stylesheet" href="assets/preview.css?v=<?= filemtime(__DIR__ . '/assets/preview.css') ?>" media="screen">
</head>
<body>
  <div class="toolbar">
    <a href="javascript:history.back()">Kembali</a>
    <button type="button" class="primary" onclick="window.print()">Cetak / PDF</button>
  </div>

  <div class="sheet sheet-leger">
    <?php
      $kop = static function () use ($esc, $logoUrl, $dinasKop, $madrasah, $alamatKop, $sekolah): void {
          echo '<div class="kop">';
          if ($logoUrl !== '') {
              echo '<img class="logo" src="' . $esc($logoUrl) . '" alt="Logo">';
          }
          echo '<div class="kop-text">';
          if ($dinasKop !== '') {
              echo '<div class="kop-dinas">' . $esc(strtoupper($dinasKop)) . '</div>';
          }
          echo '<div class="kop-nama">' . $esc(strtoupper($madrasah)) . '</div>';
          if ($alamatKop !== '') {
              echo '<div class="kop-ket">' . $esc($alamatKop) . '</div>';
          }
          $ket = trim((string) ($sekolah['keterangan'] ?? ''));
          if ($ket !== '' && $alamatKop !== $ket) {
              echo '<div class="kop-ket">' . $esc($ket) . '</div>';
          }
          echo '</div></div>';
      };
      $kop();
    ?>
    <h1>Rekap Nilai per Kelas</h1>
    <table class="meta">
      <tr>
        <td class="lab">Kelas</td><td class="sep">:</td>
        <td><strong><?= $esc($kelas) ?></strong></td>
        <td class="lab">Semester</td><td class="sep">:</td>
        <td><strong>SEM <?= $esc($semesterKe) ?> · <?= $esc((string) ($group['semester'] ?? '')) ?></strong></td>
      </tr>
      <tr>
        <td class="lab">Tahun ajaran</td><td class="sep">:</td>
        <td><?= $esc((string) ($group['tahun_ajaran'] ?? $tahun)) ?></td>
        <td class="lab">Jumlah siswa</td><td class="sep">:</td>
        <td><?= $esc((string) count($siswa)) ?> · rata-rata kelas <?= $esc($fmt1($ringkasan['rata_avg'] ?? null)) ?></td>
      </tr>
    </table>

    <table class="leger">
      <thead>
        <tr>
          <th class="num">No</th>
          <th>Nama</th>
          <?php foreach ($subjects as $sub): ?>
            <th class="sub"><?= $esc((string) $sub) ?></th>
          <?php endforeach; ?>
          <th class="num">Jumlah</th>
          <th class="num">Rata</th>
          <th class="num">Rank</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($siswa as $i => $s): ?>
          <?php $scores = is_array($s['scores'] ?? null) ? $s['scores'] : []; ?>
          <tr>
            <td class="num"><?= $esc((string) ($i + 1)) ?></td>
            <td class="nama">
              <?= $esc((string) ($s['nama'] ?? '')) ?>
              <span class="nisn"><?= $esc((string) (($s['nisn'] ?? '') !== '' ? $s['nisn'] : ($s['nis'] ?? ''))) ?></span>
            </td>
            <?php foreach ($subjects as $sub): ?>
              <?php $v = $scores[$sub] ?? null; ?>
              <td class="num nilai<?= $scoreClass($v) ?>"><?= $esc($fmt0($v)) ?></td>
            <?php endforeach; ?>
            <td class="num nilai"><strong><?= $esc($fmt0($s['jumlah'] ?? null)) ?></strong></td>
            <td class="num nilai<?= $scoreClass($s['rata_rata'] ?? null) ?>"><strong><?= $esc($fmt1($s['rata_rata'] ?? null)) ?></strong></td>
            <td class="num"><strong><?= $esc((string) (int) ($s['rank'] ?? ($i + 1))) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        <tr class="avg">
          <td></td>
          <td>Rata-rata kelas</td>
          <?php foreach ($subjects as $sub): ?>
            <?php
              $avg = isset($nSub[$sub]) && $nSub[$sub] > 0 ? $sumSub[$sub] / $nSub[$sub] : null;
            ?>
            <td class="num nilai<?= $scoreClass($avg) ?>"><?= $esc($fmt0($avg)) ?></td>
          <?php endforeach; ?>
          <td class="num nilai"><?= $esc($fmt0($ringkasan['jumlah_avg'] ?? null)) ?></td>
          <td class="num nilai"><?= $esc($fmt1($ringkasan['rata_avg'] ?? null)) ?></td>
          <td></td>
        </tr>
      </tbody>
    </table>
    <p class="note">
      Urutan mengikuti abjad nama. Peringkat tetap dihitung dari jumlah nilai.
      <?php if ($kktpNilai !== null): ?>
        Angka merah = di bawah KKTP tingkat <?= $esc($tingkat) ?> (<?= $esc($fmt0($kktpNilai)) ?>).
      <?php endif; ?>
    </p>
    <div class="ttd">
      <div class="ttd-spacer"></div>
      <div class="ttd-box">
        <p><?= $esc((string) ($cetak['tempat_tanggal'] ?? '')) ?></p>
        <p>Kepala Madrasah,</p>
        <div class="ttd-space"></div>
        <p><strong><?= $esc((string) (($cetak['kepala_nama'] ?? '') !== '' ? $cetak['kepala_nama'] : '……………………………')) ?></strong></p>
        <?php if (($cetak['kepala_nip'] ?? '') !== ''): ?>
          <p>NIP. <?= $esc((string) $cetak['kepala_nip']) ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php
    $rankPages = array_chunk($siswa, 36);
    if ($rankPages === []) {
        $rankPages = [[]];
    }
    foreach ($rankPages as &$rankChunk) {
        $rankChunk = array_pad($rankChunk, 36, null);
    }
    unset($rankChunk);
    $nomorAwal = 0;
  ?>
  <?php foreach ($rankPages as $rankChunk): ?>
  <div class="sheet sheet-rank">
    <?php $kop(); ?>
    <h1>Daftar Rangking Kelas</h1>
    <table class="meta">
      <tr>
        <td class="lab">Kelas</td><td class="sep">:</td>
        <td><strong><?= $esc($kelas) ?></strong></td>
      </tr>
      <tr>
        <td class="lab">Semester</td><td class="sep">:</td>
        <td>SEM <?= $esc($semesterKe) ?> · <?= $esc((string) ($group['semester'] ?? '')) ?> · <?= $esc((string) ($group['tahun_ajaran'] ?? $tahun)) ?></td>
      </tr>
      <tr>
        <td class="lab">Jumlah siswa</td><td class="sep">:</td>
        <td><?= $esc((string) count($siswa)) ?></td>
      </tr>
    </table>
    <table class="rank">
      <thead>
        <tr>
          <th class="num">No</th>
          <th>NIS</th>
          <th>NISN</th>
          <th>Nama</th>
          <th class="num">JK</th>
          <th class="num">Jumlah</th>
          <th class="num">Rata-rata</th>
          <th class="num">Peringkat</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rankChunk as $i => $s): ?>
          <?php $no = $nomorAwal + $i + 1; ?>
          <?php if (!is_array($s)): ?>
          <tr>
            <td class="num"><?= $no ?></td>
            <td class="num"></td>
            <td class="num"></td>
            <td class="nama"></td>
            <td class="num"></td>
            <td class="num"></td>
            <td class="num"></td>
            <td class="num"></td>
          </tr>
          <?php else: ?>
          <?php $rank = (int) ($s['rank'] ?? ($i + 1)); ?>
          <tr class="<?= $rank <= 3 ? 'top' : '' ?>">
            <td class="num"><?= $no ?></td>
            <td class="num"><?= $esc((string) ($s['nis'] ?? '')) ?></td>
            <td class="num"><?= $esc((string) ($s['nisn'] ?? '')) ?></td>
            <td class="nama"><?= $esc((string) ($s['nama'] ?? '')) ?></td>
            <td class="num"><?= $esc((string) ($s['jk'] ?? '')) ?></td>
            <td class="num"><?= $esc($fmt0($s['jumlah'] ?? null)) ?></td>
            <td class="num<?= $scoreClass($s['rata_rata'] ?? null) ?>"><?= $esc($fmt1($s['rata_rata'] ?? null)) ?></td>
            <td class="num"><?= $esc((string) $rank) ?></td>
          </tr>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php $nomorAwal += 36; ?>
      </tbody>
    </table>
    <div class="rank-foot">
      <p class="note">Peringkat 1–3 ditebalkan. Peringkat dihitung dari jumlah nilai pada semester ini.</p>
      <div class="ttd">
        <div class="ttd-spacer"></div>
        <div class="ttd-box">
          <p><?= $esc((string) ($cetak['tempat_tanggal'] ?? '')) ?></p>
          <p>Kepala Madrasah,</p>
          <div class="ttd-space"></div>
          <p><strong><?= $esc((string) (($cetak['kepala_nama'] ?? '') !== '' ? $cetak['kepala_nama'] : '……………………………')) ?></strong></p>
          <?php if (($cetak['kepala_nip'] ?? '') !== ''): ?>
            <p>NIP. <?= $esc((string) $cetak['kepala_nip']) ?></p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <?php if ($autoPrint): ?>
  <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
  <?php endif; ?>
<script src="assets/preview.js?v=<?= filemtime(__DIR__ . '/assets/preview.js') ?>"></script>
</body>
</html>
