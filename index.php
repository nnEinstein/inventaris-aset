<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/koneksi.php';

$judul   = 'Beranda';
$halaman = 'beranda';
$hari    = date('Y-m-d');

// Tampilan status: [teks, warna]
$labelStatus = [
    'tersedia'  => ['Tersedia',        'bg-green-100 text-green-700'],
    'dipinjam'  => ['Sedang Dipinjam', 'bg-amber-100 text-amber-700'],
    'perawatan' => ['Dalam Perawatan', 'bg-red-100 text-red-700'],
];
$badge = function (string $s) use ($labelStatus): string {
    [$teks, $warna] = $labelStatus[$s] ?? [ucfirst($s), 'bg-slate-100 text-slate-700'];
    return '<span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ' . $warna . '">'
         . e($teks) . '</span>';
};

// 1. Jumlah barang per status
$perStatus = ['tersedia' => 0, 'dipinjam' => 0, 'perawatan' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS jumlah FROM barang GROUP BY status') as $r) {
    $perStatus[$r['status']] = (int)$r['jumlah'];
}
$totalBarang = array_sum($perStatus);

// 2. Barang yang belum dikembalikan
$dasar =
    'FROM detail_peminjaman d
     JOIN peminjaman p        ON p.id_peminjaman = d.id_peminjaman
     LEFT JOIN pengembalian r ON r.id_detail     = d.id_detail
     WHERE r.id_pengembalian IS NULL';

$stmt = $pdo->prepare('SELECT COUNT(*) ' . $dasar . ' AND p.tgl_rencana_kembali < ?');
$stmt->execute([$hari]);
$jumlahTerlambat = (int)$stmt->fetchColumn();

$peminjamanAktif = $pdo->query(
    'SELECT p.tgl_rencana_kembali, pg.nama_pegawai, b.kode_aset, b.nama_barang
     FROM detail_peminjaman d
     JOIN peminjaman p        ON p.id_peminjaman = d.id_peminjaman
     JOIN pegawai pg          ON pg.id_pegawai   = p.id_pegawai
     JOIN barang b            ON b.id_barang     = d.id_barang
     LEFT JOIN pengembalian r ON r.id_detail     = d.id_detail
     WHERE r.id_pengembalian IS NULL
     ORDER BY p.tgl_rencana_kembali, d.id_detail
     LIMIT 5'
)->fetchAll();

// 3. Perubahan status terbaru
$aktivitas = $pdo->query(
    'SELECT l.waktu, l.status_lama, l.status_baru, b.kode_aset, b.nama_barang
     FROM log_status_aset l
     JOIN barang b ON b.id_barang = l.id_barang
     ORDER BY l.waktu DESC, l.id_log DESC
     LIMIT 5'
)->fetchAll();

