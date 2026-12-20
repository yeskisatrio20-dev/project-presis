<?php

require_once __DIR__ . '/auth.php';

$user = $_SESSION['user'] ?? null;
if ($user) {
    header('Location: dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sistem absensi siswa yang mudah digunakan untuk siswa, guru, dan admin sekolah.">
    <title>PreSis - Sistem Absensi Sekolah</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body class="site-body">
<header class="site-header">
    <a class="site-brand" href="index.php" aria-label="PreSis, halaman utama">
        <span class="brand-mark">P</span>
        <span>PreSis<span class="brand-dot">.</span></span>
    </a>
    <nav class="site-nav" aria-label="Navigasi utama">
        <a href="#fitur">Fitur</a>
        <a href="#cara-kerja">Cara kerja</a>
        <?php if ($user): ?>
            <span class="nav-greeting">Halo, <?= h($user['nama']) ?></span>
            <?php if ($user['role'] === 'admin'): ?>
                <a class="button-secondary" href="kelola-akun.php">Kelola akun</a>
            <?php endif; ?>
            <form class="nav-logout" action="logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <button class="button-secondary" type="submit">Keluar</button>
            </form>
        <?php else: ?>
            <a class="button-secondary" href="login.php">Masuk</a>
            <a class="button-primary nav-register" href="register.php">Buat akun</a>
        <?php endif; ?>
    </nav>
</header>

<main>
    <section class="hero">
        <div class="hero-copy">
            <span class="hero-pill"><span class="status-dot"></span> PRESENSI SEKOLAH, LEBIH PRAKTIS</span>
            <?php if ($user): ?>
                <h1>Selamat datang,<br><span><?= h($user['nama']) ?>.</span></h1>
                <p class="hero-description">Anda masuk sebagai <?= h($user['role']) ?>. Gunakan akun Anda untuk melanjutkan aktivitas di sistem absensi sekolah.</p>
            <?php else: ?>
                <h1>Kelola kehadiran<br><span>tanpa ribet.</span></h1>
                <p class="hero-description">Platform presensi sekolah yang membantu siswa, guru, dan admin mencatat kehadiran dengan lebih mudah dan teratur.</p>
            <?php endif; ?>
            <div class="hero-actions">
                <?php if ($user): ?>
                    <a class="button-primary" href="<?= $user['role'] === 'admin' ? 'kelola-akun.php' : '#fitur' ?>">
                        <?= $user['role'] === 'admin' ? 'Kelola akun' : 'Jelajahi fitur' ?>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                <?php else: ?>
                    <a class="button-primary" href="login.php">Mulai sekarang <span aria-hidden="true">&rarr;</span></a>
                    <a class="button-text" href="#fitur">Pelajari lebih lanjut</a>
                <?php endif; ?>
            </div>
            <div class="hero-note">
                <span class="avatar-stack" aria-hidden="true"><i>S</i><i>G</i><i>A</i></span>
                <span>Untuk seluruh warga sekolah</span>
            </div>
        </div>
        <div class="hero-visual" aria-label="Ilustrasi ringkasan kehadiran">
            <div class="visual-orbit orbit-one"></div>
            <div class="visual-orbit orbit-two"></div>
            <div class="attendance-card">
                <div class="attendance-head">
                    <div>
                        <span class="card-caption">RINGKASAN HARI INI</span>
                        <strong>Kehadiran siswa</strong>
                    </div>
                    <span class="calendar-icon" aria-hidden="true">&#9635;</span>
                </div>
                <div class="attendance-number">94<span>%</span></div>
                <div class="attendance-track"><span></span></div>
                <div class="attendance-foot"><span><i class="legend-dot"></i> Kehadiran tercatat</span><strong>Hari sekolah</strong></div>
                <div class="mini-chart" aria-hidden="true">
                    <span style="height: 38%"></span><span style="height: 55%"></span><span style="height: 47%"></span><span style="height: 76%"></span><span style="height: 62%"></span><span style="height: 88%"></span><span style="height: 71%"></span><span style="height: 100%"></span><span style="height: 83%"></span><span style="height: 94%"></span>
                </div>
            </div>
            <div class="floating-note"><span class="check-icon" aria-hidden="true">&#10003;</span><span><strong>Semua tercatat</strong><small>Presensi lebih tertata</small></span></div>
            <span class="visual-spark spark-one" aria-hidden="true">&#10022;</span>
            <span class="visual-spark spark-two" aria-hidden="true">&#10022;</span>
        </div>
        <div class="hero-blob" aria-hidden="true"></div>
    </section>

    <section class="feature-section" id="fitur">
        <div class="section-heading">
            <span class="section-kicker">DIBUAT UNTUK SEKOLAH</span>
            <h2>Satu sistem, semua lebih mudah.</h2>
            <p>Informasi presensi tertata dan mudah diakses oleh setiap pengguna.</p>
        </div>
        <div class="feature-grid">
            <article class="feature-card">
                <span class="feature-icon icon-blue" aria-hidden="true">&#10003;</span>
                <h3>Presensi praktis</h3>
                <p>Pencatatan kehadiran dirancang agar mudah dilakukan dan dipantau.</p>
            </article>
            <article class="feature-card">
                <span class="feature-icon icon-mint" aria-hidden="true">&#9638;</span>
                <h3>Data terorganisir</h3>
                <p>Informasi siswa, guru, kelas, dan kehadiran tersimpan dalam satu sistem.</p>
            </article>
            <article class="feature-card">
                <span class="feature-icon icon-peach" aria-hidden="true">&#9825;</span>
                <h3>Untuk semua peran</h3>
                <p>Akses akun yang disesuaikan untuk admin, guru, dan siswa.</p>
            </article>
        </div>
    </section>

    <section class="steps-section" id="cara-kerja">
        <div class="steps-copy">
            <span class="section-kicker">MULAI DENGAN MUDAH</span>
            <h2>Siap digunakan dalam beberapa langkah.</h2>
            <p>Masuk dengan akun Anda untuk mengakses sistem. Belum memiliki akun? Registrasi tersedia untuk siswa dan guru.</p>
            <a class="button-primary" href="<?= $user && $user['role'] === 'admin' ? 'kelola-akun.php' : ($user ? '#fitur' : 'register.php') ?>">
                <?= $user && $user['role'] === 'admin' ? 'Atur password akun' : ($user ? 'Lihat fitur' : 'Daftar akun') ?>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
        <div class="steps-list">
            <div class="step-item"><span>01</span><div><strong>Pilih jenis akun</strong><p>Masuk sebagai admin, guru, atau siswa.</p></div></div>
            <div class="step-item"><span>02</span><div><strong>Masukkan ID dan password</strong><p>Gunakan kredensial yang sudah terdaftar.</p></div></div>
            <div class="step-item"><span>03</span><div><strong>Lanjutkan aktivitas</strong><p>Akses sistem absensi dengan akun Anda.</p></div></div>
        </div>
    </section>
</main>

<footer class="site-footer">
    <a class="site-brand" href="index.php"><span class="brand-mark">P</span><span>PreSis<span class="brand-dot">.</span></span></a>
    <span>Sistem Absensi Sekolah &mdash; sederhana, tertata, dan praktis.</span>
</footer>
</body>
</html>
