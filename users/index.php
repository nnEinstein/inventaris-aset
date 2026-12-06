<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

// Halaman ini khusus admin
if ($_SESSION['user']['role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$judul   = 'Akun Pengguna';
$halaman = 'akun';
$idSaya  = (int)$_SESSION['user']['id'];

$data = $pdo->query(
    'SELECT id_user, username, nama_lengkap, role, aktif, dibuat_pada
     FROM users
     ORDER BY role, username'
)->fetchAll();

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);

require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
  <h1 class="text-2xl font-bold text-slate-900">Akun Pengguna</h1>
  <a href="form.php"
     class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
    <i data-lucide="plus" class="h-4 w-4"></i> Tambah Akun
  </a>
</div>

<?php if ($pesan): ?>
  <div class="mb-4 rounded-lg border px-4 py-3 text-sm
       <?= $pesan['tipe'] === 'sukses' ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700' ?>">
    <?= e($pesan['teks']) ?>
  </div>
<?php endif; ?>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
  <table class="w-full min-w-[720px] text-left text-sm">
    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
      <tr>
        <th class="px-4 py-3">Username</th>
        <th class="px-4 py-3">Nama Lengkap</th>
        <th class="px-4 py-3">Role</th>
        <th class="px-4 py-3">Status</th>
        <th class="px-4 py-3">Dibuat</th>
        <th class="px-4 py-3 text-right">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($data as $u):
        $saya = ((int)$u['id_user'] === $idSaya); ?>
      <tr>
        <td class="px-4 py-3 font-medium text-slate-900">
          <?= e($u['username']) ?>
          <?php if ($saya): ?>
            <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">Anda</span>
          <?php endif; ?>
        </td>
        <td class="px-4 py-3"><?= e($u['nama_lengkap']) ?></td>
        <td class="px-4 py-3">
          <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                <?= $u['role'] === 'admin' ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-700' ?>">
            <?= e(ucfirst($u['role'])) ?>
          </span>
        </td>
        <td class="px-4 py-3">
          <?php if ($u['aktif']): ?>
            <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">Aktif</span>
          <?php else: ?>
            <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Nonaktif</span>
          <?php endif; ?>
        </td>
        <td class="whitespace-nowrap px-4 py-3 text-slate-600"><?= e(date('d-m-Y', strtotime($u['dibuat_pada']))) ?></td>
        <td class="px-4 py-3">
          <div class="flex justify-end gap-2">
            <a href="form.php?id=<?= (int)$u['id_user'] ?>"
               class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Ubah</a>

            <?php if (!$saya): ?>
            <form method="post" action="hapus.php" onsubmit="return confirm('Hapus akun ini?')">
              <input type="hidden" name="id" value="<?= (int)$u['id_user'] ?>">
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