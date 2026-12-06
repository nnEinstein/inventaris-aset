<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

// Halaman ini khusus admin
if ($_SESSION['user']['role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$id       = (int)($_GET['id'] ?? 0);   // 0 = tambah, >0 = ubah
$diriSendiri = ($id === (int)$_SESSION['user']['id']);

$username = '';
$nama     = '';
$role     = 'petugas';
$aktif    = 1;
$error    = '';

// Mode ubah: ambil data lama (password TIDAK diambil)
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT username, nama_lengkap, role, aktif FROM users WHERE id_user = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => 'Data tidak ditemukan.'];
        header('Location: index.php');
        exit;
    }
    $username = $row['username'];
    $nama     = $row['nama_lengkap'];
    $role     = $row['role'];
    $aktif    = (int)$row['aktif'];
}

// Form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim($_POST['username'] ?? '');
    $nama       = trim($_POST['nama_lengkap'] ?? '');
    $role       = $_POST['role'] ?? '';
    $aktif      = isset($_POST['aktif']) ? 1 : 0;
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    // Admin tidak boleh menurunkan atau menonaktifkan akunnya sendiri
    if ($diriSendiri) {
        $role  = 'admin';
        $aktif = 1;
    }

    $perluPassword = ($id === 0 || $password !== '');   // wajib saat tambah, opsional saat ubah

    if ($username === '' || $nama === '') {
        $error = 'Username dan nama lengkap wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9._]{3,30}$/', $username)) {
        $error = 'Username 3-30 karakter: huruf, angka, titik, atau garis bawah.';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama lengkap maksimal 100 karakter.';
    } elseif (!in_array($role, ['admin', 'petugas'], true)) {
        $error = 'Role tidak valid.';
    } elseif ($perluPassword && strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($perluPassword && strlen($password) > 72) {
        $error = 'Password maksimal 72 karakter.';
    } elseif ($perluPassword && $password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        try {
            if ($id > 0) {
                if ($password !== '') {
                    $stmt = $pdo->prepare(
                        'UPDATE users SET username = ?, nama_lengkap = ?, role = ?, aktif = ?, password_hash = ?
                         WHERE id_user = ?'
                    );
                    $stmt->execute([$username, $nama, $role, $aktif, password_hash($password, PASSWORD_DEFAULT), $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE users SET username = ?, nama_lengkap = ?, role = ?, aktif = ? WHERE id_user = ?'
                    );
                    $stmt->execute([$username, $nama, $role, $aktif, $id]);
                }

                // Kalau yang diubah akun sendiri, perbarui nama di session
                if ($diriSendiri) {
                    $_SESSION['user']['nama'] = $nama;
                }
                $teks = 'Akun berhasil diubah.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, password_hash, nama_lengkap, role, aktif) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $nama, $role, $aktif]);
                $teks = 'Akun berhasil ditambahkan.';
            }

            $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => $teks];
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            // 1062 = nilai UNIQUE kembar (username)
            $error = ($ex->errorInfo[1] ?? 0) == 1062
                ? 'Username sudah dipakai.'
                : 'Terjadi kesalahan saat menyimpan data.';
        }
    }
}

$judul   = $id > 0 ? 'Ubah Akun' : 'Tambah Akun';
$halaman = 'akun';

$inp = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30';

require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-lg">
  <h1 class="mb-5 text-2xl font-bold text-slate-900"><?= e($judul) ?></h1>

  <?php if ($error): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" autocomplete="off" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="username" class="mb-1 block text-sm font-medium text-slate-700">Username</label>
        <input id="username" name="username" type="text" required maxlength="30" autofocus
               value="<?= e($username) ?>" class="<?= $inp ?>">
      </div>
      <div>
        <label for="nama_lengkap" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap</label>
        <input id="nama_lengkap" name="nama_lengkap" type="text" required maxlength="100"
               value="<?= e($nama) ?>" class="<?= $inp ?>">
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="role" class="mb-1 block text-sm font-medium text-slate-700">Role</label>
        <select id="role" name="role" <?= $diriSendiri ? 'disabled' : '' ?>
                class="<?= $inp ?> <?= $diriSendiri ? 'bg-slate-100 text-slate-500' : '' ?>">
          <option value="petugas" <?= $role === 'petugas' ? 'selected' : '' ?>>Petugas</option>
          <option value="admin"   <?= $role === 'admin'   ? 'selected' : '' ?>>Admin</option>
        </select>
      </div>
      <div class="flex items-end">
        <label class="flex items-center gap-2 pb-3 text-sm font-medium text-slate-700">
          <input type="checkbox" name="aktif" value="1" <?= $aktif ? 'checked' : '' ?> <?= $diriSendiri ? 'disabled' : '' ?>
                 class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
          Akun aktif
        </label>
      </div>
    </div>

    <?php if ($diriSendiri): ?>
      <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
        Ini akun Anda sendiri. Role dan status aktif dikunci supaya Anda tidak terkunci dari aplikasi.
      </p>
    <?php endif; ?>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
          <?= $id > 0 ? 'Password Baru' : 'Password' ?>
        </label>
        <input id="password" name="password" type="password" maxlength="72" autocomplete="new-password"
               <?= $id === 0 ? 'required' : '' ?> class="<?= $inp ?>">
      </div>
      <div>
        <label for="konfirmasi" class="mb-1 block text-sm font-medium text-slate-700">Ulangi Password</label>
        <input id="konfirmasi" name="konfirmasi" type="password" maxlength="72" autocomplete="new-password"
               <?= $id === 0 ? 'required' : '' ?> class="<?= $inp ?>">
      </div>
    </div>
    <p class="-mt-2 text-xs text-slate-500">
      <?= $id > 0 ? 'Kosongkan jika password tidak ingin diganti. ' : '' ?>Minimal 8 karakter.
    </p>

    <div class="flex justify-end gap-2 pt-2">
      <a href="index.php" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
      <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>