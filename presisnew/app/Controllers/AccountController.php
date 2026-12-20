<?php

require_once dirname(__DIR__) . '/Models/AccountModel.php';

class AccountController extends Controller
{
    public function manage(): void
    {
        $this->requireUser(['admin']);
        $errors = [];
        $success = false;
        $role = post_value('role', 'guru');
        $accountId = post_value('account_id');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_is_valid(post_value('csrf_token', null))) {
                $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
            }
            if (!in_array($role, ['admin', 'guru', 'siswa'], true)) {
                $errors[] = 'Pilih jenis akun yang valid.';
            }
            $validId = filter_var($accountId, FILTER_VALIDATE_INT);
            if (!$validId || $validId < 1) {
                $errors[] = 'Masukkan ID akun yang valid.';
            }
            $password = post_value('password');
            if (strlen($password) < 8) {
                $errors[] = 'Password minimal 8 karakter.';
            }
            if ($password !== post_value('password_confirmation')) {
                $errors[] = 'Konfirmasi password tidak sama.';
            }
            if (!$errors) {
                $model = new AccountModel($this->db);
                if ($model->updatePassword($role, (int) $validId, $password)) {
                    $success = true;
                    $accountId = '';
                } else {
                    $errors[] = 'Akun aktif tidak ditemukan. Periksa kembali jenis akun dan ID.';
                }
            }
        }

        $this->view('accounts/manage', compact('errors', 'success', 'role', 'accountId'));
    }
}
