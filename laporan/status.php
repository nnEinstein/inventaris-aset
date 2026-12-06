<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$judul   = 'Riwayat Status Barang';
$halaman = 'statusbarang';

$perHalaman = 20;
$idBarang   = (int)($_GET['barang'] ?? 0);
$statusBaru = $_GET['status'] ?? 'semua';
if (!in_array($statusBaru, ['semua', 'tersedia', 'dipinjam', 'perawatan'], true)) {
    $statusBaru = 'semua';
}
$hal = max(1, (int)($_GET['hal'] ?? 1));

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

// Filter
$where = ' WHERE 1 = 1';
$param = [];
if ($idBarang > 0) {
    $where  .= ' AND l.id_barang = ?';
    $param[] = $idBarang;
}
if ($statusBaru !== 'semua') {
    $where  .= ' AND l.status_baru = ?';
    $param[] = $statusBaru;
}

// Hitung total untuk halaman
$stmt = $pdo->prepare('SELECT COUNT(*) FROM log_status_aset l' . $where);
$stmt->execute($param);
$total     = (int)$stmt->fetchColumn();
$jumlahHal = max(1, (int)ceil($total / $perHalaman));
if ($hal > $jumlahHal) $hal = $jumlahHal;
$offset = ($hal - 1) * $perHalaman;

// Ambil data satu halaman (LIMIT/OFFSET sudah berupa angka bulat)
$stmt = $pdo->prepare(
    'SELECT l.waktu, l.status_lama, l.status_baru, b.kode_aset, b.nama_barang
     FROM log_status_aset l
     JOIN barang b ON b.id_barang = l.id_barang' . $where .
    ' ORDER BY l.waktu DESC, l.id_log DESC
     LIMIT ' . $perHalaman . ' OFFSET ' . $offset
);
$stmt->execute($param);
$data = $stmt->fetchAll();

$daftarBarang = $pdo->query('SELECT id_barang, kode_aset, nama_barang FROM barang ORDER BY kode_aset')->fetchAll();

// Alamat halaman lain dengan filter yang sama
$url = function (int $h) use ($idBarang, $statusBaru): string {
    return '?' . http_build_query(array_filter([
        'barang' => $idBarang ?: null,
        'status' => $statusBaru !== 'semua' ? $statusBaru : null,
        'hal'    => $h,
    ]));
};

$inp = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30';

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5">
  <h1 class="text-2xl font-bold text-slate-900">Riwayat Status Barang</h1>
  <p class="mt-1 text-sm text-slate-500">Catatan setiap perubahan status barang (tersedia, dipinjam, perawatan).</p>
</div>

<!-- Filter -->
<form method="get" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
  <div class="flex-1">
    <label for="barang" class="mb-1 block text-sm font-medium text-slate-700">Barang</label>
    <select id="barang" name="barang" class="<?= $inp ?>">
      <option value="0">Semua barang</option>
      <?php foreach ($daftarBarang as $b): ?>
        <option value="<?= (int)$b['id_barang'] ?>" <?= $idBarang === (int)$b['id_barang'] ? 'selected' : '' ?>>
          <?= e($b['kode_aset']) ?> - <?= e($b['nama_barang']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status baru</label>
    <select id="status" name="status" class="<?= $inp ?>">
      <option value="semua"     <?= $statusBaru === 'semua'     ? 'selected' : '' ?>>Semua</option>
      <option value="tersedia"  <?= $statusBaru === 'tersedia'  ? 'selected' : '' ?>>Tersedia</option>
      <option value="dipinjam"  <?= $statusBaru === 'dipinjam'  ? 'selected' : '' ?>>Sedang Dipinjam</option>
      <option value="perawatan" <?= $statusBaru === 'perawatan' ? 'selected' : '' ?>>Dalam Perawatan</option>
    </select>
  </div>
  <div class="flex gap-2">
    <button type="submit"
            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
      <i data-lucide="search" class="h-4 w-4"></i> Terapkan
    </button>
    <?php if ($idBarang > 0 || $statusBaru !== 'semua'): ?>
      <a href="status.php" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
    <?php endif; ?>
  </div>
</form>

<p class="mb-3 text-sm text-slate-600"><?= $total ?> perubahan tercatat</p>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
  <table class="w-full min-w-[680px] text-left text-sm">
    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
      <tr>
        <th class="px-4 py-3">Waktu</th>
        <th class="px-4 py-3">Barang</th>
        <th class="px-4 py-3">Perubahan Status</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (!$data): ?>
        <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat perubahan status.</td></tr>
      <?php endif; ?>

      <?php foreach ($data as $r): ?>
      <tr>
        <td class="whitespace-nowrap px-4 py-3 text-slate-600"><?= e(date('d-m-Y H:i', strtotime($r['waktu']))) ?></td>
        <td class="px-4 py-3">
          <p class="font-medium text-slate-900"><?= e($r['nama_barang']) ?></p>
          <p class="text-xs text-slate-500"><?= e($r['kode_aset']) ?></p>
        </td>
        <td class="px-4 py-3">
          <div class="flex flex-wrap items-center gap-2">
            <?= $badge($r['status_lama']) ?>
            <i data-lucide="arrow-right" class="h-4 w-4 text-slate-400"></i>
            <?= $badge($r['status_baru']) ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if ($jumlahHal > 1): ?>
<div class="mt-4 flex items-center justify-between text-sm">
  <p class="text-slate-600">Halaman <?= $hal ?> dari <?= $jumlahHal ?></p>
  <div class="flex gap-2">
    <?php if ($hal > 1): ?>
      <a href="<?= e($url($hal - 1)) ?>" class="rounded-lg border border-slate-300 px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Sebelumnya</a>
    <?php endif; ?>
    <?php if ($hal < $jumlahHal): ?>
      <a href="<?= e($url($hal + 1)) ?>" class="rounded-lg border border-slate-300 px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Berikutnya</a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>