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

<!-- Sambutan -->
<div class="flex flex-col items-center py-4 text-center sm:py-8">

  <!-- SLOT LOGO APLIKASI -->
  <div class="mb-4 flex h-16 w-16 items-center justify-center">
    <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo" class="max-h-16 max-w-16"
         onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden')">
    <i data-lucide="package" class="hidden h-14 w-14 stroke-[1.25] text-blue-600"></i>
  </div>

  <h1 class="text-2xl font-light text-slate-800 sm:text-3xl">
    Selamat Datang,
    <span class="font-bold text-slate-900"><?= e($user['nama']) ?>!</span>
  </h1>
  <p class="mt-2 max-w-md text-sm text-slate-500 sm:text-base">
    Kelola inventaris aset kantor dengan mudah dan efisien.
  </p>

  <div class="mt-5 flex flex-wrap justify-center gap-3">
    <a href="<?= BASE_URL ?>/peminjaman/pinjam.php"
       class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
      <i data-lucide="calendar-plus" class="h-4 w-4"></i> Pinjam Barang
    </a>
    <a href="<?= BASE_URL ?>/peminjaman/kembali.php"
       class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
      <i data-lucide="undo-2" class="h-4 w-4"></i> Kembalikan Barang
    </a>
  </div>
</div>

<?php if ($jumlahTerlambat > 0): ?>
  <a href="<?= BASE_URL ?>/peminjaman/kembali.php"
     class="mb-5 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 hover:bg-red-100">
    <i data-lucide="circle-alert" class="h-5 w-5 shrink-0"></i>
    <span><strong><?= $jumlahTerlambat ?> barang</strong> sudah melewati jatuh tempo dan belum dikembalikan.</span>
  </a>
<?php endif; ?>

<!-- Kartu angka -->
<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <?php foreach ($kartu as [$label, $angka, $ikon, $warna]): ?>
    <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5">
      <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg <?= $warna ?>">
        <i data-lucide="<?= e($ikon) ?>" class="h-6 w-6"></i>
      </span>
      <div>
        <p class="text-sm text-slate-500"><?= e($label) ?></p>
        <p class="text-2xl font-bold text-slate-900"><?= (int)$angka ?></p>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="grid gap-6 lg:grid-cols-2">

  <!-- Peminjaman aktif -->
  <section class="rounded-xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
      <h2 class="font-semibold text-slate-900">Sedang Dipinjam</h2>
      <a href="<?= BASE_URL ?>/peminjaman/kembali.php" class="text-sm font-medium text-blue-600 hover:text-blue-700">Lihat semua</a>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full min-w-[420px] text-left text-sm">
        <thead class="text-xs uppercase text-slate-500">
          <tr>
            <th class="px-5 py-3">Barang</th>
            <th class="px-5 py-3">Peminjam</th>
            <th class="px-5 py-3">Jatuh Tempo</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (!$peminjamanAktif): ?>
            <tr><td colspan="3" class="px-5 py-6 text-center text-slate-500">Tidak ada barang yang sedang dipinjam.</td></tr>
          <?php endif; ?>
          <?php foreach ($peminjamanAktif as $a):
            $telat = $a['tgl_rencana_kembali'] < $hari; ?>
          <tr>
            <td class="px-5 py-3">
              <p class="font-medium text-slate-900"><?= e($a['nama_barang']) ?></p>
              <p class="text-xs text-slate-500"><?= e($a['kode_aset']) ?></p>
            </td>
            <td class="px-5 py-3"><?= e($a['nama_pegawai']) ?></td>
            <td class="whitespace-nowrap px-5 py-3 <?= $telat ? 'font-semibold text-red-600' : 'text-slate-600' ?>">
              <?= e(date('d-m-Y', strtotime($a['tgl_rencana_kembali']))) ?>
              <?php if ($telat): ?><span class="block text-xs font-normal">Terlambat</span><?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Aktivitas terbaru -->
  <section class="rounded-xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
      <h2 class="font-semibold text-slate-900">Perubahan Status Terbaru</h2>
      <a href="<?= BASE_URL ?>/laporan/status.php" class="text-sm font-medium text-blue-600 hover:text-blue-700">Lihat semua</a>
    </div>
    <?php if (!$aktivitas): ?>
      <p class="px-5 py-6 text-center text-sm text-slate-500">Belum ada riwayat perubahan status.</p>
    <?php else: ?>
      <ul class="divide-y divide-slate-100">
        <?php foreach ($aktivitas as $k): ?>
        <li class="px-5 py-3">
          <div class="flex items-start justify-between gap-3">
            <div>
              <p class="text-sm font-medium text-slate-900"><?= e($k['nama_barang']) ?></p>
              <p class="text-xs text-slate-500"><?= e($k['kode_aset']) ?></p>
            </div>
            <p class="whitespace-nowrap text-xs text-slate-500"><?= e(date('d-m-Y H:i', strtotime($k['waktu']))) ?></p>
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

<?php require __DIR__ . '/includes/footer.php'; ?>