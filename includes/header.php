<?php
// Dipakai oleh semua halaman setelah login.
// Sebelum require file ini, halaman mengisi:
//   $judul   = 'Beranda';     (judul tab browser)
//   $halaman = 'beranda';     (menu yang ditandai aktif)
require_once __DIR__ . '/../config.php';

$judul    = $judul    ?? 'Inventaris Aset';
$halaman  = $halaman  ?? '';
$user     = $_SESSION['user'];
$isAdmin  = $user['role'] === 'admin';
preg_match('/./u', $user['nama'], $huruf);   // huruf pertama (tanpa butuh ekstensi mbstring)
$inisial  = strtoupper($huruf[0] ?? '?');

// Daftar menu: satu tempat saja, tinggal ubah di sini.
// 'admin' => true berarti hanya tampil untuk admin.
$menu = [
  ['items' => [
    ['key' => 'beranda', 'label' => 'Beranda',      'icon' => 'house', 'href' => '/index.php'],
    ['key' => 'pegawai', 'label' => 'Data Pegawai', 'icon' => 'users', 'href' => '/pegawai/'],
  ]],
  ['title' => 'Aset', 'items' => [
    ['key' => 'barang',   'label' => 'Daftar Barang', 'icon' => 'package', 'href' => '/barang/'],
    ['key' => 'kategori', 'label' => 'Kategori',      'icon' => 'tag',     'href' => '/kategori/'],
    ['key' => 'lokasi',   'label' => 'Lokasi',        'icon' => 'map-pin', 'href' => '/lokasi/'],
    ['key' => 'perawatan','label' => 'Perawatan',     'icon' => 'wrench',  'href' => '/perawatan/'],
  ]],
  ['title' => 'Peminjaman', 'items' => [
    ['key' => 'pinjam',   'label' => 'Pinjam Barang',       'icon' => 'calendar-plus', 'href' => '/peminjaman/pinjam.php'],
    ['key' => 'kembali',  'label' => 'Kembalikan Barang',   'icon' => 'undo-2',        'href' => '/peminjaman/kembali.php'],
    ['key' => 'riwayat',  'label' => 'Riwayat Peminjaman',  'icon' => 'list',          'href' => '/peminjaman/'],
  ]],
  ['title' => 'Laporan', 'items' => [
    ['key' => 'ringkasan',   'label' => 'Ringkasan Aset',         'icon' => 'bar-chart-3', 'href' => '/laporan/ringkasan.php'],
    ['key' => 'statusbarang','label' => 'Riwayat Status Barang',  'icon' => 'file-text',   'href' => '/laporan/status.php'],
  ]],
  ['title' => 'Pengaturan', 'admin' => true, 'items' => [
    ['key' => 'akun', 'label' => 'Akun Pengguna', 'icon' => 'user-round', 'href' => '/users/', 'badge' => 'Admin'],
  ]],
];

