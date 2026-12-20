<?php
require_once __DIR__ . '/koneksi.php';

$pdo->beginTransaction();
try {
    $statements = [
        'ALTER TABLE public.riwayat_rekap_absensi
         ADD COLUMN IF NOT EXISTS tgl_simpan timestamp without time zone NOT NULL DEFAULT now()',
        'ALTER TABLE public.riwayat_rekap_absensi
         DROP COLUMN IF EXISTS detail',
        'ALTER TABLE public.riwayat_rekap_absensi
         ADD COLUMN IF NOT EXISTS id_pembuat integer,
         ADD COLUMN IF NOT EXISTS id_tahun integer REFERENCES public.tahun_ajaran (id_tahun),
         ADD COLUMN IF NOT EXISTS id_siswa integer REFERENCES public.siswa (id_siswa),
         ADD COLUMN IF NOT EXISTS id_guru integer REFERENCES public.guru (id_guru),
         ADD COLUMN IF NOT EXISTS id_absensi integer REFERENCES public.absensi (id_absensi)',
        'ALTER TABLE public.riwayat_rekap_absensi
         DROP COLUMN IF EXISTS ringkasan',
        'UPDATE public.riwayat_rekap_absensi
         SET id_tahun = (SELECT id_tahun FROM public.tahun_ajaran
                         WHERE status_aktif = TRUE ORDER BY id_tahun DESC LIMIT 1)
         WHERE id_tahun IS NULL
           AND EXISTS (SELECT 1 FROM public.tahun_ajaran WHERE status_aktif = TRUE)',
    ];
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $error;
}

$rows = $pdo->query(
    'SELECT r.id_rekap, r.id_tahun, r.id_siswa, r.id_guru, r.id_absensi
     FROM public.riwayat_rekap_absensi r
     ORDER BY r.id_rekap'
);
foreach ($rows as $row) {
    echo var_export($row, true) . PHP_EOL;
}
