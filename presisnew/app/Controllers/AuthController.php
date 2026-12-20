<?php

require_once dirname(__DIR__) . '/Models/AccountModel.php';

class AuthController extends Controller
{
    public function login(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirect('index.php');
        }

        $errors = [];
        $role = post_value('role', 'siswa');
        $identifier = trim(post_value('identifier'));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_is_valid(post_value('csrf_token', null))) {
                $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
            }
            if (!in_array($role, ['admin', 'guru', 'siswa'], true)) {
                $errors[] = 'Pilih jenis akun yang valid.';
            }

            $password = post_value('password');
            if ($identifier === '' || $password === '') {
                $errors[] = 'ID/username dan password wajib diisi.';
            }

            if (!$errors) {
                $model = new AccountModel($this->db);
                $account = $model->findForLogin($role, $identifier);
                $valid = false;
                $upgradeLegacy = false;

                if ($account && is_string($account['password'])) {
                    $stored = $account['password'];
                    if (!empty(password_get_info($stored)['algo'])) {
                        $valid = password_verify($password, $stored);
                    } elseif (hash_equals($stored, $password)) {
                        $valid = true;
                        $upgradeLegacy = true;
                    }
                }

                if ($account && $valid) {
                    if ($upgradeLegacy) {
                        $model->upgradeLegacyPassword($role, (int) $account['id'], $password);
                    }
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => (int) $account['id'],
                        'nama' => $account['nama'],
                        'role' => $role,
                    ];
                    $this->redirect('index.php');
                }
                $errors[] = 'ID/username, password, atau jenis akun tidak sesuai.';
            }
        }

        $this->view('auth/login', compact('errors', 'role', 'identifier'));
    }

    public function register(): void
    {
        $errors = [];
        $success = false;
        $role = post_value('role', 'siswa');
        $name = trim(post_value('name'));
        $newAccountId = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_is_valid(post_value('csrf_token', null))) {
                $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
            }
            if (!in_array($role, ['admin', 'guru', 'siswa'], true)) {
                $errors[] = 'Pilih jenis akun yang valid.';
            }
            if ($name === '') {
                $errors[] = 'Nama wajib diisi.';
            }
            $password = post_value('password');
            if (strlen($password) < 8) {
                $errors[] = 'Password minimal 8 karakter.';
            }
            if ($password !== post_value('password_confirmation')) {
                $errors[] = 'Konfirmasi password tidak sama.';
            }

            $data = ['role' => $role, 'name' => $name, 'password' => $password];
            $model = new AccountModel($this->db);

            if ($role === 'admin') {
                $data['username'] = trim(post_value('username'));
                $registrationKey = getenv('ADMIN_REGISTRATION_KEY');
                if (!is_string($registrationKey) || $registrationKey === '') {
                    $errors[] = 'Registrasi admin belum diaktifkan. Atur ADMIN_REGISTRATION_KEY pada konfigurasi server.';
                } elseif (!hash_equals($registrationKey, post_value('registration_key'))) {
                    $errors[] = 'Kunci registrasi admin tidak valid.';
                }
                if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $data['username'])) {
                    $errors[] = 'Username admin tidak valid.';
                } else {
                    $check = $this->db->prepare('SELECT 1 FROM public.admin WHERE username = :username LIMIT 1');
                    $check->execute(['username' => $data['username']]);
                    if ($check->fetchColumn()) {
                        $errors[] = 'Username tersebut sudah digunakan.';
                    }
                }
            } elseif ($role === 'guru') {
                $data['gender'] = post_value('jenis_kelamin');
                $data['phone'] = trim(post_value('no_hp'));
                $data['teacher_status'] = trim(post_value('status_guru'));
                if (!in_array($data['gender'], ['Laki-laki', 'Perempuan'], true)
                    || $data['phone'] === '' || $data['teacher_status'] === '') {
                    $errors[] = 'Lengkapi data guru dengan benar.';
                }
            } else {
                $data['gender'] = post_value('jenis_kelamin');
                $data['class_id'] = filter_var(post_value('id_kelas'), FILTER_VALIDATE_INT);
                if (!in_array($data['gender'], ['Laki-laki', 'Perempuan'], true)
                    || !$data['class_id'] || $data['class_id'] < 1) {
                    $errors[] = 'Lengkapi data siswa dengan benar.';
                } else {
                    $check = $this->db->prepare(
                        'SELECT 1 FROM public.kelas WHERE id_kelas = :id AND status_aktif = TRUE LIMIT 1'
                    );
                    $check->execute(['id' => $data['class_id']]);
                    if (!$check->fetchColumn()) {
                        $errors[] = 'Kelas tidak tersedia atau sudah tidak aktif.';
                    }
                }
            }

            if (!$errors) {
                $newAccountId = $model->create($data);
                $success = true;
            }
        }

        $model = new AccountModel($this->db);
        $classes = $model->activeClasses();
        $this->view('auth/register', compact('errors', 'success', 'role', 'name', 'newAccountId', 'classes'));
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid(post_value('csrf_token', null))) {
            http_response_code(400);
            exit('Permintaan logout tidak valid.');
        }
        $_SESSION = [];
        session_destroy();
        $this->redirect('login.php?logout=1');
    }
}
