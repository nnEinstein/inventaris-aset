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
    'SELECT b.id_barang, b.kode_aset, b.nama_barang, b.gambar, b.kondisi, b.status,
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

<?php if (!$data): ?>
  <div class="rounded-xl border border-slate-200 bg-white px-4 py-8 text-center text-slate-500">Belum ada barang.</div>
<?php endif; ?>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
  <?php foreach ($data as $b):
    [$teksStatus, $warna] = $labelStatus[$b['status']]; ?>
  <div class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white">

    <?php if ($b['gambar']): ?>
      <img src="<?= BASE_URL ?>/assets/uploads/barang/<?= e($b['gambar']) ?>"
           alt="<?= e($b['nama_barang']) ?>" loading="lazy" class="h-44 w-full object-cover">
    <?php else: ?>
      <div class="flex h-44 w-full items-center justify-center bg-slate-100 text-slate-400">
        <i data-lucide="image" class="h-10 w-10"></i>
      </div>
    <?php endif; ?>

    <div class="flex flex-1 flex-col p-4">
      <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-medium text-slate-500"><?= e($b['kode_aset']) ?></span>
        <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold <?= $warna ?>"><?= e($teksStatus) ?></span>
      </div>

      <h2 class="mt-2 font-semibold text-slate-900"><?= e($b['nama_barang']) ?></h2>

      <div class="mt-1 space-y-0.5 text-sm text-slate-600">
        <p><?= e($b['nama_kategori']) ?> &middot; <?= e($b['nama_lokasi']) ?></p>
        <p>Kondisi: <?= e(ucfirst($b['kondisi'])) ?></p>
      </div>

      <div class="mt-auto flex justify-end gap-2 pt-4">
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
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>