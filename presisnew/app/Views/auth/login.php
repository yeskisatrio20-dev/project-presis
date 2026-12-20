<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Absensi Siswa</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body>
<main class="auth-card">
    <div class="brand-mark" aria-hidden="true">AS</div>
    <p class="eyebrow">SISTEM ABSENSI SISWA</p>
    <h1>Selamat datang</h1>
    <p class="subtitle">Masuk untuk melanjutkan ke sistem absensi.</p>
    <?php foreach ($errors as $error): ?>
        <div class="alert" role="alert"><?= h($error) ?></div>
    <?php endforeach; ?>
    <form method="post" action="login.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <label for="role">Masuk sebagai</label>
        <select id="role" name="role" required>
            <option value="siswa" <?= $role === 'siswa' ? 'selected' : '' ?>>Siswa</option>
            <option value="guru" <?= $role === 'guru' ? 'selected' : '' ?>>Guru</option>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
        <label id="identifier-label" for="identifier"><?= $role === 'admin' ? 'Username admin' : 'ID ' . h($role) ?></label>
        <input id="identifier" name="identifier" value="<?= h($identifier) ?>" placeholder="<?= $role === 'admin' ? 'Username admin' : 'ID ' . h($role) ?>" autocomplete="username" required>
        <label for="password">Password</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required>
        <button type="submit">Login</button>
    </form>
    <p class="form-footer">Belum punya akun? <a href="register.php">Registrasi di sini</a></p>
</main>
<script>
    const roleSelect = document.getElementById('role');
    const identifierLabel = document.getElementById('identifier-label');
    const identifierInput = document.getElementById('identifier');
    const identifierLabels = {
        siswa: 'ID siswa',
        guru: 'ID guru',
        admin: 'Username admin',
    };

    roleSelect.addEventListener('change', () => {
        const label = identifierLabels[roleSelect.value] || 'ID/username';
        identifierLabel.textContent = label;
        identifierInput.placeholder = label;
    });
</script>
</body>
</html>
