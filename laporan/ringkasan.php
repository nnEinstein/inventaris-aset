<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$judul   = 'Ringkasan Aset';
$halaman = 'ringkasan';

// Batas untuk dua laporan yang memakai HAVING
$minPinjam = 2;        // pegawai yang meminjam minimal sekian kali
$minBiaya  = 300000;   // barang dengan total biaya perawatan minimal sekian

$rp = fn($n) => 'Rp ' . number_format((float)$n, 0, ',', '.');

// 1. Jumlah barang per status (GROUP BY)
$perStatus = ['tersedia' => 0, 'dipinjam' => 0, 'perawatan' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS jumlah FROM barang GROUP BY status') as $r) {
    $perStatus[$r['status']] = (int)$r['jumlah'];
}
$totalBarang = array_sum($perStatus);

// 2. Aset per kategori (LEFT JOIN supaya kategori kosong tetap tampil)
$perKategori = $pdo->query(
    'SELECT k.nama_kategori AS nama,
            COUNT(b.id_barang) AS jumlah,
            COALESCE(SUM(b.nilai_perolehan), 0) AS total_nilai
     FROM kategori_barang k
     LEFT JOIN barang b ON b.id_kategori = k.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori
     ORDER BY jumlah DESC, k.nama_kategori'
)->fetchAll();

// 3. Aset per lokasi
$perLokasi = $pdo->query(
    'SELECT l.nama_lokasi AS nama,
            COUNT(b.id_barang) AS jumlah,
            COALESCE(SUM(b.nilai_perolehan), 0) AS total_nilai
     FROM lokasi l
     LEFT JOIN barang b ON b.id_lokasi = l.id_lokasi
     GROUP BY l.id_lokasi, l.nama_lokasi
     ORDER BY jumlah DESC, l.nama_lokasi'
)->fetchAll();

// 4. Pegawai yang sering meminjam (GROUP BY + HAVING)
$stmt = $pdo->prepare(
    'SELECT pg.nama_pegawai, pg.divisi, COUNT(p.id_peminjaman) AS jumlah_pinjam
     FROM pegawai pg
     JOIN peminjaman p ON p.id_pegawai = pg.id_pegawai
     GROUP BY pg.id_pegawai, pg.nama_pegawai, pg.divisi
     HAVING COUNT(p.id_peminjaman) >= ?
     ORDER BY jumlah_pinjam DESC, pg.nama_pegawai'
);
$stmt->execute([$minPinjam]);
$seringPinjam = $stmt->fetchAll();

// 5. Barang dengan biaya perawatan tinggi (GROUP BY + HAVING)
$stmt = $pdo->prepare(
    'SELECT b.kode_aset, b.nama_barang,
            COUNT(a.id_perawatan) AS kali_rawat,
            SUM(a.biaya) AS total_biaya
     FROM barang b
     JOIN perawatan_aset a ON a.id_barang = b.id_barang
     GROUP BY b.id_barang, b.kode_aset, b.nama_barang
     HAVING SUM(a.biaya) >= ?
     ORDER BY total_biaya DESC'
);
$stmt->execute([$minBiaya]);
$biayaTinggi = $stmt->fetchAll();

// Total nilai seluruh aset (dari data per kategori)
$totalNilai = array_sum(array_column($perKategori, 'total_nilai'));

// Kartu ringkasan: [label, angka, ikon, warna]
$kartu = [
    ['Total Aset',      $totalBarang,            'package',          'bg-blue-100 text-blue-700'],
    ['Tersedia',        $perStatus['tersedia'],  'circle-check',     'bg-green-100 text-green-700'],
    ['Sedang Dipinjam', $perStatus['dipinjam'],  'arrow-right-left', 'bg-amber-100 text-amber-700'],
    ['Dalam Perawatan', $perStatus['perawatan'], 'wrench',           'bg-red-100 text-red-700'],
];

require __DIR__ . '/../includes/header.php';
?>

