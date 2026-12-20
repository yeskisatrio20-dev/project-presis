<?php

class ScheduleModel
{
    public function __construct(private PDO $db)
    {
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT id_jadwal, hari, jam_mulai, jam_selesai, status_aktif
             FROM public.jadwal_absensi
             WHERE lower(trim(hari)) IN (\'senin\', \'selasa\', \'rabu\', \'kamis\', \'jumat\')
             ORDER BY CASE lower(hari)
                WHEN \'senin\' THEN 1 WHEN \'selasa\' THEN 2 WHEN \'rabu\' THEN 3
                WHEN \'kamis\' THEN 4 WHEN \'jumat\' THEN 5 ELSE 6 END, jam_mulai'
        )->fetchAll();
    }

    public function toggle(int $id): void
    {
        $statement = $this->db->prepare(
            'UPDATE public.jadwal_absensi SET status_aktif = NOT status_aktif, tgl_update = now() WHERE id_jadwal = :id'
        );
        $statement->execute(['id' => $id]);
    }

    public function save(?int $id, string $day, string $start, string $end): void
    {
        if ($id) {
            $statement = $this->db->prepare(
                'UPDATE public.jadwal_absensi SET hari = :day, jam_mulai = :start_time,
                 jam_selesai = :end_time, tgl_update = now() WHERE id_jadwal = :id'
            );
            $statement->execute(['day' => $day, 'start_time' => $start, 'end_time' => $end, 'id' => $id]);
        } else {
            $statement = $this->db->prepare(
                'INSERT INTO public.jadwal_absensi (hari, jam_mulai, jam_selesai)
                 VALUES (:day, :start_time, :end_time)'
            );
            $statement->execute(['day' => $day, 'start_time' => $start, 'end_time' => $end]);
        }
    }
}
