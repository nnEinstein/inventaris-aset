<?php
session_start();
require 'koneksi.php';

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? AND aktif = 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'   => $user['id_user'],
                'nama' => $user['nama_lengkap'],
                'role' => $user['role'],
            ];
            header('Location: index.php');
            exit;
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Inventaris Aset</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-blue-100 text-slate-800 antialiased">

  <!-- Hiasan lingkaran latar -->
  <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
    <div class="absolute -left-24 -top-24 h-72 w-72 rounded-full bg-blue-200/50"></div>
    <div class="absolute -bottom-32 -right-24 h-96 w-96 rounded-full bg-blue-300/40"></div>
  </div>

  <main class="relative flex min-h-screen items-center justify-center p-4 sm:p-6">
    <div class="grid w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-xl shadow-blue-900/10 md:grid-cols-2">

      <!-- ================= PANEL KIRI (gambar, rasio 1:1 di layar md ke atas) ================= -->
      <section class="relative h-52 overflow-hidden bg-gradient-to-br from-blue-500 to-blue-800 md:h-auto md:aspect-square">

        <!-- SLOT GAMBAR LATAR: ganti file di assets/img/login-bg.jpg -->
        <img src="assets/img/login-bg.jpeg" alt=""
             class="absolute inset-0 h-full w-full object-cover saturate-50"
             onerror="this.style.display='none'">

        <!-- Efek biru -->
        <div class="absolute inset-0 bg-gradient-to-r from-blue-600/80 via-blue-500/70 to-transparent"></div>

        <div class="relative flex h-full flex-col justify-between p-5 text-white sm:p-8 md:p-12">
          <div>
            <!-- SLOT LOGO APLIKASI (putih/transparan, tampil di desktop) -->
            <div class="mb-6 hidden h-16 w-16 items-center md:flex">
              <img src="assets/img/iinventaris-aset-logo-putih.svg" alt="Logo aplikasi" class="max-h-16 max-w-16"
                   onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden')">
              <i data-lucide="package" class="hidden h-14 w-14 stroke-[1.5]"></i>
            </div>

            <h2 class="text-xl font-semibold leading-tight sm:text-2xl md:text-4xl">
              Sistem Inventaris<br>dan Peminjaman Aset
            </h2>
            <p class="mt-3 hidden max-w-xs text-lg text-blue-50 md:block">
              Kelola aset kantor dengan lebih mudah, cepat, dan terstruktur.
            </p>
          </div>

          <!-- SLOT LOGO AMIKOM (pojok kiri bawah) -->
          <div class="flex items-center gap-3">
            <img src="assets/img/logo-amikom.png" alt="Logo Universitas Amikom Purwokerto"
                 class="h-9 w-9 object-contain md:h-11 md:w-11"
                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden')">
            <i data-lucide="graduation-cap" class="hidden h-8 w-8 md:h-10 md:w-10"></i>
            <span class="text-xs leading-tight sm:text-sm">Universitas Amikom<br>Purwokerto</span>
          </div>
        </div>
      </section>

      <!-- ================= PANEL KANAN (form) ================= -->
      <section class="flex flex-col justify-center p-6 sm:p-10 md:p-12">
        <div class="mx-auto w-full max-w-sm">

          <div class="text-center">
            <!-- SLOT LOGO APLIKASI (berwarna) -->
            <div class="mx-auto mb-3 flex h-16 w-16 items-center justify-center">
              <img src="assets/img/inventaris-aset-logo.svg" alt="Logo Inventaris Aset" class="max-h-16 max-w-16"
                   onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden')">
              <i data-lucide="package" class="hidden h-14 w-14 stroke-[1.5] text-blue-600"></i>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Inventaris Aset</h1>
            <p class="mt-2 text-sm text-slate-600">Login ke akun Anda untuk melanjutkan</p>
          </div>

          <?php if ($error): ?>
          <div class="mt-6 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-700" role="alert">
            <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <span><?= htmlspecialchars($error) ?></span>
          </div>
          <?php endif; ?>

          <form method="post" class="mt-6 space-y-4" autocomplete="on">
            <div>
              <label for="username" class="sr-only">Username</label>
              <div class="relative">
                <i data-lucide="user" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500"></i>
                <input id="username" type="text" name="username" required autofocus
                       value="<?= htmlspecialchars($username) ?>" placeholder="Username"
                       autocomplete="username"
                       class="w-full rounded-lg border border-slate-200 py-3 pl-11 pr-4 text-base placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
              </div>
            </div>

            <div>
              <label for="password" class="sr-only">Password</label>
              <div class="relative">
                <i data-lucide="lock" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500"></i>
                <input id="password" type="password" name="password" required placeholder="Password"
                       autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-200 py-3 pl-11 pr-12 text-base placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                <button type="button" id="togglePassword" aria-label="Tampilkan password"
                        class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-md text-slate-500 hover:text-slate-700">
                  <i data-lucide="eye-off" id="iconHide" class="h-5 w-5"></i>
                  <i data-lucide="eye" id="iconShow" class="hidden h-5 w-5"></i>
                </button>
              </div>
            </div>

            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 py-3 text-base font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
              Masuk <i data-lucide="arrow-right" class="h-5 w-5"></i>
            </button>
          </form>

          <div class="mt-6 flex items-center gap-3 text-xs text-slate-500 sm:text-sm">
            <span class="h-px flex-1 bg-slate-200"></span>
            <span>Sistem Informasi Aset Kantor</span>
            <span class="h-px flex-1 bg-slate-200"></span>
          </div>
        </div>
      </section>

    </div>
  </main>

  <script src="assets/js/login.js"></script>
</body>
</html>