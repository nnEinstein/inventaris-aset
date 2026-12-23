<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

$halaman = 'kembali';
$kondisiValid = ['baik', 'rusak ringan', 'rusak berat'];

// Aturan denda: Rp 5.000 per hari terlambat + denda kerusakan
function hitungDenda(string $rencana, string $kembali, string $kondisi): int
{
    $selisih = (int)(new DateTime($rencana))->diff(new DateTime($kembali))->format('%r%a');
    $denda   = $selisih > 0 ? $selisih * 5000 : 0;

    switch ($kondisi) {
        case 'rusak ringan': $denda += 50000;  break;
        case 'rusak berat':  $denda += 200000; break;
    }
    return $denda;
}

$tanggalValid = function (string $s): bool {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
};

$id    = (int)($_GET['id'] ?? 0);   // 0 = tampilkan daftar, >0 = form pengembalian
$hari  = date('Y-m-d');
$error = '';

// Query dasar: barang yang BELUM dikembalikan
$sqlDasar =
    'SELECT d.id_detail, d.id_peminjaman, d.kondisi_pinjam,
            p.tgl_pinjam, p.tgl_rencana_kembali,
            pg.nama_pegawai, pg.divisi,
            b.kode_aset, b.nama_barang
     FROM detail_peminjaman d
     JOIN peminjaman p  ON p.id_peminjaman = d.id_peminjaman
     JOIN pegawai pg    ON pg.id_pegawai   = p.id_pegawai
     JOIN barang b      ON b.id_barang     = d.id_barang
     LEFT JOIN pengembalian r ON r.id_detail = d.id_detail
     WHERE r.id_pengembalian IS NULL';

