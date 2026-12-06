<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$judul   = 'Kategori';
$halaman = 'kategori';
$isAdmin = $_SESSION['user']['role'] === 'admin';

$data = $pdo->query(
    'SELECT k.id_kategori, k.nama_kategori, k.keterangan,
            COUNT(b.id_barang) AS jumlah_barang
     FROM kategori_barang k
     LEFT JOIN barang b ON b.id_kategori = k.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori, k.keterangan
     ORDER BY k.nama_kategori'
)->fetchAll();

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
  <h1 class="text-2xl font-bold text-slate-900">Kategori</h1>
  <a href="form.php"
     class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
    <i data-lucide="plus" class="h-4 w-4"></i> Tambah Kategori
  </a>
</div>

<?php if ($pesan): ?>
  <div class="mb-4 rounded-lg border px-4 py-3 text-sm
       <?= $pesan['tipe'] === 'sukses' ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700' ?>">
    <?= e($pesan['teks']) ?>
  </div>
<?php endif; ?>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
  <table class="w-full min-w-[560px] text-left text-sm">
    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
      <tr>
        <th class="px-4 py-3">No</th>
        <th class="px-4 py-3">Nama Kategori</th>
        <th class="px-4 py-3">Keterangan</th>
        <th class="px-4 py-3">Jumlah Barang</th>
        <th class="px-4 py-3 text-right">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (!$data): ?>
        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada kategori.</td></tr>
      <?php endif; ?>

      <?php foreach ($data as $i => $k): ?>
      <tr>
        <td class="px-4 py-3"><?= $i + 1 ?></td>
        <td class="px-4 py-3 font-medium text-slate-900"><?= e($k['nama_kategori']) ?></td>
        <td class="px-4 py-3 text-slate-600"><?= e($k['keterangan']) ?></td>
        <td class="px-4 py-3"><?= (int)$k['jumlah_barang'] ?></td>
        <td class="px-4 py-3">
          <div class="flex justify-end gap-2">
            <a href="form.php?id=<?= (int)$k['id_kategori'] ?>"
               class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Ubah</a>

            <?php if ($isAdmin): ?>
            <form method="post" action="hapus.php" onsubmit="return confirm('Hapus kategori ini?')">
              <input type="hidden" name="id" value="<?= (int)$k['id_kategori'] ?>">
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