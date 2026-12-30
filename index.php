<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';
require_once __DIR__ . '/lib/Security.php';
Auth::guardPage();
Security::sendHeaders(false);
$csrf = Security::csrfToken();
$v = static fn (string $f): string => $f . '?v=' . filemtime(__DIR__ . '/' . $f);
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <meta name="theme-color" content="#7a4a2a" />
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
  <title>Rekap RDM — MAN 4 Sleman</title>
  <link rel="stylesheet" href="<?= $v('assets/style.css') ?>" />
</head>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="brand">
        <img id="sekolahLogo" class="brand-logo" src="" alt="" hidden />
        <div class="brand-mark" id="brandMark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21V5"/><path d="M8 13l3-3 2.5 2L16 8.5"/></svg></div>
        <div class="brand-text">
          <strong>Rekap RDM</strong>
          <small id="madrasahName">MAN 4 Sleman</small>
        </div>
      </div>
      <nav class="tabs" aria-label="Menu utama">
        <div class="tabs-main" role="tablist" aria-orientation="vertical">
          <div class="nav-group" role="presentation">
            <div class="nav-sep">Rekap nilai</div>
            <button type="button" class="tab active" data-mode="per_semester" role="tab" aria-selected="true" data-cap="view_rekap" data-desc="Nilai mata pelajaran dan peringkat siswa di setiap kelas." data-tone="#7a4a2a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg><span>Rekap per semester</span></button>
            <button type="button" class="tab" data-mode="semua_semester" role="tab" aria-selected="false" data-cap="view_rekap" data-desc="Ringkasan rata-rata dan peringkat siswa lintas semester." data-tone="#7a4a2a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 15l4-5 3 3 6-7"/><path d="M16 6h4v4"/></svg><span>Semua semester</span></button>
            <button type="button" class="tab" data-mode="per_siswa" role="tab" aria-selected="false" data-cap="view_rekap" data-desc="Detail nilai, tren, dan hasil belajar satu siswa." data-tone="#7a4a2a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/></svg><span>Per siswa</span></button>
            <button type="button" class="tab" data-mode="nilai_ijazah" role="tab" aria-selected="false" data-cap="view_rekap" data-desc="Gabungan rataan rapor, ujian praktek, dan ujian teori." data-tone="#7a4a2a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5M22 9v6"/></svg><span>Nilai ijazah</span></button>
            <button type="button" class="tab" data-mode="kktp" role="tab" aria-selected="false" data-cap="view_rekap" data-desc="Batas ketuntasan dan interval predikat per tingkat." data-tone="#5f7d3a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/></svg><span>KKTP</span></button>
          </div>
          <div class="nav-group" role="presentation">
            <div class="nav-sep">Ujian</div>
            <button type="button" class="tab" data-mode="ujian_praktek" role="tab" aria-selected="false" data-cap="ujian" data-desc="Buat template, impor, dan kelola nilai ujian praktek." data-tone="#b0763a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6M10 3v6L4.5 18.5A1.7 1.7 0 0 0 6 21h12a1.7 1.7 0 0 0 1.5-2.5L14 9V3"/><path d="M7 15h10"/></svg><span>Ujian praktek</span></button>
            <button type="button" class="tab" data-mode="ujian_teori" role="tab" aria-selected="false" data-cap="ujian" data-desc="Buat template, impor, dan kelola nilai ujian teori." data-tone="#a8502e"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg><span>Ujian teori</span></button>
          </div>
          <div class="nav-group" role="presentation">
            <div class="nav-sep">Pengaturan</div>
            <button type="button" class="tab" data-mode="impor_data" role="tab" aria-selected="false" data-cap="impor" data-desc="Unggah dan kelola file Excel leger RDM." data-tone="#5f7d3a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V5M7 10l5-5 5 5M5 20h14"/></svg><span>Impor data</span></button>
            <button type="button" class="tab" data-mode="kelola_kelas" role="tab" aria-selected="false" data-cap="kelas" data-desc="Tambah dan atur kelas yang tersedia di filter." data-tone="#c08a1e"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/></svg><span>Kelola kelas</span></button>
            <button type="button" class="tab" data-mode="pengaturan_sekolah" role="tab" aria-selected="false" data-cap="sekolah" data-desc="Identitas sekolah, logo, dan data untuk dokumen cetak." data-tone="#8c4f5a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V9l7-5 7 5v12"/><path d="M10 21v-5h4v5"/></svg><span>Pengaturan sekolah</span></button>
            <button type="button" class="tab" data-mode="kelola_user" role="tab" aria-selected="false" data-cap="users" data-desc="Atur akun login dan ganti password Anda." data-tone="#4f7a6e"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Kelola pengguna</span></button>
          </div>
        </div>
        <button type="button" class="tab tab-help" id="btnPetunjuk" title="Petunjuk penggunaan aplikasi" data-tone="#7a6455"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .8-1 1.7M12 17h.01"/></svg><span>Petunjuk Penggunaan</span></button>
      </nav>
      <div class="side-note">
        <div id="sideCount"></div>
        <span class="meta" id="importMeta">Memuat data…</span>
      </div>
    </aside>

    <div class="main">
      <header class="topbar">
        <span class="brand-mark mobile-logo" id="mobileLogo" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21V5"/><path d="M8 13l3-3 2.5 2L16 8.5"/></svg></span>
        <button type="button" class="search" id="btnCariSiswa" title="Cari siswa berdasarkan nama / NISN"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span>Cari siswa, NISN, atau NIS…</span></button>
        <div class="topbar-actions">
          <button type="button" class="btn ghost tbtn" id="btnRefresh" title="Muat ulang dari Excel" aria-label="Sinkronkan Excel" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8 8 0 0 0-14.3-4.9L4 8"/><path d="M4 4v4h4"/><path d="M4 13a8 8 0 0 0 14.3 4.9L20 16"/><path d="M20 20v-4h-4"/></svg><span>Sinkronkan Excel</span></button>
          <div class="acct">
            <button type="button" class="ava" id="acctBtn" aria-label="Menu akun" aria-haspopup="true" aria-expanded="false">?</button>
            <div class="acct-menu" id="acctMenu" hidden>
              <div class="user-chip" id="userChip" hidden>
                <span id="userChipName">—</span>
                <span class="badge" id="userChipRole">—</span>
              </div>
              <button type="button" data-go="kelola_user" data-cap-proxy="users" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Kelola pengguna</button>
              <button type="button" data-proxy="btnPetunjuk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .8-1 1.7M12 17h.01"/></svg>Petunjuk penggunaan</button>
              <form method="post" action="logout.php" class="logout-form" id="logoutForm">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
                <button type="submit" class="btn-logout" title="Keluar dari aplikasi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>Keluar</button>
              </form>
            </div>
          </div>
        </div>
      </header>

      <div class="page">
        <div class="setbar" id="sekolahSwitchWrap" hidden>
          <label class="sekolah-switch"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V9l7-5 7 5v12"/><path d="M10 21v-5h4v5"/></svg><span>Sekolah aktif</span>
            <select id="fSekolahAktif" title="Pilih sekolah aktif" aria-label="Pilih sekolah aktif"></select>
          </label>
        </div>

        <section class="hero" id="pageHead">
          <div class="eyebrow" id="pageEyebrow">Rekap Nilai RDM</div>
          <h1 id="pageTitle">Rekap per semester</h1>
          <p id="pageDesc">Nilai mata pelajaran dan peringkat siswa di setiap kelas.</p>
          <div class="hero-actions" id="heroActions">
            <button type="button" class="btn" data-hero-stat><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17l5-6 4 3 8-9"/><path d="M15 5h5v5"/></svg>Lihat statistik</button>
            <button type="button" class="btn" data-go="nilai_ijazah"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5M22 9v6"/></svg>Nilai ijazah</button>
          </div>
        </section>

        <section class="filters" id="filterPanel" aria-label="Filter rekap">
          <button type="button" class="filter-toggle" id="filterToggle" aria-expanded="false" aria-controls="filterBody">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg><strong>Filter</strong><span id="filterSummary">Semua data</span>
            <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
          </button>
          <div class="filter-body" id="filterBody">
            <label>
              <span>Tahun ajaran</span>
              <select id="fTahun">
                <option value="">Semua</option>
              </select>
            </label>
            <label>
              <span>Kelas</span>
              <select id="fKelas">
                <option value="">Semua</option>
              </select>
            </label>
            <label class="grow">
              <span>ID siswa (NISN)</span>
              <select id="fSiswa">
                <option value="">Semua siswa</option>
              </select>
            </label>
            <div class="filter-actions">
              <button type="button" class="btn ghost" id="btnReset">Reset</button>
            </div>
            <div class="filter-semester">
              <span>Semester &amp; Ujian</span>
              <div class="semester-checks" id="fSemesterChecks" role="group" aria-label="Pilih semester dan kolom ujian">
                <span class="muted semester-checks-empty">Memuat…</span>
              </div>
            </div>
          </div>
        </section>

        <main class="content">
          <div id="status" class="status" role="status" aria-live="polite" hidden></div>
          <div id="view" class="view"></div>
        </main>
      </div>

      <footer class="footer">
        <p class="footer-credit">Aplikasi ini dibuat oleh <strong>DIAL</strong></p>
        <p>Sumber data: folder <code>semua/</code> · Filter: tahun ajaran, semester, kelas, ID siswa</p>
      </footer>
    </div>
  </div>

  <nav class="bottom-nav" id="bottomNav" aria-label="Navigasi bawah">
    <button type="button" data-go="per_semester"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg><span>Rekap</span></button>
    <button type="button" data-go="semua_semester"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 15l4-5 3 3 6-7"/><path d="M16 6h4v4"/></svg><span>Semester</span></button>
    <button type="button" data-go="per_siswa"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/></svg><span>Siswa</span></button>
    <button type="button" data-go="nilai_ijazah"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5M22 9v6"/></svg><span>Ijazah</span></button>
    <button type="button" id="moreBtn" aria-haspopup="dialog"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg><span>Lainnya</span></button>
  </nav>

  <div id="menuModal" class="modal" hidden>
    <div class="modal-backdrop" data-menu-close></div>
    <div class="modal-card modal-card-menu" role="dialog" aria-modal="true" aria-labelledby="menuTitle">
      <div class="modal-head">
        <h2 id="menuTitle">Menu</h2>
        <button type="button" class="icon-btn" data-menu-close aria-label="Tutup">✕</button>
      </div>
      <div class="menu-body" id="menuBody"></div>
    </div>
  </div>

    <div id="siswaSearchModal" class="modal" hidden>
      <div class="modal-backdrop" data-siswa-search-close></div>
      <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="siswaSearchTitle">
        <div class="modal-head">
          <h2 id="siswaSearchTitle">Cari siswa</h2>
          <button type="button" class="icon-btn" data-siswa-search-close aria-label="Tutup">✕</button>
        </div>
        <label class="siswa-search-field">
          <span>Nama / NISN / NIS</span>
          <input type="search" id="siswaSearchInput" placeholder="Ketik minimal 1 huruf…" autocomplete="off" />
        </label>
        <div id="siswaSearchMeta" class="muted siswa-search-meta">Ketik untuk mencari.</div>
        <ul id="siswaSearchResults" class="siswa-search-results" role="listbox" aria-label="Hasil pencarian"></ul>
      </div>
    </div>

    <div id="statistikModal" class="modal" hidden>
      <div class="modal-backdrop" data-statistik-close></div>
      <div class="modal-card modal-card-statistik" role="dialog" aria-modal="true" aria-labelledby="statistikModalTitle">
        <div class="modal-head">
          <h2 id="statistikModalTitle">Statistik nilai</h2>
          <button type="button" class="icon-btn" data-statistik-close aria-label="Tutup">✕</button>
        </div>
        <div id="statistikModalBody" class="statistik-body"></div>
      </div>
    </div>

    <div id="petunjukModal" class="modal" hidden>
      <div class="modal-backdrop" data-petunjuk-close></div>
      <div class="modal-card modal-card-wide" role="dialog" aria-modal="true" aria-labelledby="petunjukTitle">
        <div class="modal-head">
          <h2 id="petunjukTitle">Petunjuk Penggunaan</h2>
          <button type="button" class="icon-btn" data-petunjuk-close aria-label="Tutup">✕</button>
        </div>
        <div class="petunjuk-body">
          <section>
            <h3>Tentang aplikasi</h3>
            <p>Aplikasi olah nilai ijazah dari leger RDM. Siapkan file Excel leger RDM seangkatan dari kelas X sampai kelas XII dalam 1 folder (untuk MI kelas I–VI, MTs kelas VII–IX).</p>
          </section>
          <section>
            <h3>1. Persiapan data</h3>
            <ul>
              <li>Unggah file Excel rapor lewat menu <strong>Impor data</strong>, atau letakkan di folder <code>semua/</code>.</li>
              <li>Klik <strong>Sinkronkan Excel</strong> di bagian atas (di HP lewat menu <strong>Lainnya</strong>) agar data terbaru terbaca.</li>
              <li>Atur nama &amp; logo sekolah di <strong>Pengaturan sekolah</strong>.</li>
            </ul>
          </section>
          <section>
            <h3>2. Filter &amp; pencarian</h3>
            <ul>
              <li>Pilih <strong>tahun ajaran</strong>, centang <strong>semester (S1–S6)</strong>, atau <strong>kelas/tingkat</strong> — data langsung ditampilkan tanpa tombol tambahan.</li>
              <li>Di HP, ketuk <strong>Filter</strong> untuk membuka pilihan filter, dan gunakan <strong>Kartu / Tabel</strong> untuk mengganti tampilan data.</li>
              <li>Gunakan kolom <strong>Cari siswa</strong> di bagian atas untuk mencari nama / NISN / NIS, lalu langsung buka rekap per siswa.</li>
            </ul>
          </section>
          <section>
            <h3>3. Menu utama</h3>
            <ul>
              <li><strong>KKTP</strong> — isi kriteria ketuntasan per tingkat (default 75). Interval predikat menyesuaikan otomatis.</li>
              <li><strong>Rekap per semester</strong> — nilai mapel per kelas. Urutkan dengan tombol ↑↓ di judul kolom. Tombol <strong>Preview nilai &amp; rangking</strong> membuka lembar cetak nilai kelas beserta daftar peringkat. Tombol <strong>Preview pengambilan rapor</strong> membuka daftar tanda tangan orang tua/wali. Panel <strong>Statistik</strong> menampilkan grafik garis rata-rata per kelas.</li>
              <li><strong>Semua semester</strong> — ringkasan lintas semester (pilih tahun atau kelas dulu). Tombol <strong>Statistik kelas</strong> membandingkan rata-rata antar kelas.</li>
              <li><strong>Per siswa</strong> — detail satu siswa, termasuk preview hasil belajar &amp; cetak. Tombol <strong>Statistik</strong> menampilkan grafik garis tren rata-rata dan mapel.</li>
              <li><strong>Ujian praktek / teori</strong> — buat sesi ujian, isi nilai, atau impor dari template Excel.</li>
              <li><strong>Nilai ijazah</strong> — gabungan rataan rapor + praktek + teori. Font nilai hitam; merah jika di bawah KKTP.</li>
            </ul>
          </section>
          <section>
            <h3>4. Warna nilai</h3>
            <ul>
              <li><strong>Hitam</strong> — Cukup (≥ KKTP).</li>
              <li><strong>Merah</strong> — Belum Tercapai (di bawah KKTP).</li>
              <li><strong>Biru</strong> — Baik · <strong>Hijau</strong> — Sangat Baik (interval mengikuti KKTP).</li>
              <li>Di nilai ijazah: <strong>hitam</strong> ≥ KKTP, <strong>merah</strong> di bawah KKTP. Latar kuning/biru tipis = status teori.</li>
            </ul>
          </section>
          <section>
            <h3>5. Akun login</h3>
            <ul>
              <li>Admin sekolah: <code>admin1</code>, <code>admin2</code>, … dengan password default <code>Admin123</code>.</li>
              <li>Kelola akun di menu <strong>Kelola pengguna</strong> (admin / superadmin).</li>
            </ul>
          </section>
          <p class="muted petunjuk-foot">Aplikasi Rekap RDM dibuat oleh <strong>DIAL</strong>.</p>
        </div>
      </div>
    </div>

  <script src="<?= $v('assets/app.js') ?>" defer></script>
  <script src="<?= $v('assets/ui.js') ?>" defer></script>
</body>
</html>
