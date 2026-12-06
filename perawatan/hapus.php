<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

// Hanya lewat POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare('DELETE FROM perawatan_aset WHERE id_perawatan = ?');
    $stmt->execute([$id]);
    $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => 'Catatan perawatan berhasil dihapus.'];
} catch (PDOException $ex) {
    $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => 'Terjadi kesalahan saat menghapus data.'];
}

header('Location: index.php');
exit;