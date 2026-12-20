<?php


require_app_user();
$user = $_SESSION['user'];
if ($user['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success = null;
$classes = $pdo->query(
    'SELECT id_kelas, nama_kelas, tingkat, jurusan
     FROM public.kelas WHERE status_aktif = TRUE ORDER BY tingkat, nama_kelas'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid(post_value('csrf_token', null))) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    }

    $action = post_value('action');
    if ($action === 'add_teacher' || $action === 'add_student') {
        $name = trim(post_value('nama'));
        $gender = post_value('jenis_kelamin');
        $password = post_value('password');
        if ($name === '') {
            $errors[] = 'Nama wajib diisi.';
        }
        if (!in_array($gender, ['Laki-laki', 'Perempuan'], true)) {
            $errors[] = 'Pilih jenis kelamin yang valid.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password awal minimal 8 karakter.';
        }

        if ($action === 'add_teacher') {
            $phone = trim(post_value('no_hp'));
            $teacherStatus = trim(post_value('status_guru'));
            if ($phone === '' || $teacherStatus === '') {
                $errors[] = 'Nomor HP dan status guru wajib diisi.';
            }
            if (!$errors) {
                $statement = $pdo->prepare(
                    'INSERT INTO public.guru (nama_guru, jenis_kelamin, no_hp, status_guru, password)
                     VALUES (:name, :gender, :phone, :teacher_status, :password)
                     RETURNING id_guru'
                );
                $statement->execute([
                    'name' => $name,
                    'gender' => $gender,
                    'phone' => $phone,
                    'teacher_status' => $teacherStatus,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $success = 'Guru ditambahkan. ID login: ' . $statement->fetchColumn();
            }
        } else {
            $classId = filter_var(post_value('id_kelas'), FILTER_VALIDATE_INT);
            if (!$classId || $classId < 1) {
                $errors[] = 'Pilih kelas yang valid.';
            }
            if (!$errors) {
                $statement = $pdo->prepare(
                    'INSERT INTO public.siswa (nama_siswa, jenis_kelamin, id_kelas, password)
                     VALUES (:name, :gender, :class_id, :password)
                     RETURNING id_siswa'
                );
                $statement->execute([
                    'name' => $name,
                    'gender' => $gender,
                    'class_id' => $classId,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $success = 'Siswa ditambahkan. ID login: ' . $statement->fetchColumn();
            }
        }
    } elseif ($action === 'add_admin') {
        $name = trim(post_value('nama'));
        $username = trim(post_value('username'));
        $password = post_value('password');
        if ($name === '') {
            $errors[] = 'Nama admin wajib diisi.';
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Username admin harus 3-50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
        } else {
            $usernameCheck = $pdo->prepare(
                'SELECT 1 FROM public.admin WHERE username = :username LIMIT 1'
            );
            $usernameCheck->execute(['username' => $username]);
            if ($usernameCheck->fetchColumn()) {
                $errors[] = 'Username admin tersebut sudah digunakan.';
            }
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password awal minimal 8 karakter.';
        }
        if (!$errors) {
            $statement = $pdo->prepare(
                'INSERT INTO public.admin (nama_admin, username, password)
                 VALUES (:name, :username, :password) RETURNING id_admin'
            );
            $statement->execute([
                'name' => $name,
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $success = 'Admin ditambahkan. Username login: ' . $username . ' (ID ' . $statement->fetchColumn() . ').';
        }
    } elseif ($action === 'toggle_user') {
        $entity = post_value('entity');
        $id = filter_var(post_value('id'), FILTER_VALIDATE_INT);
        if (!in_array($entity, ['admin', 'guru', 'siswa'], true) || !$id || $id < 1) {
            $errors[] = 'Data akun tidak valid.';
        } elseif ($entity === 'admin' && (int) $id === (int) $user['id']) {
            $errors[] = 'Akun Tata Usaha yang sedang digunakan tidak dapat dinonaktifkan.';
        } elseif (!$errors) {
            $tables = ['admin' => 'admin', 'guru' => 'guru', 'siswa' => 'siswa'];
            $idColumns = ['admin' => 'id_admin', 'guru' => 'id_guru', 'siswa' => 'id_siswa'];
            $table = $tables[$entity];
            $idColumn = $idColumns[$entity];
            $statement = $pdo->prepare(
                "UPDATE public.{$table} SET status_aktif = NOT status_aktif, tgl_update = now()
                 WHERE {$idColumn} = :id"
            );
            $statement->execute(['id' => $id]);
            $success = 'Status akun berhasil diubah.';
        }
    } elseif ($action === 'update_teacher') {
        $id = filter_var(post_value('id'), FILTER_VALIDATE_INT);
        $name = trim(post_value('nama'));
        $gender = post_value('jenis_kelamin');
        $phone = trim(post_value('no_hp'));
        $teacherStatus = trim(post_value('status_guru'));
        if (!$id || $id < 1 || $name === '' || $phone === '' || $teacherStatus === '' || !in_array($gender, ['Laki-laki', 'Perempuan'], true)) {
            $errors[] = 'Periksa kembali data guru.';
        } elseif (!$errors) {
            $statement = $pdo->prepare(
                'UPDATE public.guru SET nama_guru = :name, jenis_kelamin = :gender,
                 no_hp = :phone, status_guru = :teacher_status, tgl_update = now()
                 WHERE id_guru = :id'
            );
            $statement->execute([
                'name' => $name,
                'gender' => $gender,
                'phone' => $phone,
                'teacher_status' => $teacherStatus,
                'id' => $id,
            ]);
            $success = 'Data guru berhasil diperbarui.';
        }
    } elseif ($action === 'update_admin') {
        $id = filter_var(post_value('id'), FILTER_VALIDATE_INT);
        $name = trim(post_value('nama'));
        $username = trim(post_value('username'));
        if (!$id || $id < 1 || $name === '' || !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Periksa kembali nama dan username admin.';
        } else {
            $usernameCheck = $pdo->prepare(
                'SELECT 1 FROM public.admin WHERE username = :username AND id_admin <> :id LIMIT 1'
            );
            $usernameCheck->execute(['username' => $username, 'id' => $id]);
            if ($usernameCheck->fetchColumn()) {
                $errors[] = 'Username admin tersebut sudah digunakan.';
            }
        }
        if (!$errors) {
            $statement = $pdo->prepare(
                'UPDATE public.admin
                 SET nama_admin = :name, username = :username, tgl_update = now()
                 WHERE id_admin = :id'
            );
            $statement->execute(['name' => $name, 'username' => $username, 'id' => $id]);
            $success = 'Data admin berhasil diperbarui.';
            if ((int) $user['id'] === (int) $id) {
                $_SESSION['user']['nama'] = $name;
            }
        }
    } elseif ($action === 'update_student') {
        $id = filter_var(post_value('id'), FILTER_VALIDATE_INT);
        $name = trim(post_value('nama'));
        $gender = post_value('jenis_kelamin');
        $classId = filter_var(post_value('id_kelas'), FILTER_VALIDATE_INT);
        if (!$id || $id < 1 || $name === '' || !in_array($gender, ['Laki-laki', 'Perempuan'], true) || !$classId || $classId < 1) {
            $errors[] = 'Periksa kembali data siswa.';
        } else {
            $classCheck = $pdo->prepare(
                'SELECT 1 FROM public.kelas WHERE id_kelas = :id AND status_aktif = TRUE LIMIT 1'
            );
            $classCheck->execute(['id' => $classId]);
            if (!$classCheck->fetchColumn()) {
                $errors[] = 'Kelas tujuan tidak aktif atau tidak ditemukan.';
            }
        }
        if (!$errors) {
            $statement = $pdo->prepare(
                'UPDATE public.siswa SET nama_siswa = :name, jenis_kelamin = :gender,
                 id_kelas = :class_id, tgl_update = now() WHERE id_siswa = :id'
            );
            $statement->execute([
                'name' => $name,
                'gender' => $gender,
                'class_id' => $classId,
                'id' => $id,
            ]);
            $success = 'Data siswa berhasil diperbarui.';
        }
    } elseif ($action === 'add_class') {
        $className = trim(post_value('nama_kelas'));
        $grade = trim(post_value('tingkat'));
        $major = trim(post_value('jurusan'));
        $teacherId = filter_var(post_value('id_guru'), FILTER_VALIDATE_INT);
        if ($className === '' || $grade === '' || $major === '' || !$teacherId || $teacherId < 1) {
            $errors[] = 'Lengkapi nama, tingkat, jurusan, dan wali kelas.';
        } else {
            $teacherCheck = $pdo->prepare(
                'SELECT 1 FROM public.guru WHERE id_guru = :id AND status_aktif = TRUE LIMIT 1'
            );
            $teacherCheck->execute(['id' => $teacherId]);
            if (!$teacherCheck->fetchColumn()) {
                $errors[] = 'Wali kelas tidak aktif atau tidak ditemukan.';
            }
        }
        if (!$errors) {
            $statement = $pdo->prepare(
                'INSERT INTO public.kelas (nama_kelas, tingkat, jurusan, id_guru)
                 VALUES (:class_name, :grade, :major, :teacher_id)'
            );
            $statement->execute([
                'class_name' => $className,
                'grade' => $grade,
                'major' => $major,
                'teacher_id' => $teacherId,
            ]);
            $success = 'Kelas berhasil ditambahkan.';
        }
    } elseif ($action === 'update_class') {
        $id = filter_var(post_value('id'), FILTER_VALIDATE_INT);
        $className = trim(post_value('nama_kelas'));
        $grade = trim(post_value('tingkat'));
        $major = trim(post_value('jurusan'));
        $teacherId = filter_var(post_value('id_guru'), FILTER_VALIDATE_INT);
        if (!$id || $id < 1 || $className === '' || $grade === '' || $major === '' || !$teacherId || $teacherId < 1) {
            $errors[] = 'Periksa kembali nama kelas, tingkat, jurusan, dan wali kelas.';
        } else {
            $teacherCheck = $pdo->prepare(
                'SELECT 1 FROM public.guru WHERE id_guru = :id AND status_aktif = TRUE LIMIT 1'
            );
            $teacherCheck->execute(['id' => $teacherId]);
            if (!$teacherCheck->fetchColumn()) {
                $errors[] = 'Wali kelas tidak aktif atau tidak ditemukan.';
            }
        }
        if (!$errors) {
            $statement = $pdo->prepare(
                'UPDATE public.kelas
                 SET nama_kelas = :class_name, tingkat = :grade, jurusan = :major,
                     id_guru = :teacher_id, tgl_update = now()
                 WHERE id_kelas = :id'
            );
            $statement->execute([
                'class_name' => $className,
                'grade' => $grade,
                'major' => $major,
                'teacher_id' => $teacherId,
                'id' => $id,
            ]);
            $success = 'Data kelas berhasil diperbarui.';
        }
    } elseif ($action === 'toggle_class') {
        $id = filter_var(post_value('id'), FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            $errors[] = 'Kelas tidak valid.';
        } elseif (!$errors) {
            $statement = $pdo->prepare(
                'UPDATE public.kelas SET status_aktif = NOT status_aktif, tgl_update = now()
                 WHERE id_kelas = :id'
            );
            $statement->execute(['id' => $id]);
            $success = 'Status kelas berhasil diubah.';
        }
    } else {
        $errors[] = 'Aksi tidak dikenali.';
    }
}

$teachers = $pdo->query(
    'SELECT id_guru, nama_guru, jenis_kelamin, no_hp, status_guru, status_aktif
     FROM public.guru ORDER BY nama_guru'
)->fetchAll();
$admins = $pdo->query(
    'SELECT id_admin, nama_admin, username, status_aktif
     FROM public.admin ORDER BY nama_admin'
)->fetchAll();
$students = $pdo->query(
    'SELECT s.id_siswa, s.nama_siswa, s.jenis_kelamin, s.status_aktif,
            s.id_kelas, k.nama_kelas, k.tingkat, k.jurusan
     FROM public.siswa s LEFT JOIN public.kelas k ON k.id_kelas = s.id_kelas
     ORDER BY s.nama_siswa'
)->fetchAll();
$allClasses = $pdo->query(
    'SELECT k.id_kelas, k.nama_kelas, k.tingkat, k.jurusan, k.id_guru,
            k.status_aktif, g.nama_guru
     FROM public.kelas k LEFT JOIN public.guru g ON g.id_guru = k.id_guru
     ORDER BY k.tingkat, k.nama_kelas'
)->fetchAll();
$activeTeachers = array_values(array_filter($teachers, static function ($teacher) {
    return $teacher['status_aktif'];
}));

app_header('Kelola data', 'kelola-data');
?>
<section class="page-heading"><div><span class="section-kicker">PANEL TATA USAHA</span><h1>Kelola data sekolah</h1><p>Atur data guru, siswa, kelas, dan akun akses mereka.</p></div><span class="page-icon pink">♙</span></section>
<?php foreach ($errors as $error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endforeach; ?>
<?php if ($success): ?><div class="success-box" role="status"><?= h($success) ?></div><?php endif; ?>

<section class="app-section">
    <div class="app-section-heading"><div><span class="section-kicker">TAMBAH AKUN</span><h2>Daftarkan pengguna</h2></div></div>
    <div class="management-grid">
        <form class="form-panel" method="post" action="kelola-data.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="add_admin">
            <h3>Akun Tata Usaha</h3>
            <label>Nama lengkap<input name="nama" required></label>
            <label>Username<input name="username" autocomplete="username" required></label>
            <label>Password awal<input name="password" type="password" minlength="8" required></label>
            <button class="button-primary" type="submit">Tambah admin</button>
        </form>
        <form class="form-panel" method="post" action="kelola-data.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="add_teacher">
            <h3>Akun guru</h3>
            <label>Nama lengkap<input name="nama" required></label>
            <label>Jenis kelamin<select name="jenis_kelamin" required><option value="">Pilih</option><option>Laki-laki</option><option>Perempuan</option></select></label>
            <label>Nomor HP<input name="no_hp" autocomplete="tel" required></label>
            <label>Status guru<input name="status_guru" value="aktif" required></label>
            <label>Password awal<input name="password" type="password" minlength="8" required></label>
            <button class="button-primary" type="submit">Tambah guru</button>
        </form>
        <form class="form-panel" method="post" action="kelola-data.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="add_student">
            <h3>Akun siswa</h3>
            <label>Nama lengkap<input name="nama" required></label>
            <label>Jenis kelamin<select name="jenis_kelamin" required><option value="">Pilih</option><option>Laki-laki</option><option>Perempuan</option></select></label>
            <label>Kelas<select name="id_kelas" required><option value="">Pilih kelas</option><?php foreach ($classes as $class): ?><option value="<?= h($class['id_kelas']) ?>"><?= h($class['nama_kelas'] . ' - ' . $class['tingkat'] . ' ' . $class['jurusan']) ?></option><?php endforeach; ?></select></label>
            <label>Password awal<input name="password" type="password" minlength="8" required></label>
            <button class="button-primary" type="submit" <?= !$classes ? 'disabled' : '' ?>>Tambah siswa</button>
            <?php if (!$classes): ?><p class="hint">Buat kelas aktif terlebih dahulu untuk mendaftarkan siswa.</p><?php endif; ?>
        </form>
    </div>
</section>

<section class="app-section">
    <div class="app-section-heading"><div><span class="section-kicker">PENGGUNA SEKOLAH</span><h2>Data Tata Usaha</h2></div><span class="count-pill"><?= count($admins) ?> akun</span></div>
    <div class="table-panel"><div class="table-scroll"><table>
        <thead><tr><th>ID</th><th>Nama / username</th><th>Status akun</th><th>Data</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($admins as $admin): ?><tr class="<?= $admin['status_aktif'] ? '' : 'row-inactive' ?>">
            <td><?= h($admin['id_admin']) ?></td><td><strong><?= h($admin['nama_admin']) ?></strong><small class="cell-subtitle"><?= h($admin['username']) ?></small></td>
            <td><span class="status-badge <?= $admin['status_aktif'] ? 'status-on' : 'status-off' ?>"><?= $admin['status_aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td><details class="row-edit"><summary>Edit data</summary><form method="post" action="kelola-data.php" class="edit-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="update_admin"><input type="hidden" name="id" value="<?= h($admin['id_admin']) ?>">
                <label>Nama<input name="nama" value="<?= h($admin['nama_admin']) ?>" required></label>
                <label>Username<input name="username" value="<?= h($admin['username']) ?>" required></label>
                <button class="button-primary" type="submit">Simpan</button>
            </form></details></td>
            <td><?php if ((int) $admin['id_admin'] === (int) $user['id']): ?><span class="hint">Akun Anda</span><?php else: ?><form method="post" action="kelola-data.php">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="entity" value="admin"><input type="hidden" name="id" value="<?= h($admin['id_admin']) ?>">
                <button class="text-button" type="submit"><?= $admin['status_aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form><?php endif; ?></td>
        </tr><?php endforeach; ?></tbody>
    </table></div></div>
</section>

<section class="app-section">
    <div class="app-section-heading"><div><span class="section-kicker">STRUKTUR KELAS</span><h2>Kelas & wali kelas</h2></div></div>
    <form class="form-panel inline-form" method="post" action="kelola-data.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="add_class">
        <label>Nama kelas<input name="nama_kelas" placeholder="Contoh: XII IPA 1" required></label>
        <label>Tingkat<input name="tingkat" placeholder="Contoh: XII" required></label>
        <label>Jurusan<input name="jurusan" placeholder="Contoh: IPA" required></label>
        <label>Wali kelas<select name="id_guru" required><option value="">Pilih guru</option><?php foreach ($activeTeachers as $teacher): ?><option value="<?= h($teacher['id_guru']) ?>"><?= h($teacher['nama_guru']) ?> (ID <?= h($teacher['id_guru']) ?>)</option><?php endforeach; ?></select></label>
        <button class="button-primary" type="submit" <?= !$activeTeachers ? 'disabled' : '' ?>>Tambah kelas</button>
    </form>
    <div class="table-panel"><div class="table-scroll"><table>
        <thead><tr><th>Kelas</th><th>Tingkat / jurusan</th><th>Wali kelas</th><th>Status</th><th>Edit data</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($allClasses as $class): ?><tr class="<?= $class['status_aktif'] ? '' : 'row-inactive' ?>">
            <td><strong><?= h($class['nama_kelas']) ?></strong></td><td><?= h($class['tingkat'] . ' / ' . $class['jurusan']) ?></td>
            <td><?= h($class['nama_guru'] ?? 'Guru tidak ditemukan') ?></td>
            <td><span class="status-badge <?= $class['status_aktif'] ? 'status-on' : 'status-off' ?>"><?= $class['status_aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td><details class="row-edit"><summary>Edit data</summary><form method="post" action="kelola-data.php" class="edit-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="update_class"><input type="hidden" name="id" value="<?= h($class['id_kelas']) ?>">
                <label>Nama kelas<input name="nama_kelas" value="<?= h($class['nama_kelas']) ?>" required></label>
                <label>Tingkat<input name="tingkat" value="<?= h($class['tingkat']) ?>" required></label>
                <label>Jurusan<input name="jurusan" value="<?= h($class['jurusan']) ?>" required></label>
                <label>Wali kelas<select name="id_guru" required><?php foreach ($activeTeachers as $teacher): ?><option value="<?= h($teacher['id_guru']) ?>" <?= (int) $class['id_guru'] === (int) $teacher['id_guru'] ? 'selected' : '' ?>><?= h($teacher['nama_guru']) ?></option><?php endforeach; ?></select></label>
                <button class="button-primary" type="submit" <?= !$activeTeachers ? 'disabled' : '' ?>>Simpan</button>
            </form></details></td>
            <td><form method="post" action="kelola-data.php"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_class"><input type="hidden" name="id" value="<?= h($class['id_kelas']) ?>"><button class="text-button" type="submit"><?= $class['status_aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form></td>
        </tr><?php endforeach; ?></tbody>
    </table></div></div>
</section>

<section class="app-section">
    <div class="app-section-heading"><div><span class="section-kicker">PENGGUNA SEKOLAH</span><h2>Data guru</h2></div><span class="count-pill"><?= count($teachers) ?> akun</span></div>
    <div class="table-panel"><div class="table-scroll"><table>
        <thead><tr><th>ID</th><th>Nama / jenis kelamin</th><th>Nomor HP</th><th>Status akun</th><th>Data</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($teachers as $teacher): ?><tr class="<?= $teacher['status_aktif'] ? '' : 'row-inactive' ?>">
            <td><?= h($teacher['id_guru']) ?></td>
            <td><strong><?= h($teacher['nama_guru']) ?></strong><small class="cell-subtitle"><?= h($teacher['jenis_kelamin']) ?></small></td>
            <td><?= h($teacher['no_hp']) ?></td>
            <td><span class="status-badge <?= $teacher['status_aktif'] ? 'status-on' : 'status-off' ?>"><?= $teacher['status_aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td><details class="row-edit"><summary>Edit data</summary><form method="post" action="kelola-data.php" class="edit-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="update_teacher"><input type="hidden" name="id" value="<?= h($teacher['id_guru']) ?>">
                <label>Nama<input name="nama" value="<?= h($teacher['nama_guru']) ?>" required></label>
                <label>Jenis kelamin<select name="jenis_kelamin"><option <?= $teacher['jenis_kelamin'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option><option <?= $teacher['jenis_kelamin'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option></select></label>
                <label>Nomor HP<input name="no_hp" value="<?= h($teacher['no_hp']) ?>" required></label>
                <label>Status guru<input name="status_guru" value="<?= h($teacher['status_guru']) ?>" required></label><button class="button-primary" type="submit">Simpan</button>
            </form></details></td>
            <td><form method="post" action="kelola-data.php"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="entity" value="guru"><input type="hidden" name="id" value="<?= h($teacher['id_guru']) ?>"><button class="text-button" type="submit"><?= $teacher['status_aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form></td>
        </tr><?php endforeach; ?></tbody>
    </table></div></div>
</section>

<section class="app-section">
    <div class="app-section-heading"><div><span class="section-kicker">PENGGUNA SEKOLAH</span><h2>Data siswa</h2></div><span class="count-pill"><?= count($students) ?> akun</span></div>
    <div class="table-panel"><div class="table-scroll"><table>
        <thead><tr><th>ID</th><th>Nama / jenis kelamin</th><th>Kelas</th><th>Status akun</th><th>Data</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($students as $student): ?><tr class="<?= $student['status_aktif'] ? '' : 'row-inactive' ?>">
            <td><?= h($student['id_siswa']) ?></td>
            <td><strong><?= h($student['nama_siswa']) ?></strong><small class="cell-subtitle"><?= h($student['jenis_kelamin']) ?></small></td>
            <td><?= h($student['nama_kelas'] ? $student['nama_kelas'] . ' / ' . $student['tingkat'] . ' ' . $student['jurusan'] : 'Tidak ada kelas') ?></td>
            <td><span class="status-badge <?= $student['status_aktif'] ? 'status-on' : 'status-off' ?>"><?= $student['status_aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td><details class="row-edit"><summary>Edit data</summary><form method="post" action="kelola-data.php" class="edit-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="update_student"><input type="hidden" name="id" value="<?= h($student['id_siswa']) ?>">
                <label>Nama<input name="nama" value="<?= h($student['nama_siswa']) ?>" required></label>
                <label>Jenis kelamin<select name="jenis_kelamin"><option <?= $student['jenis_kelamin'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option><option <?= $student['jenis_kelamin'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option></select></label>
                <label>Kelas<select name="id_kelas" required><?php foreach ($classes as $class): ?><option value="<?= h($class['id_kelas']) ?>" <?= (int) $student['id_kelas'] === (int) $class['id_kelas'] ? 'selected' : '' ?>><?= h($class['nama_kelas']) ?></option><?php endforeach; ?></select></label>
                <button class="button-primary" type="submit">Simpan</button>
            </form></details></td>
            <td><form method="post" action="kelola-data.php"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="entity" value="siswa"><input type="hidden" name="id" value="<?= h($student['id_siswa']) ?>"><button class="text-button" type="submit"><?= $student['status_aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form></td>
        </tr><?php endforeach; ?></tbody>
    </table></div></div>
</section>
<?php app_footer(); ?>