// Kartu ringkasan: [label, angka, ikon, warna]
$kartu = [
    ['Total Aset',      $totalBarang,            'package',          'bg-blue-100 text-blue-700'],
    ['Tersedia',        $perStatus['tersedia'],  'circle-check',     'bg-green-100 text-green-700'],
    ['Sedang Dipinjam', $perStatus['dipinjam'],  'arrow-right-left', 'bg-amber-100 text-amber-700'],
    ['Dalam Perawatan', $perStatus['perawatan'], 'wrench',           'bg-red-100 text-red-700'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="w-full min-w-0 space-y-5">

  <!-- Sambutan -->
  <section class="rounded-2xl bg-blue-600 p-5 text-white sm:p-8">
    <div class="flex items-center gap-4">
      <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white p-2">
        <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo" class="max-h-full max-w-full"
             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden')">
        <i data-lucide="package" class="hidden h-8 w-8 text-blue-600"></i>
      </div>
      <div class="min-w-0">
        <h1 class="break-words text-xl font-bold sm:text-3xl">Selamat datang, <?= e($user['nama']) ?></h1>
        <p class="mt-1 text-sm text-blue-100 sm:text-base">Kelola inventaris aset kantor dengan mudah dan efisien.</p>
      </div>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-3 sm:flex">
      <a href="<?= BASE_URL ?>/peminjaman/pinjam.php"
         class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
        <i data-lucide="calendar-plus" class="h-4 w-4"></i> Pinjam Barang
      </a>
      <a href="<?= BASE_URL ?>/peminjaman/kembali.php"
         class="inline-flex items-center justify-center gap-2 rounded-lg border border-blue-300 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
        <i data-lucide="undo-2" class="h-4 w-4"></i> Kembalikan Barang
      </a>
    </div>
  </section>

  <?php if ($jumlahTerlambat > 0): ?>
    <a href="<?= BASE_URL ?>/peminjaman/kembali.php"
       class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 hover:bg-red-100">
      <i data-lucide="circle-alert" class="h-5 w-5 shrink-0"></i>
      <span class="min-w-0 flex-1"><strong><?= $jumlahTerlambat ?> barang</strong> sudah melewati jatuh tempo dan belum dikembalikan.</span>
      <i data-lucide="chevron-right" class="h-5 w-5 shrink-0"></i>
    </a>
  <?php endif; ?>

  <!-- Kartu angka: 2 kolom di HP, 4 di layar lebar -->
  <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
    <?php foreach ($kartu as [$label, $angka, $ikon, $warna]): ?>
      <div class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="flex items-center justify-between gap-2">
          <p class="text-3xl font-bold text-slate-900"><?= (int)$angka ?></p>
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg <?= $warna ?>">
            <i data-lucide="<?= e($ikon) ?>" class="h-5 w-5"></i>
          </span>
        </div>
        <p class="mt-2 text-sm text-slate-500"><?= e($label) ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">

    <!-- Peminjaman aktif -->
    <section class="min-w-0 rounded-xl border border-slate-200 bg-white">
      <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
        <h2 class="font-semibold text-slate-900">Sedang Dipinjam</h2>
        <a href="<?= BASE_URL ?>/peminjaman/kembali.php" class="shrink-0 text-sm font-medium text-blue-600 hover:text-blue-700">Lihat semua</a>
      </div>

      <?php if (!$peminjamanAktif): ?>
        <p class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada barang yang sedang dipinjam.</p>
      <?php else: ?>
        <ul class="divide-y divide-slate-100">
          <?php foreach ($peminjamanAktif as $a):
            $telat = $a['tgl_rencana_kembali'] < $hari; ?>
          <li class="flex items-start justify-between gap-3 px-4 py-3 sm:px-5">
            <div class="min-w-0">
              <p class="break-words text-sm font-medium text-slate-900"><?= e($a['nama_barang']) ?></p>
              <p class="break-all text-xs text-slate-500"><?= e($a['kode_aset']) ?></p>
              <p class="mt-1 flex items-center gap-1.5 text-xs text-slate-600">
                <i data-lucide="user" class="h-3.5 w-3.5 shrink-0"></i>
                <span class="min-w-0 break-words"><?= e($a['nama_pegawai']) ?></span>
              </p>
            </div>
            <div class="shrink-0 text-right">
              <p class="text-xs text-slate-500">Jatuh tempo</p>
              <p class="text-sm font-semibold <?= $telat ? 'text-red-600' : 'text-slate-700' ?>">
                <?= e(date('d-m-Y', strtotime($a['tgl_rencana_kembali']))) ?>
              </p>
              <?php if ($telat): ?>
                <span class="mt-1 inline-block rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Terlambat</span>
              <?php endif; ?>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <!-- Aktivitas terbaru -->
    <section class="min-w-0 rounded-xl border border-slate-200 bg-white">
      <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
        <h2 class="min-w-0 font-semibold text-slate-900">Perubahan Status Terbaru</h2>
        <a href="<?= BASE_URL ?>/laporan/status.php" class="shrink-0 text-sm font-medium text-blue-600 hover:text-blue-700">Lihat semua</a>
      </div>

      <?php if (!$aktivitas): ?>
        <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada riwayat perubahan status.</p>
      <?php else: ?>
        <ul class="divide-y divide-slate-100">
          <?php foreach ($aktivitas as $k): ?>
          <li class="px-4 py-3 sm:px-5">
            <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
              <div class="min-w-0">
                <p class="break-words text-sm font-medium text-slate-900"><?= e($k['nama_barang']) ?></p>
                <p class="break-all text-xs text-slate-500"><?= e($k['kode_aset']) ?></p>
              </div>
              <p class="text-xs text-slate-500"><?= e(date('d-m-Y H:i', strtotime($k['waktu']))) ?></p>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-2">
              <?= $badge($k['status_lama']) ?>
              <i data-lucide="arrow-right" class="h-4 w-4 text-slate-400"></i>
              <?= $badge($k['status_baru']) ?>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>