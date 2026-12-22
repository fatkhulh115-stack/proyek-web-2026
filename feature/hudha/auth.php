<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$AKUN_SIMULASI = [
    'admin' => [
        'password' => '12345',
        'nama'     => 'Admin Demo',
        'role'     => 'admin',
    ],
    'dosen' => [
        'password' => '12345',
        'nama'     => 'Dosen Pengampu',
        'role'     => 'dosen',
    ],
    'mahasiswa' => [
        'password' => '12345',
        'nama'     => 'Mahasiswa Uji',
        'role'     => 'mahasiswa',
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auth_aksi'])) {
    if ($_POST['auth_aksi'] === 'login') {
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (isset($AKUN_SIMULASI[$username]) && $AKUN_SIMULASI[$username]['password'] === $password) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'username' => $username,
                'nama'     => $AKUN_SIMULASI[$username]['nama'],
                'role'     => $AKUN_SIMULASI[$username]['role'],
            ];
            $_SESSION['success'] = 'Login berhasil sebagai ' . strtoupper($AKUN_SIMULASI[$username]['role']) . '.';
        } else {
            $_SESSION['auth_error'] = 'Username atau password simulasi salah.';
        }
    } elseif ($_POST['auth_aksi'] === 'logout') {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        $_SESSION['success'] = 'Anda sudah logout.';
    }

    header('Location: ' . basename($_SERVER['PHP_SELF']));
    exit;
}

function user_login(): ?array
{
    return $_SESSION['user'] ?? null;
}

function punya_role(array $roles): bool
{
    $user = user_login();
    return $user !== null && in_array($user['role'], $roles, true);
}
