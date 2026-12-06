<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

// Hanya lewat POST dan hanya admin
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $_SESSION['user']['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare('DELETE FROM barang WHERE id_barang = ?');
    $stmt->execute([$id]);
    $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => 'Barang berhasil dihapus.'];
} catch (PDOException $ex) {
    // 1451 = masih punya riwayat di tabel lain (FK RESTRICT)
    $teks = ($ex->errorInfo[1] ?? 0) == 1451
        ? 'Barang ini punya riwayat peminjaman, perawatan, atau perubahan status, tidak bisa dihapus.'
        : 'Terjadi kesalahan saat menghapus data.';
    $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => $teks];
}

header('Location: index.php');
exit;