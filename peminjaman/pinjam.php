<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$judul   = 'Pinjam Barang';
$halaman = 'pinjam';

$idPegawai  = 0;
$tglPinjam  = date('Y-m-d');                          // default: hari ini
$tglKembali = date('Y-m-d', strtotime('+3 days'));    // default: 3 hari lagi
$keperluan  = '';
$dipilih    = [];                                     // id barang yang dicentang
$error      = '';

// Fungsi kecil untuk mengecek format tanggal
$tanggalValid = function (string $s): bool {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
};

// Form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPegawai  = (int)($_POST['id_pegawai'] ?? 0);
    $tglPinjam  = trim($_POST['tgl_pinjam'] ?? '');
    $tglKembali = trim($_POST['tgl_rencana_kembali'] ?? '');
    $keperluan  = trim($_POST['keperluan'] ?? '');
    $dipilih    = array_values(array_unique(array_filter(
        array_map('intval', (array)($_POST['barang'] ?? [])),
        fn($x) => $x > 0
    )));

    if ($idPegawai <= 0) {
        $error = 'Pegawai peminjam wajib dipilih.';
    } elseif (!$tanggalValid($tglPinjam) || !$tanggalValid($tglKembali)) {
        $error = 'Tanggal tidak valid.';
    } elseif ($tglKembali < $tglPinjam) {
        $error = 'Tanggal kembali tidak boleh sebelum tanggal pinjam.';
    } elseif (strlen($keperluan) > 200) {
        $error = 'Keperluan maksimal 200 karakter.';
    } elseif (count($dipilih) === 0) {
        $error = 'Pilih minimal satu barang.';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Header peminjaman
            $stmt = $pdo->prepare(
                'INSERT INTO peminjaman (id_pegawai, id_user, tgl_pinjam, tgl_rencana_kembali, keperluan)
                VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$idPegawai, $_SESSION['user']['id'], $tglPinjam, $tglKembali, $keperluan === '' ? null : $keperluan]);
            $idPinjam = (int)$pdo->lastInsertId();

            // 2. Tiap barang: cek status, catat detail, ubah status
            $cek    = $pdo->prepare('SELECT kode_aset, status, kondisi FROM barang WHERE id_barang = ? FOR UPDATE');
            $detail = $pdo->prepare('INSERT INTO detail_peminjaman (id_peminjaman, id_barang, kondisi_pinjam) VALUES (?, ?, ?)');
            $ubah   = $pdo->prepare("UPDATE barang SET status = 'dipinjam' WHERE id_barang = ?");

            foreach ($dipilih as $idBarang) {
                $cek->execute([$idBarang]);
                $b = $cek->fetch();

                if (!$b) {
                    throw new RuntimeException('Ada barang yang tidak ditemukan.');
                }
                if ($b['status'] !== 'tersedia') {
                    throw new RuntimeException($b['kode_aset'] . ' sudah tidak tersedia, silakan pilih ulang.');
                }
                $detail->execute([$idPinjam, $idBarang, $b['kondisi']]);
                $ubah->execute([$idBarang]);
            }

            $pdo->commit();

            $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => count($dipilih) . ' barang berhasil dipinjamkan.'];
            header('Location: pinjam.php');
            exit;
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Terjadi kesalahan saat menyimpan data.';
        }
    }
}

// Data untuk tampilan (diambil SETELAH proses simpan, supaya daftar selalu terbaru)
$daftarPegawai = $pdo->query('SELECT id_pegawai, nip, nama_pegawai, divisi FROM pegawai ORDER BY nama_pegawai')->fetchAll();

$daftarBarang = $pdo->query(
    "SELECT b.id_barang, b.kode_aset, b.nama_barang, b.kondisi, k.nama_kategori, l.nama_lokasi
     FROM barang b
     JOIN kategori_barang k ON k.id_kategori = b.id_kategori
     JOIN lokasi l          ON l.id_lokasi   = b.id_lokasi
     WHERE b.status = 'tersedia'
     ORDER BY b.kode_aset"
)->fetchAll();

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);

$inp = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30';

require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-2xl">
  <h1 class="mb-5 text-2xl font-bold text-slate-900">Pinjam Barang</h1>

  <?php if ($pesan): ?>
    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"><?= e($pesan['teks']) ?></div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">

    <div>
      <label for="id_pegawai" class="mb-1 block text-sm font-medium text-slate-700">Pegawai Peminjam</label>
      <select id="id_pegawai" name="id_pegawai" required autofocus class="<?= $inp ?>">
        <option value="">- Pilih pegawai -</option>
        <?php foreach ($daftarPegawai as $p): ?>
          <option value="<?= (int)$p['id_pegawai'] ?>" <?= $idPegawai === (int)$p['id_pegawai'] ? 'selected' : '' ?>>
            <?= e($p['nama_pegawai']) ?> (<?= e($p['divisi']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="tgl_pinjam" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Pinjam</label>
        <input id="tgl_pinjam" name="tgl_pinjam" type="date" required value="<?= e($tglPinjam) ?>" class="<?= $inp ?>">
      </div>
      <div>
        <label for="tgl_rencana_kembali" class="mb-1 block text-sm font-medium text-slate-700">Rencana Kembali</label>
        <input id="tgl_rencana_kembali" name="tgl_rencana_kembali" type="date" required value="<?= e($tglKembali) ?>" class="<?= $inp ?>">
      </div>
    </div>

    <div>
      <label for="keperluan" class="mb-1 block text-sm font-medium text-slate-700">Keperluan <span class="font-normal text-slate-400">(opsional)</span></label>
      <input id="keperluan" name="keperluan" type="text" maxlength="200" value="<?= e($keperluan) ?>"
             placeholder="Contoh: presentasi klien" class="<?= $inp ?>">
    </div>

    <div>
      <p class="mb-1 block text-sm font-medium text-slate-700">Pilih Barang <span class="font-normal text-slate-400">(yang berstatus tersedia)</span></p>

      <?php if (!$daftarBarang): ?>
        <p class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">
          Tidak ada barang yang tersedia saat ini.
        </p>
      <?php else: ?>
        <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-300">
          <?php foreach ($daftarBarang as $b): ?>
            <label class="flex cursor-pointer items-start gap-3 px-3 py-3 hover:bg-slate-50">
              <input type="checkbox" name="barang[]" value="<?= (int)$b['id_barang'] ?>"
                     <?= in_array((int)$b['id_barang'], $dipilih, true) ? 'checked' : '' ?>
                     class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
              <span class="text-sm">
                <span class="font-medium text-slate-900"><?= e($b['kode_aset']) ?> - <?= e($b['nama_barang']) ?></span><br>
                <span class="text-xs text-slate-500"><?= e($b['nama_kategori']) ?> &middot; <?= e($b['nama_lokasi']) ?> &middot; kondisi <?= e($b['kondisi']) ?></span>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="flex justify-end pt-2">
      <button type="submit"
              class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
        <i data-lucide="check" class="h-4 w-4"></i> Simpan Peminjaman
      </button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>