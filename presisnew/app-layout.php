<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/app/Models/NotificationModel.php';

function require_app_user()
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || !in_array($user['role'] ?? null, ['admin', 'guru', 'siswa'], true)
        || !isset($user['id'], $user['nama']) || (int) $user['id'] < 1) {
        header('Location: login.php');
        exit;
    }
}

function app_header($title, $active)
{
    require_app_user();
    $user = $_SESSION['user'] ?? null;

    $links = [
        ['dashboard.php', 'Ringkasan', 'dashboard', '⌂'],
        ['jadwal.php', 'Jadwal sekolah', 'jadwal', '▦'],
        ['rekap.php', 'Rekap kehadiran', 'rekap', '▤'],
    ];

    if ($user['role'] === 'guru' || $user['role'] === 'siswa') {
        array_splice($links, 2, 0, [[
            'absensi.php',
            $user['role'] === 'siswa' ? 'Absensi saya' : 'Validasi absensi',
            'absensi',
            '✓',
        ]]);
    }

    if ($user['role'] === 'admin') {
        array_splice($links, 1, 0, [[
            'kelola-data.php',
            'Kelola data',
            'kelola-data',
            '♙',
        ], [
            'sekolah.php',
            'QR absensi',
            'sekolah',
            '▦',
        ]]);
        $links[] = ['kelola-akun.php', 'Atur password', 'akun', '⚿'];
    }

    $roleNames = ['admin' => 'Tata Usaha', 'guru' => 'Wali Kelas', 'siswa' => 'Siswa'];
    ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> - PreSis</title>
    <link rel="stylesheet" href="auth.css?v=<?= filemtime(__DIR__ . '/auth.css') ?>">
</head>
<body class="app-body">
<header class="app-topbar">
    <a class="site-brand" href="dashboard.php" aria-label="PreSis, ringkasan">
        <span class="brand-mark">P</span>
        <span>PreSis<span class="brand-dot">.</span></span>
    </a>
    <div class="app-topbar-right">
        <span class="role-badge"><?= h($roleNames[$user['role']] ?? $user['role']) ?></span>
        <span class="app-user"><?= h($user['nama']) ?></span>
    </div>
</header>
<div class="app-shell">
    <aside class="app-sidebar">
        <span class="sidebar-label">MENU UTAMA</span>
        <?php foreach ($links as $link): ?>
            <a class="sidebar-link <?= $active === $link[2] ? 'is-active' : '' ?>" href="<?= h($link[0]) ?>">
                <span class="sidebar-icon" aria-hidden="true"><?= $link[3] ?></span>
                <span><?= h($link[1]) ?></span>
            </a>
        <?php endforeach; ?>
        <form class="sidebar-logout" action="logout.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <button class="sidebar-link sidebar-logout-button" type="submit" aria-label="Keluar">
                <span class="sidebar-icon" aria-hidden="true">⇥</span>
                <span>Keluar</span>
            </button>
        </form>
        <div class="sidebar-help">
            <span class="sidebar-help-icon">✦</span>
            <strong>PreSis</strong>
            <span>Sistem absensi sekolah yang lebih tertata.</span>
        </div>
    </aside>
    <main class="app-main">
    <?php
}

function app_footer()
{
    ?>
    </main>
</div>
</body>
</html>
    <?php
}
