<?php

require_once dirname(__DIR__) . '/Models/ScheduleModel.php';

class ScheduleController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        $model = new ScheduleModel($this->db);
        $errors = [];
        $success = null;
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

        if ($user['role'] === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_is_valid(post_value('csrf_token', null))) {
                $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
            } else {
                $action = post_value('action');
                if ($action === 'toggle') {
                    $id = filter_var(post_value('id_jadwal'), FILTER_VALIDATE_INT);
                    if (!$id || $id < 1) {
                        $errors[] = 'Jadwal tidak valid.';
                    } else {
                        $model->toggle((int) $id);
                        $success = 'Status jadwal berhasil diubah.';
                    }
                } elseif ($action === 'save') {
                    $id = filter_var(post_value('id_jadwal'), FILTER_VALIDATE_INT);
                    $day = post_value('hari');
                    $start = post_value('jam_mulai');
                    $end = post_value('jam_selesai');
                    if (!in_array($day, $days, true)) {
                        $errors[] = 'Pilih hari yang valid.';
                    } elseif (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) {
                        $errors[] = 'Jam mulai dan selesai wajib diisi dengan format yang benar.';
                    } elseif ($start >= $end) {
                        $errors[] = 'Jam selesai harus setelah jam mulai.';
                    } else {
                        $model->save($id && $id > 0 ? (int) $id : null, $day, $start, $end);
                        $success = $id ? 'Jadwal berhasil diperbarui.' : 'Jadwal berhasil ditambahkan.';
                    }
                } else {
                    $errors[] = 'Aksi tidak dikenali.';
                }
            }
        }

        $schedules = $model->all();
        $this->view('schedule/index', compact('user', 'errors', 'success', 'days', 'schedules'));
    }
}
