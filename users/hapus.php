<?php
require __DIR__ . '/../auth.php';
require __DIR__ . '/../koneksi.php';

// Hanya lewat POST dan hanya admin
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $_SESSION['user']['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

if ($id === (int)$_SESSION['user']['id']) {
    $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => 'Anda tidak bisa menghapus akun yang sedang dipakai.'];
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM users WHERE id_user = ?');
    $stmt->execute([$id]);
    $_SESSION['pesan'] = ['tipe' => 'sukses', 'teks' => 'Akun berhasil dihapus.'];
} catch (PDOException $ex) {
    // 1451 = akun masih dipakai di tabel lain (FK)
    $teks = ($ex->errorInfo[1] ?? 0) == 1451
        ? 'Akun ini punya riwayat transaksi. Nonaktifkan lewat tombol Ubah.'
        : 'Terjadi kesalahan saat menghapus data.';
    $_SESSION['pesan'] = ['tipe' => 'gagal', 'teks' => $teks];
}

header('Location: index.php');
exit;