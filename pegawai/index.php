<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$judul   = 'Data Pegawai';
$halaman = 'pegawai';
$isAdmin = $_SESSION['user']['role'] === 'admin';

$data = $pdo->query(
    'SELECT p.id_pegawai, p.nip, p.nama_pegawai, p.divisi, p.no_hp, p.email,
            COUNT(m.id_peminjaman) AS jumlah_pinjam
     FROM pegawai p
     LEFT JOIN peminjaman m ON m.id_pegawai = p.id_pegawai
     GROUP BY p.id_pegawai, p.nip, p.nama_pegawai, p.divisi, p.no_hp, p.email
     ORDER BY p.nama_pegawai'
)->fetchAll();

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
  <h1 class="text-2xl font-bold text-slate-900">Data Pegawai</h1>
  <a href="form.php"
     class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
    <i data-lucide="plus" class="h-4 w-4"></i> Tambah Pegawai
  </a>
</div>

<?php if ($pesan): ?>
  <div class="mb-4 rounded-lg border px-4 py-3 text-sm
       <?= $pesan['tipe'] === 'sukses' ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700' ?>">
    <?= e($pesan['teks']) ?>
  </div>
<?php endif; ?>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
  <table class="w-full min-w-[760px] text-left text-sm">
    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
      <tr>
        <th class="px-4 py-3">No</th>
        <th class="px-4 py-3">NIP</th>
        <th class="px-4 py-3">Nama</th>
        <th class="px-4 py-3">Divisi</th>
        <th class="px-4 py-3">No. HP</th>
        <th class="px-4 py-3">Peminjaman</th>
        <th class="px-4 py-3 text-right">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (!$data): ?>
        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada data pegawai.</td></tr>
      <?php endif; ?>

      <?php foreach ($data as $i => $p): ?>
      <tr>
        <td class="px-4 py-3"><?= $i + 1 ?></td>
        <td class="px-4 py-3 text-slate-600"><?= e($p['nip']) ?></td>
        <td class="px-4 py-3">
          <p class="font-medium text-slate-900"><?= e($p['nama_pegawai']) ?></p>
          <?php if ($p['email']): ?>
            <p class="text-xs text-slate-500"><?= e($p['email']) ?></p>
          <?php endif; ?>
        </td>
        <td class="px-4 py-3 text-slate-600"><?= e($p['divisi']) ?></td>
        <td class="px-4 py-3 text-slate-600"><?= e($p['no_hp']) ?: '-' ?></td>
        <td class="px-4 py-3"><?= (int)$p['jumlah_pinjam'] ?> kali</td>
        <td class="px-4 py-3">
          <div class="flex justify-end gap-2">
            <a href="form.php?id=<?= (int)$p['id_pegawai'] ?>"
               class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Ubah</a>

            <?php if ($isAdmin): ?>
            <form method="post" action="hapus.php" onsubmit="return confirm('Hapus pegawai ini?')">
              <input type="hidden" name="id" value="<?= (int)$p['id_pegawai'] ?>">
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