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

// Kartu ringkasan: [label, angka, ikon, warna]
$kartu = [
    ['Total Aset',        $totalBarang,             'package',          'bg-blue-100 text-blue-700'],
    ['Tersedia',          $perStatus['tersedia'],   'circle-check',     'bg-green-100 text-green-700'],
    ['Sedang Dipinjam',   $perStatus['dipinjam'],   'arrow-right-left', 'bg-amber-100 text-amber-700'],
    ['Dalam Perawatan',   $perStatus['perawatan'],  'wrench',           'bg-red-100 text-red-700'],
];

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5">
  <h1 class="text-2xl font-bold text-slate-900">Ringkasan Aset</h1>
  <p class="mt-1 text-sm text-slate-500">Gambaran jumlah, nilai, dan pemakaian aset kantor.</p>
</div>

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

<!-- Per kategori dan per lokasi -->
<div class="mb-6 grid gap-6 lg:grid-cols-2">

  <?php foreach ([['Aset per Kategori', 'Kategori', $perKategori], ['Aset per Lokasi', 'Lokasi', $perLokasi]] as [$judulTabel, $kolom, $baris]): ?>
  <section class="rounded-xl border border-slate-200 bg-white">
    <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900"><?= e($judulTabel) ?></h2>
    <div class="overflow-x-auto">
      <table class="w-full min-w-[420px] text-left text-sm">
        <thead class="text-xs uppercase text-slate-500">
          <tr>
            <th class="px-5 py-3"><?= e($kolom) ?></th>
            <th class="px-5 py-3">Jumlah</th>
            <th class="px-5 py-3 text-right">Total Nilai</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (!$baris): ?>
            <tr><td colspan="3" class="px-5 py-6 text-center text-slate-500">Belum ada data.</td></tr>
          <?php endif; ?>
          <?php foreach ($baris as $b):
            $persen = $totalBarang > 0 ? round($b['jumlah'] / $totalBarang * 100) : 0; ?>
          <tr>
            <td class="px-5 py-3 font-medium text-slate-900"><?= e($b['nama']) ?></td>
            <td class="px-5 py-3">
              <div class="flex items-center gap-3">
                <span class="w-6"><?= (int)$b['jumlah'] ?></span>
                <span class="h-2 w-24 overflow-hidden rounded-full bg-slate-100">
                  <span class="block h-full rounded-full bg-blue-500" style="width: <?= (int)$persen ?>%"></span>
                </span>
              </div>
            </td>
            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-600"><?= e($rp($b['total_nilai'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <?php endforeach; ?>

</div>

<!-- Laporan dengan HAVING -->
<div class="grid gap-6 lg:grid-cols-2">

  <section class="rounded-xl border border-slate-200 bg-white">
    <div class="border-b border-slate-100 px-5 py-4">
      <h2 class="font-semibold text-slate-900">Pegawai yang Sering Meminjam</h2>
      <p class="text-xs text-slate-500">Hanya pegawai yang meminjam minimal <?= (int)$minPinjam ?> kali.</p>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full min-w-[380px] text-left text-sm">
        <thead class="text-xs uppercase text-slate-500">
          <tr>
            <th class="px-5 py-3">Pegawai</th>
            <th class="px-5 py-3">Divisi</th>
            <th class="px-5 py-3 text-right">Peminjaman</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (!$seringPinjam): ?>
            <tr><td colspan="3" class="px-5 py-6 text-center text-slate-500">Belum ada yang memenuhi batas.</td></tr>
          <?php endif; ?>
          <?php foreach ($seringPinjam as $s): ?>
          <tr>
            <td class="px-5 py-3 font-medium text-slate-900"><?= e($s['nama_pegawai']) ?></td>
            <td class="px-5 py-3 text-slate-600"><?= e($s['divisi']) ?></td>
            <td class="px-5 py-3 text-right"><?= (int)$s['jumlah_pinjam'] ?> kali</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="rounded-xl border border-slate-200 bg-white">
    <div class="border-b border-slate-100 px-5 py-4">
      <h2 class="font-semibold text-slate-900">Biaya Perawatan Tertinggi</h2>
      <p class="text-xs text-slate-500">Hanya barang dengan total biaya perawatan minimal <?= e($rp($minBiaya)) ?>.</p>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full min-w-[420px] text-left text-sm">
        <thead class="text-xs uppercase text-slate-500">
          <tr>
            <th class="px-5 py-3">Barang</th>
            <th class="px-5 py-3">Dirawat</th>
            <th class="px-5 py-3 text-right">Total Biaya</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (!$biayaTinggi): ?>
            <tr><td colspan="3" class="px-5 py-6 text-center text-slate-500">Belum ada yang memenuhi batas.</td></tr>
          <?php endif; ?>
          <?php foreach ($biayaTinggi as $t): ?>
          <tr>
            <td class="px-5 py-3">
              <p class="font-medium text-slate-900"><?= e($t['nama_barang']) ?></p>
              <p class="text-xs text-slate-500"><?= e($t['kode_aset']) ?></p>
            </td>
            <td class="px-5 py-3"><?= (int)$t['kali_rawat'] ?> kali</td>
            <td class="whitespace-nowrap px-5 py-3 text-right"><?= e($rp($t['total_biaya'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>