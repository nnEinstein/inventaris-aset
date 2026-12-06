<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$id     = (int)($_GET['id'] ?? 0);   // 0 = tambah, >0 = ubah
$nama   = '';
$gedung = '';
$lantai = '';
$error  = '';

// Mode ubah: ambil data lama
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM lokasi WHERE id_lokasi = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => 'Data tidak ditemukan.'];
        header('Location: index.php');
        exit;
    }
    $nama   = $row['nama_lokasi'];
    $gedung = $row['gedung'] ?? '';
    $lantai = $row['lantai'] === null ? '' : (string)$row['lantai'];
}

// Form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama_lokasi'] ?? '');
    $gedung = trim($_POST['gedung'] ?? '');
    $lantai = trim($_POST['lantai'] ?? '');

    if ($nama === '') {
        $error = 'Nama lokasi wajib diisi.';
    } elseif (strlen($nama) > 80) {
        $error = 'Nama lokasi maksimal 80 karakter.';
    } elseif (strlen($gedung) > 50) {
        $error = 'Nama gedung maksimal 50 karakter.';
    } elseif ($lantai !== '' && (!preg_match('/^-?\d{1,3}$/', $lantai) || (int)$lantai < -5 || (int)$lantai > 100)) {
        $error = 'Lantai harus berupa angka antara -5 dan 100.';
    } else {
        try {
            $gedungDb = ($gedung === '') ? null : $gedung;
            $lantaiDb = ($lantai === '') ? null : (int)$lantai;

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE lokasi SET nama_lokasi = ?, gedung = ?, lantai = ? WHERE id_lokasi = ?');
                $stmt->execute([$nama, $gedungDb, $lantaiDb, $id]);
                $teks = 'Lokasi berhasil diubah.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO lokasi (nama_lokasi, gedung, lantai) VALUES (?, ?, ?)');
                $stmt->execute([$nama, $gedungDb, $lantaiDb]);
                $teks = 'Lokasi berhasil ditambahkan.';
            }

            $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => $teks];
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            // 1062 = nilai UNIQUE kembar
            $error = ($ex->errorInfo[1] ?? 0) == 1062
                ? 'Nama lokasi sudah ada.'
                : 'Terjadi kesalahan saat menyimpan data.';
        }
    }
}

$judul   = $id > 0 ? 'Ubah Lokasi' : 'Tambah Lokasi';
$halaman = 'lokasi';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-lg">
  <h1 class="mb-5 text-2xl font-bold text-slate-900"><?= e($judul) ?></h1>

  <?php if ($error): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
    <div>
      <label for="nama_lokasi" class="mb-1 block text-sm font-medium text-slate-700">Nama Lokasi</label>
      <input id="nama_lokasi" name="nama_lokasi" type="text" required maxlength="80" autofocus
             value="<?= e($nama) ?>"
             class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="gedung" class="mb-1 block text-sm font-medium text-slate-700">Gedung <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="gedung" name="gedung" type="text" maxlength="50"
               value="<?= e($gedung) ?>"
               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
      </div>
      <div>
        <label for="lantai" class="mb-1 block text-sm font-medium text-slate-700">Lantai <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="lantai" name="lantai" type="number" min="-5" max="100" step="1"
               value="<?= e($lantai) ?>"
               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
      </div>
    </div>

    <div class="flex justify-end gap-2 pt-2">
      <a href="index.php" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
      <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>