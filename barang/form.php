<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$id          = (int)($_GET['id'] ?? 0);   // 0 = tambah, >0 = ubah
$kode        = '';
$nama        = '';
$idKategori  = 0;
$idLokasi    = 0;
$kondisi     = 'baik';
$status      = 'tersedia';
$statusLama  = 'tersedia';
$tgl         = '';
$nilai       = '';
$gambar      = null;
$error       = '';

$kondisiValid = ['baik', 'rusak ringan', 'rusak berat'];

// Isi pilihan dropdown dari database
$daftarKategori = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori_barang ORDER BY nama_kategori')->fetchAll();
$daftarLokasi   = $pdo->query('SELECT id_lokasi, nama_lokasi FROM lokasi ORDER BY nama_lokasi')->fetchAll();

// Mode ubah: ambil data lama
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM barang WHERE id_barang = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => 'Data tidak ditemukan.'];
        header('Location: index.php');
        exit;
    }
    $kode       = $row['kode_aset'];
    $nama       = $row['nama_barang'];
    $idKategori = (int)$row['id_kategori'];
    $idLokasi   = (int)$row['id_lokasi'];
    $kondisi    = $row['kondisi'];
    $status     = $statusLama = $row['status'];
    $tgl        = $row['tgl_perolehan'] ?? '';
    $nilai      = $row['nilai_perolehan'] === null ? '' : (string)$row['nilai_perolehan'];
    $gambar     = $row['gambar'];
}

// Form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode       = strtoupper(trim($_POST['kode_aset'] ?? ''));
    $nama       = trim($_POST['nama_barang'] ?? '');
    $idKategori = (int)($_POST['id_kategori'] ?? 0);
    $idLokasi   = (int)($_POST['id_lokasi'] ?? 0);
    $kondisi    = $_POST['kondisi'] ?? '';
    $tgl        = trim($_POST['tgl_perolehan'] ?? '');
    $nilai      = trim($_POST['nilai_perolehan'] ?? '');

    // Status: barang yang sedang dipinjam tidak boleh diubah manual
    if ($id === 0)                      $status = 'tersedia';
    elseif ($statusLama === 'dipinjam') $status = 'dipinjam';
    else                                $status = $_POST['status'] ?? '';

    $tglDate = DateTime::createFromFormat('Y-m-d', $tgl);

    if ($kode === '' || $nama === '') {
        $error = 'Kode aset dan nama barang wajib diisi.';
    } elseif (!preg_match('/^[A-Z0-9-]{1,20}$/', $kode)) {
        $error = 'Kode aset hanya boleh huruf, angka, dan tanda minus (maksimal 20 karakter).';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama barang maksimal 100 karakter.';
    } elseif ($idKategori <= 0 || $idLokasi <= 0) {
        $error = 'Kategori dan lokasi wajib dipilih.';
    } elseif (!in_array($kondisi, $kondisiValid, true)) {
        $error = 'Kondisi tidak valid.';
    } elseif (!in_array($status, ['tersedia', 'dipinjam', 'perawatan'], true)) {
        $error = 'Status tidak valid.';
    } elseif ($tgl !== '' && !($tglDate && $tglDate->format('Y-m-d') === $tgl)) {
        $error = 'Tanggal perolehan tidak valid.';
    } elseif ($nilai !== '' && (!is_numeric($nilai) || $nilai < 0 || $nilai > 9999999999)) {
        $error = 'Nilai perolehan harus berupa angka 0 atau lebih.';
    } else {
        $folder     = __DIR__ . '/../assets/uploads/barang/';
        $gambarBaru = null;

        try {
            $tglDb    = ($tgl === '')   ? null : $tgl;
            $nilaiDb  = ($nilai === '') ? null : $nilai;
            $gambarDb = $gambar;   // default: tetap gambar lama

            // Proses upload kalau ada file yang dipilih
            $file = $_FILES['gambar'] ?? null;
            if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
                    throw new RuntimeException('Gambar gagal diunggah. Ukuran maksimal 2 MB.');
                }
                $tipe = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $mime = mime_content_type($file['tmp_name']);
                if (!isset($tipe[$mime])) {
                    throw new RuntimeException('Gambar harus JPG, PNG, atau WEBP.');
                }
                $namaFile = bin2hex(random_bytes(16)) . '.' . $tipe[$mime];
                if (!move_uploaded_file($file['tmp_name'], $folder . $namaFile)) {
                    throw new RuntimeException('Gambar tidak bisa disimpan. Cek izin folder.');
                }
                $gambarBaru = $gambarDb = $namaFile;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE barang
                     SET kode_aset = ?, nama_barang = ?, gambar = ?, id_kategori = ?, id_lokasi = ?,
                         kondisi = ?, status = ?, tgl_perolehan = ?, nilai_perolehan = ?
                     WHERE id_barang = ?'
                );
                $stmt->execute([$kode, $nama, $gambarDb, $idKategori, $idLokasi, $kondisi, $status, $tglDb, $nilaiDb, $id]);
                $teks = 'Barang berhasil diubah.';

                // Hapus gambar lama kalau sudah diganti
                if ($gambarBaru && $gambar && is_file($folder . $gambar)) {
                    unlink($folder . $gambar);
                }
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO barang (kode_aset, nama_barang, gambar, id_kategori, id_lokasi, kondisi, status, tgl_perolehan, nilai_perolehan)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$kode, $nama, $gambarDb, $idKategori, $idLokasi, $kondisi, $status, $tglDb, $nilaiDb]);
                $teks = 'Barang berhasil ditambahkan.';
            }

            $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => $teks];
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            // Database gagal: buang file yang terlanjur diunggah
            if ($gambarBaru) unlink($folder . $gambarBaru);

            $kodeError = $ex->errorInfo[1] ?? 0;
            if ($kodeError == 1062)      $error = 'Kode aset sudah dipakai barang lain.';
            elseif ($kodeError == 1452)  $error = 'Kategori atau lokasi tidak valid.';
            else                         $error = 'Terjadi kesalahan saat menyimpan data.';
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

