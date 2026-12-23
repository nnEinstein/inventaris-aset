<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$judul   = 'Riwayat Peminjaman';
$halaman = 'riwayat';
$hari    = date('Y-m-d');

// Filter dari alamat (?status=...&q=...)
$status = $_GET['status'] ?? 'semua';
if (!in_array($status, ['semua', 'belum', 'sudah'], true)) {
    $status = 'semua';
}
$q = trim($_GET['q'] ?? '');

$sql =
    'SELECT p.id_peminjaman, p.tgl_pinjam, p.tgl_rencana_kembali, p.keperluan,
            pg.nama_pegawai, pg.divisi,
            b.kode_aset, b.nama_barang,
            r.tgl_kembali, r.kondisi_kembali, r.denda,
            u1.nama_lengkap AS dicatat_oleh,
            u2.nama_lengkap AS diterima_oleh
     FROM peminjaman p
     JOIN pegawai pg          ON pg.id_pegawai   = p.id_pegawai
     JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     JOIN barang b            ON b.id_barang     = d.id_barang
     JOIN users u1            ON u1.id_user      = p.id_user
     LEFT JOIN pengembalian r ON r.id_detail     = d.id_detail
     LEFT JOIN users u2       ON u2.id_user      = r.id_user
     WHERE 1 = 1';
$param = [];

if ($status === 'belum') {
    $sql .= ' AND r.id_pengembalian IS NULL';
} elseif ($status === 'sudah') {
    $sql .= ' AND r.id_pengembalian IS NOT NULL';
}

if ($q !== '') {
    $sql .= ' AND (pg.nama_pegawai LIKE ? OR b.nama_barang LIKE ? OR b.kode_aset LIKE ?)';
    $like  = '%' . addcslashes($q, '%_\\') . '%';
    $param = [$like, $like, $like];
}

$sql .= ' ORDER BY p.tgl_pinjam DESC, p.id_peminjaman DESC, d.id_detail';

$stmt = $pdo->prepare($sql);
$stmt->execute($param);
$data = $stmt->fetchAll();

$totalDenda = 0;
foreach ($data as $r) {
    $totalDenda += (float)$r['denda'];
}

$tgl = fn($d) => $d ? date('d-m-Y', strtotime($d)) : '-';

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5">
  <h1 class="text-2xl font-bold text-slate-900">Riwayat Peminjaman</h1>
  <p class="mt-1 text-sm text-slate-500">Semua peminjaman beserta status pengembaliannya.</p>
</div>

<!-- Filter -->
<form method="get" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
  <div class="flex-1">
    <label for="q" class="mb-1 block text-sm font-medium text-slate-700">Cari</label>
    <input id="q" name="q" type="text" value="<?= e($q) ?>" placeholder="Nama pegawai, nama barang, atau kode aset"
           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
  </div>
  <div>
    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
    <select id="status" name="status"
            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
      <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua</option>
      <option value="belum" <?= $status === 'belum' ? 'selected' : '' ?>>Belum dikembalikan</option>
      <option value="sudah" <?= $status === 'sudah' ? 'selected' : '' ?>>Sudah dikembalikan</option>
    </select>
  </div>
  <div class="flex gap-2">
    <button type="submit"
            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
      <i data-lucide="search" class="h-4 w-4"></i> Terapkan
    </button>
    <?php if ($q !== '' || $status !== 'semua'): ?>
      <a href="index.php" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
    <?php endif; ?>
  </div>
</form>

<p class="mb-3 text-sm text-slate-600">
  <?= count($data) ?> data &middot; total denda <strong class="text-slate-900">Rp <?= number_format($totalDenda, 0, ',', '.') ?></strong>
</p>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
  <table class="w-full min-w-[1200px] text-left text-sm">
    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
      <tr>
        <th class="px-4 py-3">No. Pinjam</th>
        <th class="px-4 py-3">Peminjam</th>
        <th class="px-4 py-3">Barang</th>
        <th class="px-4 py-3">Tgl Pinjam</th>
        <th class="px-4 py-3">Jatuh Tempo</th>
        <th class="px-4 py-3">Tgl Kembali</th>
        <th class="px-4 py-3">Kondisi</th>
        <th class="px-4 py-3 text-right">Denda</th>
        <th class="px-4 py-3">Status</th>
        <th class="px-4 py-3">Dicatat Oleh</th>
        <th class="px-4 py-3">Diterima Oleh</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (!$data): ?>
        <tr><td colspan="11" class="px-4 py-8 text-center text-slate-500">Tidak ada data peminjaman.</td></tr>
      <?php endif; ?>

      <?php foreach ($data as $r):
        // Tentukan label status
        if ($r['tgl_kembali'] === null) {
            if ($r['tgl_rencana_kembali'] < $hari) {
                $label = 'Terlambat'; $warna = 'bg-red-100 text-red-700';
            } else {
                $label = 'Dipinjam';  $warna = 'bg-amber-100 text-amber-700';
            }
        } elseif ($r['tgl_kembali'] > $r['tgl_rencana_kembali']) {
            $label = 'Kembali terlambat'; $warna = 'bg-orange-100 text-orange-700';
        } else {
            $label = 'Dikembalikan';      $warna = 'bg-green-100 text-green-700';
        } ?>
      <tr>
        <td class="px-4 py-3 font-medium text-slate-900">#<?= (int)$r['id_peminjaman'] ?></td>
        <td class="px-4 py-3">
          <p><?= e($r['nama_pegawai']) ?></p>
          <p class="text-xs text-slate-500"><?= e($r['divisi']) ?></p>
        </td>
        <td class="px-4 py-3">
          <p class="font-medium text-slate-900"><?= e($r['nama_barang']) ?></p>
          <p class="text-xs text-slate-500"><?= e($r['kode_aset']) ?></p>
        </td>
        <td class="whitespace-nowrap px-4 py-3 text-slate-600"><?= e($tgl($r['tgl_pinjam'])) ?></td>
        <td class="whitespace-nowrap px-4 py-3 text-slate-600"><?= e($tgl($r['tgl_rencana_kembali'])) ?></td>
        <td class="whitespace-nowrap px-4 py-3 text-slate-600"><?= e($tgl($r['tgl_kembali'])) ?></td>
        <td class="px-4 py-3 capitalize text-slate-600"><?= e($r['kondisi_kembali'] ?? '-') ?></td>
        <td class="whitespace-nowrap px-4 py-3 text-right">
          <?= $r['denda'] === null ? '-' : 'Rp ' . number_format((float)$r['denda'], 0, ',', '.') ?>
        </td>
        <td class="px-4 py-3">
          <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold <?= $warna ?>"><?= e($label) ?></span>
        </td>
        <td class="px-4 py-3 text-slate-600"><?= e($r['dicatat_oleh']) ?></td>
        <td class="px-4 py-3 text-slate-600"><?= e($r['diterima_oleh'] ?? '-') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>