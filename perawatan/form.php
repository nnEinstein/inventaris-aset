<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$id       = (int)($_GET['id'] ?? 0);   // 0 = tambah, >0 = ubah
$idBarang = 0;
$tgl      = date('Y-m-d');             // default: hari ini
$jenis    = '';
$biaya    = '0';
$ket      = '';
$error    = '';

// Isi pilihan dropdown barang
$daftarBarang = $pdo->query('SELECT id_barang, kode_aset, nama_barang FROM barang ORDER BY kode_aset')->fetchAll();

// Mode ubah: ambil data lama
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM perawatan_aset WHERE id_perawatan = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => 'Data tidak ditemukan.'];
        header('Location: index.php');
        exit;
    }
    $idBarang = (int)$row['id_barang'];
    $tgl      = $row['tgl_perawatan'];
    $jenis    = $row['jenis'];
    $biaya    = (string)$row['biaya'];
    $ket      = $row['keterangan'] ?? '';
}

// Form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idBarang = (int)($_POST['id_barang'] ?? 0);
    $tgl      = trim($_POST['tgl_perawatan'] ?? '');
    $jenis    = trim($_POST['jenis'] ?? '');
    $biaya    = trim($_POST['biaya'] ?? '');
    $ket      = trim($_POST['keterangan'] ?? '');

    $tglDate = DateTime::createFromFormat('Y-m-d', $tgl);

    if ($idBarang <= 0) {
        $error = 'Barang wajib dipilih.';
    } elseif (!($tglDate && $tglDate->format('Y-m-d') === $tgl)) {
        $error = 'Tanggal perawatan tidak valid.';
    } elseif ($jenis === '') {
        $error = 'Jenis perawatan wajib diisi.';
    } elseif (strlen($jenis) > 50) {
        $error = 'Jenis perawatan maksimal 50 karakter.';
    } elseif ($biaya === '' || !is_numeric($biaya) || $biaya < 0 || $biaya > 9999999999) {
        $error = 'Biaya harus berupa angka 0 atau lebih.';
    } elseif (strlen($ket) > 200) {
        $error = 'Keterangan maksimal 200 karakter.';
    } else {
        try {
            $ketDb = ($ket === '') ? null : $ket;

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE perawatan_aset
                     SET id_barang = ?, tgl_perawatan = ?, jenis = ?, biaya = ?, keterangan = ?
                     WHERE id_perawatan = ?'
                );
                $stmt->execute([$idBarang, $tgl, $jenis, $biaya, $ketDb, $id]);
                $teks = 'Catatan perawatan berhasil diubah.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO perawatan_aset (id_barang, id_user, tgl_perawatan, jenis, biaya, keterangan)
                    VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$idBarang, $_SESSION['user']['id'], $tgl, $jenis, $biaya, $ketDb]);
                $teks = 'Catatan perawatan berhasil ditambahkan.';
            }

            $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => $teks];
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            // 1452 = id_barang tidak ada di tabel barang (FK)
            $error = ($ex->errorInfo[1] ?? 0) == 1452
                ? 'Barang yang dipilih tidak valid.'
                : 'Terjadi kesalahan saat menyimpan data.';
        }
    }
}

$judul   = $id > 0 ? 'Ubah Perawatan' : 'Catat Perawatan';
$halaman = 'perawatan';

$inp = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30';

require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-lg">
  <h1 class="mb-5 text-2xl font-bold text-slate-900"><?= e($judul) ?></h1>

  <?php if ($error): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">

    <div>
      <label for="id_barang" class="mb-1 block text-sm font-medium text-slate-700">Barang</label>
      <select id="id_barang" name="id_barang" required autofocus class="<?= $inp ?>">
        <option value="">- Pilih barang -</option>
        <?php foreach ($daftarBarang as $b): ?>
          <option value="<?= (int)$b['id_barang'] ?>" <?= $idBarang === (int)$b['id_barang'] ? 'selected' : '' ?>>
            <?= e($b['kode_aset']) ?> - <?= e($b['nama_barang']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="tgl_perawatan" class="mb-1 block text-sm font-medium text-slate-700">Tanggal</label>
        <input id="tgl_perawatan" name="tgl_perawatan" type="date" required value="<?= e($tgl) ?>" class="<?= $inp ?>">
      </div>
      <div>
        <label for="jenis" class="mb-1 block text-sm font-medium text-slate-700">Jenis Perawatan</label>
        <input id="jenis" name="jenis" type="text" required maxlength="50"
               value="<?= e($jenis) ?>" placeholder="Servis rutin, Perbaikan, ..." class="<?= $inp ?>">
      </div>
    </div>

    <div>
      <label for="biaya" class="mb-1 block text-sm font-medium text-slate-700">Biaya (Rp)</label>
      <input id="biaya" name="biaya" type="number" required min="0" step="0.01"
             value="<?= e($biaya) ?>" class="<?= $inp ?>">
    </div>

    <div>
      <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan <span class="font-normal text-slate-400">(opsional)</span></label>
      <textarea id="keterangan" name="keterangan" rows="3" maxlength="200" class="<?= $inp ?>"><?= e($ket) ?></textarea>
    </div>

    <div class="flex justify-end gap-2 pt-2">
      <a href="index.php" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
      <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>