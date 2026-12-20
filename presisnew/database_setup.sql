CREATE TABLE IF NOT EXISTS public.pengaturan_sekolah (
    id_pengaturan smallint PRIMARY KEY DEFAULT 1 CHECK (id_pengaturan = 1),
    nama_sekolah character varying NOT NULL DEFAULT 'Sekolah',
    latitude double precision,
    longitude double precision,
    radius_gps integer NOT NULL DEFAULT 150 CHECK (radius_gps BETWEEN 10 AND 5000),
    tgl_update timestamp without time zone NOT NULL DEFAULT now(),
    CHECK (
        (latitude IS NULL AND longitude IS NULL)
        OR (latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)
    )
);

CREATE TABLE IF NOT EXISTS public.riwayat_rekap_absensi (
    id_rekap bigserial PRIMARY KEY,
    role_pembuat character varying(20) NOT NULL
        CHECK (role_pembuat IN ('admin', 'guru', 'siswa')),
    id_pembuat integer NOT NULL,
    tanggal_mulai date NOT NULL,
    tanggal_sampai date NOT NULL,
    total_catatan integer NOT NULL CHECK (total_catatan >= 0),
    ringkasan text NOT NULL,
    tgl_simpan timestamp without time zone NOT NULL DEFAULT now(),
    id_tahun integer REFERENCES public.tahun_ajaran (id_tahun),
    id_siswa integer REFERENCES public.siswa (id_siswa),
    id_guru integer REFERENCES public.guru (id_guru),
    id_absensi integer REFERENCES public.absensi (id_absensi),
    CHECK (tanggal_mulai <= tanggal_sampai)
);

ALTER TABLE public.riwayat_rekap_absensi
    ADD COLUMN IF NOT EXISTS tgl_simpan timestamp without time zone NOT NULL DEFAULT now();
ALTER TABLE public.riwayat_rekap_absensi
    DROP COLUMN IF EXISTS detail;
ALTER TABLE public.riwayat_rekap_absensi
    ADD COLUMN IF NOT EXISTS ringkasan text NOT NULL DEFAULT '[]';
ALTER TABLE public.riwayat_rekap_absensi
    ADD COLUMN IF NOT EXISTS id_pembuat integer,
    ADD COLUMN IF NOT EXISTS id_tahun integer REFERENCES public.tahun_ajaran (id_tahun),
    ADD COLUMN IF NOT EXISTS id_siswa integer REFERENCES public.siswa (id_siswa),
    ADD COLUMN IF NOT EXISTS id_guru integer REFERENCES public.guru (id_guru),
    ADD COLUMN IF NOT EXISTS id_absensi integer REFERENCES public.absensi (id_absensi);

CREATE INDEX IF NOT EXISTS idx_riwayat_rekap_pembuat
    ON public.riwayat_rekap_absensi (role_pembuat, id_pembuat, tgl_simpan DESC, id_rekap DESC);

ALTER TABLE public.qr_code
    ADD COLUMN IF NOT EXISTS id_jadwal integer
    REFERENCES public.jadwal_absensi (id_jadwal);

