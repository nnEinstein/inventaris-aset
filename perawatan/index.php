<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$judul   = 'Perawatan';
$halaman = 'perawatan';

$data = $pdo->query(
    'SELECT a.id_perawatan, a.tgl_perawatan, a.jenis, a.biaya, a.keterangan,
            b.kode_aset, b.nama_barang
     FROM perawatan_aset a
     JOIN barang b ON b.id_barang = a.id_barang
     ORDER BY a.tgl_perawatan DESC, a.id_perawatan DESC'
)->fetchAll();

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
  <h1 class="text-2xl font-bold text-slate-900">Perawatan</h1>
  <a href="form.php"
     class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
    <i data-lucide="plus" class="h-4 w-4"></i> Catat Perawatan
  </a>
</div>

<?php if ($pesan): ?>
  <div class="mb-4 rounded-lg border px-4 py-3 text-sm
       <?= $pesan['tipe'] === 'sukses' ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700' ?>">
    <?= e($pesan['teks']) ?>
  </div>
<?php endif; ?>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
  <table class="w-full min-w-[800px] text-left text-sm">
    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
      <tr>
        <th class="px-4 py-3">Tanggal</th>
        <th class="px-4 py-3">Barang</th>
        <th class="px-4 py-3">Jenis</th>
        <th class="px-4 py-3 text-right">Biaya</th>
        <th class="px-4 py-3">Keterangan</th>
        <th class="px-4 py-3 text-right">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (!$data): ?>
        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada catatan perawatan.</td></tr>
      <?php endif; ?>

      <?php foreach ($data as $p): ?>
      <tr>
        <td class="whitespace-nowrap px-4 py-3 text-slate-600"><?= e(date('d-m-Y', strtotime($p['tgl_perawatan']))) ?></td>
        <td class="px-4 py-3">
          <p class="font-medium text-slate-900"><?= e($p['nama_barang']) ?></p>
          <p class="text-xs text-slate-500"><?= e($p['kode_aset']) ?></p>
        </td>
        <td class="px-4 py-3"><?= e($p['jenis']) ?></td>
        <td class="whitespace-nowrap px-4 py-3 text-right">Rp <?= number_format((float)$p['biaya'], 0, ',', '.') ?></td>
        <td class="px-4 py-3 text-slate-600"><?= e($p['keterangan']) ?: '-' ?></td>
        <td class="px-4 py-3">
          <div class="flex justify-end gap-2">
            <a href="form.php?id=<?= (int)$p['id_perawatan'] ?>"
               class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Ubah</a>

            <form method="post" action="hapus.php" onsubmit="return confirm('Hapus catatan perawatan ini?')">
              <input type="hidden" name="id" value="<?= (int)$p['id_perawatan'] ?>">
              <button type="submit"
                      class="rounded-md border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>