// ================= MODE FORM =================
if ($id > 0) {
    $stmt = $pdo->prepare($sqlDasar . ' AND d.id_detail = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();

    if (!$item) {
        $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => 'Data tidak ditemukan atau barang sudah dikembalikan.'];
        header('Location: kembali.php');
        exit;
    }

    $tglKembali = $hari;
    $kondisi    = 'baik';
    $catatan    = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tglKembali = trim($_POST['tgl_kembali'] ?? '');
        $kondisi    = $_POST['kondisi_kembali'] ?? '';
        $catatan    = trim($_POST['catatan'] ?? '');

        if (!$tanggalValid($tglKembali)) {
            $error = 'Tanggal kembali tidak valid.';
        } elseif ($tglKembali < $item['tgl_pinjam']) {
            $error = 'Tanggal kembali tidak boleh sebelum tanggal pinjam.';
        } elseif ($tglKembali > $hari) {
            $error = 'Tanggal kembali tidak boleh lebih dari hari ini.';
        } elseif (!in_array($kondisi, $kondisiValid, true)) {
            $error = 'Kondisi tidak valid.';
        } elseif (strlen($catatan) > 200) {
            $error = 'Catatan maksimal 200 karakter.';
        } else {
            try {
                $pdo->beginTransaction();

                // Kunci baris detail supaya tidak diproses dua kali
                $kunci = $pdo->prepare(
                    'SELECT d.id_barang, d.id_peminjaman, p.tgl_rencana_kembali
                     FROM detail_peminjaman d
                     JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
                     WHERE d.id_detail = ? FOR UPDATE'
                );
                $kunci->execute([$id]);
                $d = $kunci->fetch();

                $sudah = $pdo->prepare('SELECT COUNT(*) FROM pengembalian WHERE id_detail = ?');
                $sudah->execute([$id]);
                if (!$d || (int)$sudah->fetchColumn() > 0) {
                    throw new RuntimeException('Barang ini sudah dikembalikan.');
                }

                $denda = hitungDenda($d['tgl_rencana_kembali'], $tglKembali, $kondisi);

                // 1. Catat pengembalian
                $pdo->prepare(
                    'INSERT INTO pengembalian (id_detail, id_user, tgl_kembali, kondisi_kembali, denda, catatan)
                    VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([$id, $_SESSION['user']['id'], $tglKembali, $kondisi, $denda, $catatan === '' ? null : $catatan]);

                // 2. Perbarui barang: baik -> tersedia, rusak -> perawatan
                $pdo->prepare('UPDATE barang SET kondisi = ?, status = ? WHERE id_barang = ?')
                    ->execute([$kondisi, $kondisi === 'baik' ? 'tersedia' : 'perawatan', $d['id_barang']]);

                // 3. Kalau semua barang dalam peminjaman ini sudah kembali -> selesai
                $sisa = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM detail_peminjaman dp
                     LEFT JOIN pengembalian r ON r.id_detail = dp.id_detail
                     WHERE dp.id_peminjaman = ? AND r.id_pengembalian IS NULL'
                );
                $sisa->execute([$d['id_peminjaman']]);
                if ((int)$sisa->fetchColumn() === 0) {
                    $pdo->prepare("UPDATE peminjaman SET status = 'selesai' WHERE id_peminjaman = ?")
                        ->execute([$d['id_peminjaman']]);
                }

                $pdo->commit();

                $teks = 'Barang berhasil dikembalikan.';
                if ($denda > 0) {
                    $teks .= ' Denda: Rp ' . number_format($denda, 0, ',', '.') . '.';
                }
                $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => $teks];
                header('Location: kembali.php');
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

    $judul = 'Kembalikan Barang';
    $inp   = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30';
    require __DIR__ . '/../includes/header.php';
    ?>

    <div class="mx-auto max-w-xl">
      <h1 class="mb-5 text-2xl font-bold text-slate-900">Kembalikan Barang</h1>

      <?php if ($error): ?>
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
      <?php endif; ?>

      <!-- Ringkasan peminjaman -->
      <div class="mb-4 rounded-xl border border-slate-200 bg-white p-5">
        <p class="text-lg font-semibold text-slate-900"><?= e($item['nama_barang']) ?></p>
        <p class="text-sm text-slate-500"><?= e($item['kode_aset']) ?></p>
        <dl class="mt-3 grid grid-cols-2 gap-y-2 text-sm">
          <dt class="text-slate-500">Peminjam</dt>
          <dd class="text-slate-900"><?= e($item['nama_pegawai']) ?> (<?= e($item['divisi']) ?>)</dd>
          <dt class="text-slate-500">Tanggal pinjam</dt>
          <dd class="text-slate-900"><?= e(date('d-m-Y', strtotime($item['tgl_pinjam']))) ?></dd>
          <dt class="text-slate-500">Rencana kembali</dt>
          <dd class="text-slate-900"><?= e(date('d-m-Y', strtotime($item['tgl_rencana_kembali']))) ?></dd>
          <dt class="text-slate-500">Kondisi saat dipinjam</dt>
          <dd class="capitalize text-slate-900"><?= e($item['kondisi_pinjam']) ?></dd>
        </dl>
      </div>

      <form method="post" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="tgl_kembali" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Kembali</label>
            <input id="tgl_kembali" name="tgl_kembali" type="date" required autofocus
                   min="<?= e($item['tgl_pinjam']) ?>" max="<?= e($hari) ?>"
                   value="<?= e($tglKembali) ?>" class="<?= $inp ?>">
          </div>
          <div>
            <label for="kondisi_kembali" class="mb-1 block text-sm font-medium text-slate-700">Kondisi Saat Kembali</label>
            <select id="kondisi_kembali" name="kondisi_kembali" required class="<?= $inp ?>">
              <?php foreach ($kondisiValid as $kv): ?>
                <option value="<?= e($kv) ?>" <?= $kondisi === $kv ? 'selected' : '' ?>><?= e(ucfirst($kv)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div>
          <label for="catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
          <input id="catatan" name="catatan" type="text" maxlength="200" value="<?= e($catatan) ?>" class="<?= $inp ?>">
        </div>

        <div class="rounded-lg bg-slate-50 px-4 py-3 text-xs text-slate-600">
          Denda dihitung otomatis: Rp 5.000 per hari terlambat, ditambah Rp 50.000 (rusak ringan)
          atau Rp 200.000 (rusak berat). Barang yang kembali dalam kondisi rusak otomatis berstatus
          Dalam Perawatan.
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <a href="kembali.php" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
          <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Simpan Pengembalian</button>
        </div>
      </form>
    </div>

    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// ================= MODE DAFTAR =================
$data = $pdo->query($sqlDasar . ' ORDER BY p.tgl_rencana_kembali, d.id_detail')->fetchAll();

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);

$judul = 'Kembalikan Barang';
require __DIR__ . '/../includes/header.php';
?>

<div class="mb-5">
  <h1 class="text-2xl font-bold text-slate-900">Kembalikan Barang</h1>
  <p class="mt-1 text-sm text-slate-500">Daftar barang yang sedang dipinjam. Pilih barang yang dikembalikan.</p>
</div>

<?php if ($pesan): ?>
  <div class="mb-4 rounded-lg border px-4 py-3 text-sm
       <?= $pesan['tipe'] === 'sukses' ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700' ?>">
    <?= e($pesan['teks']) ?>
  </div>
<?php endif; ?>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
  <table class="w-full min-w-[780px] text-left text-sm">
    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
      <tr>
        <th class="px-4 py-3">Barang</th>
        <th class="px-4 py-3">Peminjam</th>
        <th class="px-4 py-3">Tgl Pinjam</th>
        <th class="px-4 py-3">Jatuh Tempo</th>
        <th class="px-4 py-3">Keterangan</th>
        <th class="px-4 py-3 text-right">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php if (!$data): ?>
        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada barang yang sedang dipinjam.</td></tr>
      <?php endif; ?>

      <?php foreach ($data as $r):
        $selisih = (int)(new DateTime($r['tgl_rencana_kembali']))->diff(new DateTime($hari))->format('%r%a'); ?>
      <tr>
        <td class="px-4 py-3">
          <p class="font-medium text-slate-900"><?= e($r['nama_barang']) ?></p>
          <p class="text-xs text-slate-500"><?= e($r['kode_aset']) ?></p>
        </td>
        <td class="px-4 py-3">
          <p><?= e($r['nama_pegawai']) ?></p>
          <p class="text-xs text-slate-500"><?= e($r['divisi']) ?></p>
        </td>
        <td class="whitespace-nowrap px-4 py-3 text-slate-600"><?= e(date('d-m-Y', strtotime($r['tgl_pinjam']))) ?></td>
        <td class="whitespace-nowrap px-4 py-3 text-slate-600"><?= e(date('d-m-Y', strtotime($r['tgl_rencana_kembali']))) ?></td>
        <td class="px-4 py-3">
          <?php if ($selisih > 0): ?>
            <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Terlambat <?= $selisih ?> hari</span>
          <?php elseif ($selisih === 0): ?>
            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">Jatuh tempo hari ini</span>
          <?php else: ?>
            <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700"><?= -$selisih ?> hari lagi</span>
          <?php endif; ?>
        </td>
        <td class="px-4 py-3 text-right">
          <a href="kembali.php?id=<?= (int)$r['id_detail'] ?>"
             class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
            <i data-lucide="undo-2" class="h-3.5 w-3.5"></i> Kembalikan
          </a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>