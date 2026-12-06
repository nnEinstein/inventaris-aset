<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$judul   = 'Daftar Barang';
$halaman = 'barang';
$isAdmin = $_SESSION['user']['role'] === 'admin';

// Tampilan status: [teks, warna]
$labelStatus = [
    'tersedia'  => ['Tersedia',        'bg-green-100 text-green-700'],
    'dipinjam'  => ['Sedang Dipinjam', 'bg-amber-100 text-amber-700'],
    'perawatan' => ['Dalam Perawatan', 'bg-red-100 text-red-700'],
];

$data = $pdo->query(
    'SELECT b.id_barang, b.kode_aset, b.nama_barang, b.kondisi, b.status,
            k.nama_kategori, l.nama_lokasi
     FROM barang b
     JOIN kategori_barang k ON k.id_kategori = b.id_kategori
     JOIN lokasi l          ON l.id_lokasi   = b.id_lokasi
     ORDER BY b.kode_aset'
)->fetchAll();

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
  <h1 class="text-2xl font-bold text-slate-900">Daftar Barang</h1>
  <a href="form.php"
     class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
    <i data-lucide="plus" class="h-4 w-4"></i> Tambah Barang
  </a>
</div>

<?php if ($pesan): ?>
  <div class="mb-4 rounded-lg border px-4 py-3 text-sm
       <?= $pesan['tipe'] === 'sukses' ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700' ?>">
    <?= e($pesan['teks']) ?>
  </div>
<?php endif; ?>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
  <table class="w-full min-w-[860px] text-left text-sm">
    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
      <tr>
        <th class="px-4 py-3">Kode</th>
        <th class="px-4 py-3">Nama Barang</th>
        <th class="px-4 py-3">Kategori</th>
        <th class="px-4 py-3">Lokasi</th>
        <th class="px-4 py-3">Kondisi</th>
        <th class="px-4 py-3">Status</th>
        <th class="px-4 py-3 text-right">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (!$data): ?>
        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada barang.</td></tr>
      <?php endif; ?>

      <?php foreach ($data as $b):
        [$teksStatus, $warna] = $labelStatus[$b['status']]; ?>
      <tr>
        <td class="px-4 py-3 font-medium text-slate-900"><?= e($b['kode_aset']) ?></td>
        <td class="px-4 py-3"><?= e($b['nama_barang']) ?></td>
        <td class="px-4 py-3 text-slate-600"><?= e($b['nama_kategori']) ?></td>
        <td class="px-4 py-3 text-slate-600"><?= e($b['nama_lokasi']) ?></td>
        <td class="px-4 py-3 text-slate-600"><?= e(ucfirst($b['kondisi'])) ?></td>
        <td class="px-4 py-3">
          <span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $warna ?>"><?= e($teksStatus) ?></span>
        </td>
        <td class="px-4 py-3">
          <div class="flex justify-end gap-2">
            <a href="form.php?id=<?= (int)$b['id_barang'] ?>"
               class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Ubah</a>

            <?php if ($isAdmin): ?>
            <form method="post" action="hapus.php" onsubmit="return confirm('Hapus barang ini?')">
              <input type="hidden" name="id" value="<?= (int)$b['id_barang'] ?>">
              <button type="submit"
                      class="rounded-md border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">Hapus</button>
            </form>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>