<div class="w-full min-w-0 space-y-5">

  <!-- Judul dan total nilai -->
  <section class="rounded-2xl bg-blue-600 p-5 text-white sm:flex sm:items-end sm:justify-between sm:gap-6 sm:p-8">
    <div class="min-w-0">
      <h1 class="text-xl font-bold sm:text-3xl">Ringkasan Aset</h1>
      <p class="mt-1 text-sm text-blue-100">Gambaran jumlah, nilai, dan pemakaian aset kantor.</p>
    </div>
    <div class="mt-4 min-w-0 sm:mt-0 sm:text-right">
      <p class="text-sm text-blue-100">Total nilai perolehan</p>
      <p class="break-words text-2xl font-bold sm:text-3xl"><?= e($rp($totalNilai)) ?></p>
    </div>
  </section>

  <!-- Kartu angka -->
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

  <!-- Per kategori dan per lokasi -->
  <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
    <?php foreach ([['Aset per Kategori', 'tags', $perKategori], ['Aset per Lokasi', 'map-pin', $perLokasi]] as [$judulDaftar, $ikon, $baris]): ?>
    <section class="min-w-0 rounded-xl border border-slate-200 bg-white">
      <h2 class="flex items-center gap-2 border-b border-slate-100 px-4 py-4 font-semibold text-slate-900 sm:px-5">
        <i data-lucide="<?= e($ikon) ?>" class="h-5 w-5 text-blue-600"></i> <?= e($judulDaftar) ?>
      </h2>
      <?php if (!$baris): ?>
        <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada data.</p>
      <?php else: ?>
        <ul class="divide-y divide-slate-100">
          <?php foreach ($baris as $b):
            $persen = $totalBarang > 0 ? round($b['jumlah'] / $totalBarang * 100) : 0; ?>
          <li class="px-4 py-3 sm:px-5">
            <div class="flex items-start justify-between gap-3 text-sm">
              <p class="min-w-0 break-words font-medium text-slate-900"><?= e($b['nama']) ?></p>
              <p class="shrink-0 font-semibold text-slate-900"><?= (int)$b['jumlah'] ?> barang</p>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
              <div class="h-full rounded-full bg-blue-500" style="width: <?= (int)$persen ?>%"></div>
            </div>
            <div class="mt-1 flex flex-wrap justify-between gap-x-3 text-xs text-slate-500">
              <span><?= (int)$persen ?>% dari total aset</span>
              <span><?= e($rp($b['total_nilai'])) ?></span>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
    <?php endforeach; ?>
  </div>

  <!-- Laporan dengan HAVING -->
  <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">

    <section class="min-w-0 rounded-xl border border-slate-200 bg-white">
      <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
        <h2 class="font-semibold text-slate-900">Pegawai yang Sering Meminjam</h2>
        <p class="text-xs text-slate-500">Hanya pegawai yang meminjam minimal <?= (int)$minPinjam ?> kali.</p>
      </div>
      <?php if (!$seringPinjam): ?>
        <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada yang memenuhi batas.</p>
      <?php else: ?>
        <ul class="divide-y divide-slate-100">
          <?php foreach ($seringPinjam as $s): ?>
          <li class="flex items-center justify-between gap-3 px-4 py-3 sm:px-5">
            <div class="min-w-0">
              <p class="break-words text-sm font-medium text-slate-900"><?= e($s['nama_pegawai']) ?></p>
              <p class="break-words text-xs text-slate-500"><?= e($s['divisi']) ?></p>
            </div>
            <span class="shrink-0 rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700">
              <?= (int)$s['jumlah_pinjam'] ?> kali
            </span>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="min-w-0 rounded-xl border border-slate-200 bg-white">
      <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
        <h2 class="font-semibold text-slate-900">Biaya Perawatan Tertinggi</h2>
        <p class="text-xs text-slate-500">Hanya barang dengan total biaya perawatan minimal <?= e($rp($minBiaya)) ?>.</p>
      </div>
      <?php if (!$biayaTinggi): ?>
        <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada yang memenuhi batas.</p>
      <?php else: ?>
        <ul class="divide-y divide-slate-100">
          <?php foreach ($biayaTinggi as $t): ?>
          <li class="flex items-start justify-between gap-3 px-4 py-3 sm:px-5">
            <div class="min-w-0">
              <p class="break-words text-sm font-medium text-slate-900"><?= e($t['nama_barang']) ?></p>
              <p class="break-all text-xs text-slate-500"><?= e($t['kode_aset']) ?></p>
            </div>
            <div class="shrink-0 text-right">
              <p class="text-sm font-semibold text-slate-900"><?= e($rp($t['total_biaya'])) ?></p>
              <p class="text-xs text-slate-500"><?= (int)$t['kali_rawat'] ?> kali dirawat</p>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>