if (!function_exists('e')) {
  function e($teks) { return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8'); }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> - Inventaris Aset</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: { extend: { fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'] } } }
    }
  </script>
  <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">

  <!-- Lapisan gelap di belakang menu (khusus HP) -->
  <div id="overlay" class="fixed inset-0 z-30 hidden bg-slate-900/50 lg:hidden"></div>

  <!-- ================= MENU SAMPING ================= -->
  <aside id="sidebar"
         class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-[#183569] text-blue-100 transition-transform duration-200 lg:translate-x-0">

    <div class="relative px-4 pb-4 pt-5 text-center">
      <button id="closeSidebar" type="button" aria-label="Tutup menu"
              class="absolute right-3 top-3 flex h-9 w-9 items-center justify-center rounded-md text-blue-200 hover:bg-white/10 lg:hidden">
        <i data-lucide="x" class="h-5 w-5"></i>
      </button>

      <!-- SLOT LOGO APLIKASI -->
      <div class="mx-auto flex h-14 w-14 items-center justify-center">
        <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo" class="max-h-14 max-w-14"
             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden')">
        <i data-lucide="package" class="hidden h-12 w-12 stroke-[1.5] text-white"></i>
      </div>
      <p class="mt-2 text-lg font-bold text-white">Inventaris Aset</p>
      <p class="text-xs text-blue-200">Kelompok 5</p>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 pb-4">
      <?php foreach ($menu as $grup):
        if (!empty($grup['admin']) && !$isAdmin) continue; ?>

        <?php if (!empty($grup['title'])): ?>
          <div class="mb-1 mt-5 flex items-center gap-3 px-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-blue-300"><?= e($grup['title']) ?></span>
            <span class="h-px flex-1 bg-white/15"></span>
          </div>
        <?php else: ?>
          <div class="mt-2"></div>
        <?php endif; ?>

        <?php foreach ($grup['items'] as $m):
          $aktif = ($m['key'] === $halaman);
          $kelas = $aktif ? 'bg-blue-600 text-white shadow-sm'
                          : 'text-blue-100 hover:bg-white/10 hover:text-white'; ?>
          <a href="<?= BASE_URL . $m['href'] ?>"
             <?= $aktif ? 'aria-current="page"' : '' ?>
             class="mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition <?= $kelas ?>">
            <i data-lucide="<?= e($m['icon']) ?>" class="h-5 w-5 shrink-0"></i>
            <span class="flex-1"><?= e($m['label']) ?></span>
            <?php if (!empty($m['badge'])): ?>
              <span class="rounded-full bg-blue-500 px-2 py-0.5 text-[11px] font-semibold text-white"><?= e($m['badge']) ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>

    <div class="border-t border-white/15 p-3">
      <a href="<?= BASE_URL ?>/logout.php"
         class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-blue-100 transition hover:bg-white/10 hover:text-white">
        <i data-lucide="log-out" class="h-5 w-5 shrink-0"></i> Keluar
      </a>
    </div>
  </aside>

  <!-- ================= AREA UTAMA ================= -->
  <div class="lg:pl-64">

    <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
      <button id="openSidebar" type="button" aria-label="Buka menu"
              class="flex h-10 w-10 items-center justify-center rounded-md text-slate-600 hover:bg-slate-100 lg:hidden">
        <i data-lucide="menu" class="h-6 w-6"></i>
      </button>

      <div class="relative ml-auto">
        <button id="userButton" type="button" aria-haspopup="true" aria-expanded="false"
                class="flex items-center gap-3 rounded-full py-1 pl-1 pr-2 hover:bg-slate-50">
          <span class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-700 text-lg font-semibold text-white"><?= e($inisial) ?></span>
          <span class="hidden text-sm text-slate-600 sm:inline">Halo, <strong class="font-semibold text-slate-900"><?= e($user['nama']) ?></strong></span>
          <i data-lucide="chevron-down" class="h-4 w-4 text-slate-500"></i>
        </button>

        <div id="userMenu" class="absolute right-0 mt-2 hidden w-56 rounded-lg border border-slate-200 bg-white p-1 shadow-lg">
          <div class="border-b border-slate-100 px-3 py-2">
            <p class="truncate text-sm font-semibold text-slate-900"><?= e($user['nama']) ?></p>
            <p class="text-xs capitalize text-slate-500"><?= e($user['role']) ?></p>
          </div>
          <a href="<?= BASE_URL ?>/logout.php"
             class="mt-1 flex items-center gap-2 rounded-md px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
            <i data-lucide="log-out" class="h-4 w-4"></i> Keluar
          </a>
        </div>
      </div>
    </header>

    <main class="relative min-h-[calc(100vh-4rem)] overflow-hidden p-4 sm:p-6">
      <!-- Hiasan lingkaran latar -->
      <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="absolute -left-20 -top-24 h-72 w-72 rounded-full bg-blue-100/70"></div>
        <div class="absolute -bottom-40 -right-24 h-96 w-96 rounded-full bg-blue-100/70"></div>
      </div>
      <div class="relative">
