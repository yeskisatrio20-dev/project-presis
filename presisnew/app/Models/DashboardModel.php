<?php

require_once dirname(__DIR__) . '/Models/NotificationModel.php';

class DashboardModel
{
    public function __construct(private PDO $db)
    {
    }

    public function notificationModel(): NotificationModel
    {
        return new NotificationModel($this->db);
    }

    public function stats(array $user, string $today): array
    {
        $role = $user['role'];
        if ($role === 'admin') {
            return [
                ['Siswa aktif', (int) $this->db->query('SELECT count(*) FROM public.siswa WHERE status_aktif = TRUE')->fetchColumn(), 'Akun siswa terdaftar'],
                ['Guru aktif', (int) $this->db->query('SELECT count(*) FROM public.guru WHERE status_aktif = TRUE')->fetchColumn(), 'Termasuk wali kelas'],
                ['Kelas aktif', (int) $this->db->query('SELECT count(*) FROM public.kelas WHERE status_aktif = TRUE')->fetchColumn(), 'Kelas yang dikelola'],
                ['Presensi hari ini', (int) $this->db->query('SELECT count(*) FROM public.absensi WHERE tanggal = CURRENT_DATE AND status_aktif = TRUE')->fetchColumn(), 'Catatan kehadiran'],
            ];
        }
        if ($role === 'guru') {
            $classCount = $this->db->prepare('SELECT count(*) FROM public.kelas WHERE id_guru = :id AND status_aktif = TRUE');
            $classCount->execute(['id' => $user['id']]);
            $studentCount = $this->db->prepare('SELECT count(*) FROM public.siswa s JOIN public.kelas k ON k.id_kelas = s.id_kelas WHERE k.id_guru = :id AND k.status_aktif = TRUE AND s.status_aktif = TRUE');
            $studentCount->execute(['id' => $user['id']]);
            $todayCount = $this->db->prepare('SELECT count(*) FROM public.absensi a JOIN public.siswa s ON s.id_siswa = a.id_siswa JOIN public.kelas k ON k.id_kelas = s.id_kelas WHERE k.id_guru = :id AND a.tanggal = CURRENT_DATE AND a.status_aktif = TRUE');
            $todayCount->execute(['id' => $user['id']]);
            return [
                ['Kelas binaan', (int) $classCount->fetchColumn(), 'Kelas yang Anda ampu'],
                ['Siswa binaan', (int) $studentCount->fetchColumn(), 'Siswa di kelas Anda'],
                ['Presensi hari ini', (int) $todayCount->fetchColumn(), 'Sudah tercatat'],
            ];
        }
        $attendanceCount = $this->db->prepare('SELECT count(*) FROM public.absensi WHERE id_siswa = :id AND status_aktif = TRUE');
        $attendanceCount->execute(['id' => $user['id']]);
        $last = $this->db->prepare('SELECT a.tanggal, a.jam_absen, sk.keterangan_kehadiran FROM public.absensi a JOIN public.status_kehadiran sk ON sk.id_status = a.id_status WHERE a.id_siswa = :id AND a.status_aktif = TRUE ORDER BY a.tanggal DESC, a.jam_absen DESC LIMIT 1');
        $last->execute(['id' => $user['id']]);
        $lastAttendance = $last->fetch();
        return [
            ['Presensi tercatat', (int) $attendanceCount->fetchColumn(), 'Total catatan kehadiran'],
            ['Presensi terakhir', $lastAttendance ? h($lastAttendance['keterangan_kehadiran']) : '—', $lastAttendance ? date('d M Y', strtotime($lastAttendance['tanggal'])) : 'Belum ada catatan'],
        ];
    }
}
