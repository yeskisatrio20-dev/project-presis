<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Password - PreSis</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body>
<main class="auth-card">
    <a class="back-link" href="index.php">&larr; Kembali ke beranda</a>
    <div class="brand-mark" aria-hidden="true">P</div>
    <p class="eyebrow">PANEL ADMIN</p>
    <h1>Atur password akun</h1>
    <?php if ($success): ?><div class="success-box" role="status">Password akun berhasil diperbarui.</div><?php endif; ?>
    <?php foreach ($errors as $error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endforeach; ?>
    <form method="post" action="kelola-akun.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <label for="role">Jenis akun</label>
        <select id="role" name="role" required>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Tata Usaha</option>
            <option value="guru" <?= $role === 'guru' ? 'selected' : '' ?>>Guru</option>
            <option value="siswa" <?= $role === 'siswa' ? 'selected' : '' ?>>Siswa</option>
        </select>
        <label for="account_id">ID akun</label>
        <input id="account_id" type="number" min="1" name="account_id" value="<?= h($accountId) ?>" required>
        <label for="password">Password baru (minimal 8 karakter)</label>
        <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
        <label for="password_confirmation">Konfirmasi password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
        <button type="submit">Simpan password</button>
    </form>
</main>
</body>
</html>