$judul   = $id > 0 ? 'Ubah Barang' : 'Tambah Barang';
$halaman = 'barang';

// Gaya input dipakai berulang, jadi disimpan di satu variabel
$inp = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30';

require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-2xl">
  <h1 class="mb-5 text-2xl font-bold text-slate-900"><?= e($judul) ?></h1>

  <?php if ($error): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="kode_aset" class="mb-1 block text-sm font-medium text-slate-700">Kode Aset</label>
        <input id="kode_aset" name="kode_aset" type="text" required maxlength="20" autofocus
               value="<?= e($kode) ?>" placeholder="AST-009" class="<?= $inp ?> uppercase">
      </div>
      <div>
        <label for="nama_barang" class="mb-1 block text-sm font-medium text-slate-700">Nama Barang</label>
        <input id="nama_barang" name="nama_barang" type="text" required maxlength="100"
               value="<?= e($nama) ?>" class="<?= $inp ?>">
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="id_kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
        <select id="id_kategori" name="id_kategori" required class="<?= $inp ?>">
          <option value="">- Pilih kategori -</option>
          <?php foreach ($daftarKategori as $k): ?>
            <option value="<?= (int)$k['id_kategori'] ?>" <?= $idKategori === (int)$k['id_kategori'] ? 'selected' : '' ?>>
              <?= e($k['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="id_lokasi" class="mb-1 block text-sm font-medium text-slate-700">Lokasi</label>
        <select id="id_lokasi" name="id_lokasi" required class="<?= $inp ?>">
          <option value="">- Pilih lokasi -</option>
          <?php foreach ($daftarLokasi as $l): ?>
            <option value="<?= (int)$l['id_lokasi'] ?>" <?= $idLokasi === (int)$l['id_lokasi'] ? 'selected' : '' ?>>
              <?= e($l['nama_lokasi']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="kondisi" class="mb-1 block text-sm font-medium text-slate-700">Kondisi</label>
        <select id="kondisi" name="kondisi" required class="<?= $inp ?>">
          <?php foreach ($kondisiValid as $kv): ?>
            <option value="<?= e($kv) ?>" <?= $kondisi === $kv ? 'selected' : '' ?>><?= e(ucfirst($kv)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if ($id > 0): ?>
      <div>
        <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
        <?php if ($statusLama === 'dipinjam'): ?>
          <input type="text" value="Sedang Dipinjam" disabled class="<?= $inp ?> bg-slate-100 text-slate-500">
          <p class="mt-1 text-xs text-slate-500">Status berubah otomatis saat barang dikembalikan.</p>
        <?php else: ?>
          <select id="status" name="status" class="<?= $inp ?>">
            <option value="tersedia"  <?= $status === 'tersedia'  ? 'selected' : '' ?>>Tersedia</option>
            <option value="perawatan" <?= $status === 'perawatan' ? 'selected' : '' ?>>Dalam Perawatan</option>
          </select>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="tgl_perolehan" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Perolehan <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="tgl_perolehan" name="tgl_perolehan" type="date" value="<?= e($tgl) ?>" class="<?= $inp ?>">
      </div>
      <div>
        <label for="nilai_perolehan" class="mb-1 block text-sm font-medium text-slate-700">Nilai Perolehan (Rp) <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="nilai_perolehan" name="nilai_perolehan" type="number" min="0" step="0.01"
               value="<?= e($nilai) ?>" class="<?= $inp ?>">
      </div>
    </div>

    <div>
      <label for="gambar" class="mb-1 block text-sm font-medium text-slate-700">Gambar <span class="font-normal text-slate-400">(opsional, maks. 2 MB)</span></label>
      <?php if ($gambar): ?>
        <img src="<?= BASE_URL ?>/assets/uploads/barang/<?= e($gambar) ?>" alt="Gambar barang"
            class="mb-2 h-32 w-32 rounded-lg object-cover">
      <?php endif; ?>
      <input id="gambar" name="gambar" type="file" accept="image/jpeg,image/png,image/webp" class="<?= $inp ?>">
    </div>

    <div class="flex justify-end gap-2 pt-2">
      <a href="index.php" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
      <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>