<?php

require_once dirname(__DIR__) . '/Models/DashboardModel.php';

class DashboardController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        $model = new DashboardModel($this->db);
        $notificationModel = $model->notificationModel();
        $today = date('Y-m-d');
        $notificationErrors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_value('action') === 'mark_notification_read') {
            $notificationId = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT);
            if ($user['role'] !== 'siswa') {
                $notificationErrors[] = 'Aksi ini hanya tersedia untuk siswa.';
            } elseif (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
                $notificationErrors[] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
            } elseif ($notificationId === false || !$notificationModel->markReadForStudent($notificationId, (int) $user['id'], $today)) {
                $notificationErrors[] = 'Notifikasi hari ini tidak ditemukan.';
            } else {
                $this->redirect('dashboard.php?notifikasi=dibaca');
            }
        }

        $notifications = $notificationModel->latestForUser($user, $today);
        $stats = $model->stats($user, $today);
        $greeting = [
            'admin' => 'Kelola kegiatan sekolah dari satu tempat.',
            'guru' => 'Pantau dan validasi kehadiran kelas Anda.',
            'siswa' => 'Lihat jadwal dan catat kehadiran Anda.',
        ];
        $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $monthNames = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $todayLabel = $dayNames[(int) date('w')] . ', ' . date('d') . ' ' . $monthNames[(int) date('n')] . ' ' . date('Y');
        $this->view('dashboard/index', compact('user', 'notifications', 'notificationErrors', 'stats', 'greeting', 'todayLabel', 'today'));
    }
}
