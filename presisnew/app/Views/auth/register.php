<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi - Absensi Siswa</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body>
<main class="auth-card">
    <div class="brand-mark" aria-hidden="true">AS</div>
    <p class="eyebrow">SISTEM ABSENSI SISWA</p>
    <h1><?= $success ? 'Registrasi berhasil' : 'Buat akun baru' ?></h1>
    <?php if ($success): ?>
        <p class="subtitle">Akun <?= h($role) ?> Anda sudah dibuat.</p>
        <div class="success-box">
            <strong><?= $role === 'admin' ? 'Username' : 'ID akun' ?> untuk login</strong>
            <span class="account-id"><?= h($newAccountId) ?></span>
        </div>
        <a class="button-link" href="login.php">Lanjut ke login</a>
    <?php else: ?>
        <?php foreach ($errors as $error): ?>
            <div class="alert" role="alert"><?= h($error) ?></div>
        <?php endforeach; ?>
        <form method="post" action="register.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <label for="role">Jenis akun</label>
            <select id="role" name="role" required>
                <option value="siswa" <?= $role === 'siswa' ? 'selected' : '' ?>>Siswa</option>
                <option value="guru" <?= $role === 'guru'? 'selected' : '' ?>>Guru</option>
                <option value="admin" <?= $role === 'admin'? 'selected' : '' ?>>Admin</option>
            </select>
            <label for="name">Nama lengkap</label>
            <input id="name" name="name" value="<?= h($name) ?>" autocomplete="name" required>

            <div data-role-fields="admin" <?= $role !== 'admin' ? 'hidden' : '' ?>>
                <label for="username">Username admin</label>
                <input id="username" name="username" value="<?= h(post_value('username')) ?>" autocomplete="username">
                <label for="registration_key">Kunci registrasi admin</label>
                <input id="registration_key" type="password" name="registration_key" autocomplete="off">
            </div>
            <div data-role-fields="guru" <?= $role !== 'guru' ? 'hidden' : '' ?>>
                <label for="gender">Jenis kelamin</label>
                <select id="gender" name="jenis_kelamin">
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
                <label for="phone">Nomor HP</label>
                <input id="phone" name="no_hp" value="<?= h(post_value('no_hp')) ?>">
                <label for="teacher_status">Status guru</label>
                <input id="teacher_status" name="status_guru" value="<?= h(post_value('status_guru')) ?>">
            </div>
            <div data-role-fields="siswa" <?= $role !== 'siswa' ? 'hidden' : '' ?>>
                <label for="student_gender">Jenis kelamin</label>
                <select id="student_gender" name="jenis_kelamin">
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
                <label for="class_id">Kelas</label>
                <select id="class_id" name="id_kelas">
                    <?php foreach ($classes as $class): ?>
                        <option value="<?= h($class['id_kelas']) ?>">
                            <?= h($class['nama_kelas'] . ' - ' . $class['tingkat'] . ' ' . $class['jurusan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <label for="password">Password (minimal 8 karakter)</label>
            <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
            <label for="password_confirmation">Konfirmasi password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
            <button type="submit">Registrasi</button>
        </form>
        <p class="form-footer">Sudah punya akun? <a href="login.php">Login</a></p>
    <?php endif; ?>
</main>
<script>
const roleSelect = document.getElementById('role');
const roleSections = document.querySelectorAll('[data-role-fields]');

function updateRoleFields() {
    roleSections.forEach((section) => {
        const active = section.dataset.roleFields === roleSelect.value;
        section.hidden = !active;
        section.querySelectorAll('input, select').forEach((field) => {
            field.disabled = !active;
            field.required = active;
        });
    });
}

roleSelect.addEventListener('change', updateRoleFields);
updateRoleFields();
</script>
</body>
</html>
