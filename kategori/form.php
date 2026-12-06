<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$id    = (int)($_GET['id'] ?? 0);   // 0 = tambah, >0 = ubah
$nama  = '';
$ket   = '';
$error = '';

// Mode ubah: ambil data lama
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM kategori_barang WHERE id_kategori = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => 'Data tidak ditemukan.'];
        header('Location: index.php');
        exit;
    }
    $nama = $row['nama_kategori'];
    $ket  = $row['keterangan'] ?? '';
}

// Form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_kategori'] ?? '');
    $ket  = trim($_POST['keterangan'] ?? '');

    if ($nama === '') {
        $error = 'Nama kategori wajib diisi.';
    } elseif (strlen($nama) > 50) {
        $error = 'Nama kategori maksimal 50 karakter.';
    } else {
        try {
            $ketDb = ($ket === '') ? null : $ket;

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE kategori_barang SET nama_kategori = ?, keterangan = ? WHERE id_kategori = ?');
                $stmt->execute([$nama, $ketDb, $id]);
                $teks = 'Kategori berhasil diubah.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO kategori_barang (nama_kategori, keterangan) VALUES (?, ?)');
                $stmt->execute([$nama, $ketDb]);
                $teks = 'Kategori berhasil ditambahkan.';
            }

            $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => $teks];
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            // 1062 = nilai UNIQUE kembar
            $error = ($ex->errorInfo[1] ?? 0) == 1062
                ? 'Nama kategori sudah ada.'
                : 'Terjadi kesalahan saat menyimpan data.';
        }
    }
}

$judul   = $id > 0 ? 'Ubah Kategori' : 'Tambah Kategori';
$halaman = 'kategori';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-lg">
  <h1 class="mb-5 text-2xl font-bold text-slate-900"><?= e($judul) ?></h1>

  <?php if ($error): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
    <div>
      <label for="nama_kategori" class="mb-1 block text-sm font-medium text-slate-700">Nama Kategori</label>
      <input id="nama_kategori" name="nama_kategori" type="text" required maxlength="50" autofocus
             value="<?= e($nama) ?>"
             class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
    </div>

    <div>
      <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan <span class="font-normal text-slate-400">(opsional)</span></label>
      <textarea id="keterangan" name="keterangan" rows="3" maxlength="150"
                class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30"><?= e($ket) ?></textarea>
    </div>

    <div class="flex justify-end gap-2 pt-2">
      <a href="index.php" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
      <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>