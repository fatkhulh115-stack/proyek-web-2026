<?php
$userSession = $_SESSION['user'] ?? ($user ?? null);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Informasi Kampus</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
<div class="flex h-screen overflow-hidden">
  <div class="w-64 bg-slate-800 text-white flex flex-col shrink-0">
    <div class="p-4 text-xl font-bold border-b border-slate-700">SIAKAD-KAMPUS</div>
    <nav class="flex-1 p-4 space-y-2">
      <a href="dashboard.php" class="block px-4 py-2 rounded bg-slate-700 text-white">
        Manajemen Gedung</a>
      <!-- Link modul lain nantinya -->
    </nav>
  </div>
  <div class="flex-1 flex flex-col overflow-y-auto">
    <header class="bg-white shadow-sm min-h-16 py-3 flex items-center px-6 justify-between shrink-0">
      <span class="font-semibold text-gray-700">Dashboard / Manajemen Gedung</span>

      <!-- Bagian kanan header: status login / tombol login -->
      <div class="flex items-center gap-2.5 text-sm">
        <?php if (!empty($userSession)): ?>
          <span class="text-gray-600 hidden sm:inline">
            Halo, <strong class="text-gray-800"><?= htmlspecialchars($userSession['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
          </span>
          <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-semibold uppercase text-[11px]">
            <?= htmlspecialchars($userSession['role'] ?? '', ENT_QUOTES, 'UTF-8') ?>
          </span>
          <form method="POST" action="" class="m-0">
            <input type="hidden" name="auth_aksi" value="logout">
            <button type="submit"
              class="px-2.5 py-1 text-xs font-medium rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
              Logout
            </button>
          </form>
        <?php else: ?>
          <span class="text-xs text-gray-400 hidden sm:inline">Guest (Hanya lihat)</span>
          <button type="button"
            onclick="bukaModalLogin()"
            class="px-3 py-1.5 text-xs font-medium rounded bg-blue-600 text-white hover:bg-blue-700 transition">
            Login
          </button>
        <?php endif; ?>
      </div>
    </header>

    <!-- MODAL LOGIN SIMULASI -->
    <div id="modalLogin" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4" role="dialog" aria-modal="true" aria-labelledby="loginModalTitle">
      <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-6">
        <div class="flex justify-between items-center border-b border-gray-200 pb-3 mb-4">
          <h2 id="loginModalTitle" class="text-base font-bold text-gray-800">Login Simulasi</h2>
          <button type="button" onclick="tutupModalLogin()" class="text-gray-400 hover:text-gray-700 text-2xl leading-none" aria-label="Tutup modal login">&times;</button>
        </div>

        <form id="loginForm" method="POST" action="" class="space-y-3 text-sm">
          <input type="hidden" name="auth_aksi" value="login">
          <div>
            <label for="loginUsername" class="block text-gray-700 mb-1">Username</label>
            <input type="text" id="loginUsername" name="username" placeholder="admin / dosen / mahasiswa" required
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
          </div>
          <div>
            <label for="loginPassword" class="block text-gray-700 mb-1">Password</label>
            <input type="password" id="loginPassword" name="password" placeholder="12345" required
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
          </div>

          <div class="pt-1">
            <p class="text-[11px] font-medium text-gray-500 mb-1.5">Login Cepat Demo (password: 12345):</p>
            <div class="grid grid-cols-3 gap-1.5">
              <button type="button" onclick="loginCepat('admin')"
                class="px-2 py-1.5 text-xs font-medium rounded border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 transition">
                Admin
              </button>
              <button type="button" onclick="loginCepat('dosen')"
                class="px-2 py-1.5 text-xs font-medium rounded border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 transition">
                Dosen
              </button>
              <button type="button" onclick="loginCepat('mahasiswa')"
                class="px-2 py-1.5 text-xs font-medium rounded border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
                Mahasiswa
              </button>
            </div>
          </div>

          <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
            <button type="button" onclick="tutupModalLogin()"
              class="px-3 py-1.5 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-100 transition">
              Batal
            </button>
            <button type="submit"
              class="px-4 py-1.5 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition">
              Masuk
            </button>
          </div>
        </form>
      </div>
    </div>

    <script>
      function bukaModalLogin() {
        const modalLogin = document.getElementById('modalLogin');
        if (!modalLogin) return;
        modalLogin.classList.remove('hidden');
        modalLogin.classList.add('flex');
        const inputUser = document.getElementById('loginUsername');
        if (inputUser) inputUser.focus();
      }

      function tutupModalLogin() {
        const modalLogin = document.getElementById('modalLogin');
        if (!modalLogin) return;
        modalLogin.classList.add('hidden');
        modalLogin.classList.remove('flex');
      }

      function loginCepat(role) {
        const inputUser = document.getElementById('loginUsername');
        const inputPass = document.getElementById('loginPassword');
        const form = document.getElementById('loginForm');
        if (!inputUser || !inputPass || !form) return;
        inputUser.value = role;
        inputPass.value = '12345';
        form.submit();
      }

      (function () {
        const modalLogin = document.getElementById('modalLogin');
        if (!modalLogin) return;
        modalLogin.addEventListener('click', (event) => {
          if (event.target === modalLogin) tutupModalLogin();
        });
        document.addEventListener('keydown', (event) => {
          if (event.key === 'Escape' && !modalLogin.classList.contains('hidden')) {
            tutupModalLogin();
          }
        });
      })();
    </script>

    <main class="p-6 flex-1">
      <?php
      $authErrorHeader = $_SESSION['auth_error'] ?? null;
      unset($_SESSION['auth_error']);
      if ($authErrorHeader):
      ?>
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 shadow-sm" role="alert">
          <?= htmlspecialchars($authErrorHeader, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>
