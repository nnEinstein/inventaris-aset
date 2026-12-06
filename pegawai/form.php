<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$id     = (int)($_GET['id'] ?? 0);   // 0 = tambah, >0 = ubah
$nip    = '';
$nama   = '';
$divisi = '';
$noHp   = '';
$email  = '';
$error  = '';

// Mode ubah: ambil data lama
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM pegawai WHERE id_pegawai = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => 'Data tidak ditemukan.'];
        header('Location: index.php');
        exit;
    }
    $nip    = $row['nip'];
    $nama   = $row['nama_pegawai'];
    $divisi = $row['divisi'];
    $noHp   = $row['no_hp'] ?? '';
    $email  = $row['email'] ?? '';
}

// Form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nip    = trim($_POST['nip'] ?? '');
    $nama   = trim($_POST['nama_pegawai'] ?? '');
    $divisi = trim($_POST['divisi'] ?? '');
    $noHp   = trim($_POST['no_hp'] ?? '');
    $email  = trim($_POST['email'] ?? '');

    if ($nip === '' || $nama === '' || $divisi === '') {
        $error = 'NIP, nama, dan divisi wajib diisi.';
    } elseif (!preg_match('/^\d{1,20}$/', $nip)) {
        $error = 'NIP harus berupa angka (maksimal 20 digit).';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama maksimal 100 karakter.';
    } elseif (strlen($divisi) > 50) {
        $error = 'Divisi maksimal 50 karakter.';
    } elseif ($noHp !== '' && !preg_match('/^\+?\d{8,14}$/', $noHp)) {
        $error = 'No. HP harus berupa angka (8-14 digit), boleh diawali +.';
    } elseif ($email !== '' && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $error = 'Format email tidak valid.';
    } else {
        try {
            $noHpDb  = ($noHp === '')  ? null : $noHp;
            $emailDb = ($email === '') ? null : $email;

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE pegawai SET nip = ?, nama_pegawai = ?, divisi = ?, no_hp = ?, email = ?
                     WHERE id_pegawai = ?'
                );
                $stmt->execute([$nip, $nama, $divisi, $noHpDb, $emailDb, $id]);
                $teks = 'Data pegawai berhasil diubah.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO pegawai (nip, nama_pegawai, divisi, no_hp, email) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$nip, $nama, $divisi, $noHpDb, $emailDb]);
                $teks = 'Pegawai berhasil ditambahkan.';
            }

            $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => $teks];
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            // 1062 = nilai UNIQUE kembar (NIP)
            $error = ($ex->errorInfo[1] ?? 0) == 1062
                ? 'NIP sudah terdaftar.'
                : 'Terjadi kesalahan saat menyimpan data.';
        }
    }
}

$judul   = $id > 0 ? 'Ubah Pegawai' : 'Tambah Pegawai';
$halaman = 'pegawai';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-lg">
  <h1 class="mb-5 text-2xl font-bold text-slate-900"><?= e($judul) ?></h1>

  <?php if ($error): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
    <div>
      <label for="nip" class="mb-1 block text-sm font-medium text-slate-700">NIP</label>
      <input id="nip" name="nip" type="text" inputmode="numeric" required maxlength="20" autofocus
             value="<?= e($nip) ?>"
             class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
    </div>

    <div>
      <label for="nama_pegawai" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap</label>
      <input id="nama_pegawai" name="nama_pegawai" type="text" required maxlength="100"
             value="<?= e($nama) ?>"
             class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
    </div>

    <div>
      <label for="divisi" class="mb-1 block text-sm font-medium text-slate-700">Divisi</label>
      <input id="divisi" name="divisi" type="text" required maxlength="50"
             value="<?= e($divisi) ?>"
             class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="no_hp" class="mb-1 block text-sm font-medium text-slate-700">No. HP <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="no_hp" name="no_hp" type="tel" maxlength="15"
               value="<?= e($noHp) ?>"
               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
      </div>
      <div>
        <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="email" name="email" type="email" maxlength="100"
               value="<?= e($email) ?>"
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