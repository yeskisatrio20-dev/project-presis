<?php


require_app_user();
$user = $_SESSION['user'];
$role = $user['role'];
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS public.riwayat_rekap_absensi (
        id_rekap bigserial PRIMARY KEY,
        role_pembuat character varying(20) NOT NULL
            CHECK (role_pembuat IN (\'admin\', \'guru\', \'siswa\')),
        id_pembuat integer NOT NULL,
        tanggal_mulai date NOT NULL,
        tanggal_sampai date NOT NULL,
        total_catatan integer NOT NULL CHECK (total_catatan >= 0),
        tgl_simpan timestamp without time zone NOT NULL DEFAULT now(),
        id_tahun integer REFERENCES public.tahun_ajaran (id_tahun),
        id_siswa integer REFERENCES public.siswa (id_siswa),
        id_guru integer REFERENCES public.guru (id_guru),
        id_absensi integer REFERENCES public.absensi (id_absensi),
        CHECK (tanggal_mulai <= tanggal_sampai)
    )'
);
$pdo->exec(
    'ALTER TABLE public.riwayat_rekap_absensi
     ADD COLUMN IF NOT EXISTS tgl_simpan timestamp without time zone NOT NULL DEFAULT now()'
);
$pdo->exec(
    'ALTER TABLE public.riwayat_rekap_absensi DROP COLUMN IF EXISTS detail'
);
$pdo->exec(
    'ALTER TABLE public.riwayat_rekap_absensi
     DROP COLUMN IF EXISTS ringkasan'
);
$pdo->exec(
    'ALTER TABLE public.riwayat_rekap_absensi
     ADD COLUMN IF NOT EXISTS id_pembuat integer,
     ADD COLUMN IF NOT EXISTS id_tahun integer REFERENCES public.tahun_ajaran (id_tahun),
     ADD COLUMN IF NOT EXISTS id_siswa integer REFERENCES public.siswa (id_siswa),
     ADD COLUMN IF NOT EXISTS id_guru integer REFERENCES public.guru (id_guru),
     ADD COLUMN IF NOT EXISTS id_absensi integer REFERENCES public.absensi (id_absensi)'
);
$pdo->exec(
    'UPDATE public.riwayat_rekap_absensi
     SET id_tahun = (
         SELECT id_tahun FROM public.tahun_ajaran
         WHERE status_aktif = TRUE
         ORDER BY id_tahun DESC
         LIMIT 1
     )
     WHERE id_tahun IS NULL
       AND EXISTS (SELECT 1 FROM public.tahun_ajaran WHERE status_aktif = TRUE)'

);
$legacyReports = $pdo->query(
    'SELECT id_rekap, role_pembuat, id_pembuat, tanggal_mulai,
            tanggal_sampai, total_catatan, id_tahun
     FROM public.riwayat_rekap_absensi
     WHERE total_catatan BETWEEN 1 AND 500
       AND id_absensi IS NULL'
)->fetchAll();
foreach ($legacyReports as $legacyReport) {
    $legacyWhere = 'a.status_aktif = TRUE
        AND a.tanggal BETWEEN :start_date AND :end_date';
    if ($legacyReport['role_pembuat'] === 'siswa') {
        $legacyWhere .= ' AND a.id_siswa = :owner_id';
    } elseif ($legacyReport['role_pembuat'] === 'guru') {
        $legacyWhere .= ' AND k.id_guru = :owner_id';
    }

    $legacyRecordsQuery = $pdo->prepare(
        'SELECT a.id_absensi, a.tanggal, a.jam_absen, s.id_siswa,
                s.nama_siswa, k.id_guru, k.nama_kelas,
                sk.keterangan_kehadiran
         FROM public.absensi a
         JOIN public.status_kehadiran sk ON sk.id_status = a.id_status
         JOIN public.siswa s ON s.id_siswa = a.id_siswa
         JOIN public.kelas k ON k.id_kelas = s.id_kelas
         WHERE ' . $legacyWhere . '
         ORDER BY a.tanggal DESC, k.nama_kelas, s.nama_siswa
         LIMIT 501'
    );
    $legacyParams = [
        'start_date' => $legacyReport['tanggal_mulai'],
        'end_date' => $legacyReport['tanggal_sampai'],
    ];
    if ($legacyReport['role_pembuat'] !== 'admin') {
        $legacyParams['owner_id'] = $legacyReport['id_pembuat'];
    }
    $legacyRecordsQuery->execute($legacyParams);
    $legacyRecords = $legacyRecordsQuery->fetchAll();
    if (count($legacyRecords) !== (int) $legacyReport['total_catatan']) {
        continue;
    }

    $pdo->beginTransaction();
    try {
        $primaryLegacyRecord = $legacyRecords[0];
        $restoreReport = $pdo->prepare(
            'UPDATE public.riwayat_rekap_absensi
              SET id_absensi = :attendance_id,
                 id_siswa = :student_id,
                 id_guru = :teacher_id
             WHERE id_rekap = :report_id AND id_absensi IS NULL'
        );
        $restoreReport->execute([
            'attendance_id' => $primaryLegacyRecord['id_absensi'],
            'student_id' => $primaryLegacyRecord['id_siswa'],
            'teacher_id' => $primaryLegacyRecord['id_guru'],
            'report_id' => $legacyReport['id_rekap'],
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
$pdo->exec(
    'CREATE INDEX IF NOT EXISTS idx_riwayat_rekap_pembuat
     ON public.riwayat_rekap_absensi (role_pembuat, id_pembuat, tgl_simpan DESC, id_rekap DESC)'
);
$today = date('Y-m-d');
$defaultStart = date('Y-m-01');
$requestData = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$startDate = is_string($requestData['mulai'] ?? null) ? $requestData['mulai'] : $defaultStart;
$endDate = is_string($requestData['sampai'] ?? null) ? $requestData['sampai'] : $today;
$errors = [];
$success = !empty($_GET['tersimpan']) ? 'Riwayat rekap berhasil disimpan.' : null;
$datePattern = '/^\d{4}-\d{2}-\d{2}$/';
$startObject = DateTime::createFromFormat('!Y-m-d', $startDate);
$endObject = DateTime::createFromFormat('!Y-m-d', $endDate);
if (!preg_match($datePattern, $startDate) || !$startObject || $startObject->format('Y-m-d') !== $startDate
    || !preg_match($datePattern, $endDate) || !$endObject || $endObject->format('Y-m-d') !== $endDate
    || $startDate > $endDate) {
    $startDate = $defaultStart;
    $endDate = $today;
    $errors[] = 'Rentang tanggal tidak valid. Rentang dikembalikan ke bulan ini.';
}

$savedReport = null;
$historyId = $_GET['riwayat'] ?? null;
if ($historyId !== null) {
    if (!is_string($historyId) || !ctype_digit($historyId) || (int) $historyId < 1) {
        $errors[] = 'Riwayat rekap tidak valid.';
    } else {
        $savedReportQuery = $pdo->prepare(
            'SELECT id_rekap, tanggal_mulai, tanggal_sampai, total_catatan, tgl_simpan
             FROM public.riwayat_rekap_absensi
             WHERE id_rekap = :history_id
               AND role_pembuat = :role AND id_pembuat = :user_id'
        );
        $savedReportQuery->execute([
            'history_id' => (int) $historyId,
            'role' => $role,
            'user_id' => $user['id'],
        ]);
        $savedReport = $savedReportQuery->fetch();
        if (!$savedReport) {
            $errors[] = 'Riwayat rekap tidak ditemukan.';
        } else {
            $startDate = $savedReport['tanggal_mulai'];
            $endDate = $savedReport['tanggal_sampai'];
        }
    }
}

$where = 'a.status_aktif = TRUE AND a.tanggal BETWEEN :start_date AND :end_date';
$params = ['start_date' => $startDate, 'end_date' => $endDate];
if ($role === 'siswa') {
    $where .= ' AND a.id_siswa = :student_id';
    $params['student_id'] = $user['id'];
} elseif ($role === 'guru') {
    $where .= ' AND k.id_guru = :teacher_id';
    $params['teacher_id'] = $user['id'];
}

$records = [];
$summaryQuery = $pdo->prepare(
    'SELECT sk.keterangan_kehadiran, count(*) AS total
     FROM public.absensi a
     JOIN public.status_kehadiran sk ON sk.id_status = a.id_status
     JOIN public.siswa s ON s.id_siswa = a.id_siswa
     JOIN public.kelas k ON k.id_kelas = s.id_kelas
     WHERE ' . $where . '
     GROUP BY sk.id_status, sk.keterangan_kehadiran
     ORDER BY sk.id_status'
);
$summaryQuery->execute($params);
$summary = $summaryQuery->fetchAll();

$recordsQuery = $pdo->prepare(
    'SELECT a.id_absensi, a.tanggal, a.jam_absen,
            s.id_siswa, s.nama_siswa, k.id_guru,
            k.nama_kelas, sk.keterangan_kehadiran
     FROM public.absensi a
     JOIN public.status_kehadiran sk ON sk.id_status = a.id_status
     JOIN public.siswa s ON s.id_siswa = a.id_siswa
     JOIN public.kelas k ON k.id_kelas = s.id_kelas
     WHERE ' . $where . '
     ORDER BY a.tanggal DESC, k.nama_kelas, s.nama_siswa
     LIMIT 500'
);
$recordsQuery->execute($params);
$records = $recordsQuery->fetchAll();
$totalRecords = array_sum(array_map(static function ($item) {
    return (int) $item['total'];
}, $summary));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_value('aksi') === 'simpan') {
    if (!csrf_is_valid(post_value('csrf_token', null))) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $activeSchoolYearQuery = $pdo->query(
            'SELECT id_tahun
             FROM public.tahun_ajaran
             WHERE status_aktif = TRUE
             ORDER BY id_tahun DESC
             LIMIT 1'
        );
        $activeSchoolYearId = $activeSchoolYearQuery->fetchColumn();
        if ($activeSchoolYearId === false) {
            $errors[] = 'Tidak ada tahun ajaran aktif. Aktifkan tahun ajaran sebelum menyimpan rekap.';
        } else {
            $pdo->beginTransaction();
            try {
                $primaryRecord = $records[0] ?? null;
                $saveReport = $pdo->prepare(
                    'INSERT INTO public.riwayat_rekap_absensi
                        (role_pembuat, id_pembuat, tanggal_mulai, tanggal_sampai,
                         total_catatan, id_tahun, id_siswa, id_guru, id_absensi)
                     VALUES
                        (:role, :user_id, :start_date, :end_date, :total,
                         :school_year_id, :student_id, :teacher_id, :attendance_id)
                     RETURNING id_rekap'
                );
                $saveReport->execute([
                    'role' => $role,
                    'user_id' => $user['id'],
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'total' => $totalRecords,
                    'school_year_id' => $activeSchoolYearId,
                    'student_id' => $primaryRecord['id_siswa'] ?? ($role === 'siswa' ? $user['id'] : null),
                    'teacher_id' => $primaryRecord['id_guru'] ?? ($role === 'guru' ? $user['id'] : null),
                    'attendance_id' => $primaryRecord['id_absensi'] ?? null,
                ]);
                $savedId = $saveReport->fetchColumn();
                $pdo->commit();
                header('Location: rekap.php?riwayat=' . (int) $savedId . '&tersimpan=1');
                exit;
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }
        }
    }
}

$historyQuery = $pdo->prepare(
    'SELECT id_rekap, tanggal_mulai, tanggal_sampai, total_catatan, tgl_simpan
     FROM public.riwayat_rekap_absensi
     WHERE role_pembuat = :role AND id_pembuat = :user_id
     ORDER BY tgl_simpan DESC, id_rekap DESC
     LIMIT 20'
);
$historyQuery->execute(['role' => $role, 'user_id' => $user['id']]);
$reportHistory = $historyQuery->fetchAll();

app_header('Rekap kehadiran', 'rekap');
?>
<section class="page-heading">
    <div><span class="section-kicker">LAPORAN KEHADIRAN</span><h1><?= $role === 'siswa' ? 'Rekap presensi saya' : ($role === 'guru' ? 'Rekap siswa binaan' : 'Rekap seluruh siswa') ?></h1>
    <p>Data dihitung langsung dari catatan kehadiran pada sistem.</p></div><span class="page-icon sky">▤</span>
</section>
<?php foreach ($errors as $error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endforeach; ?>
<?php if ($success): ?><div class="success-box" role="status"><?= h($success) ?></div><?php endif; ?>

<section class="app-section report-filter-panel">
    <div class="report-filter-layout">
        <form class="filter-form report-date-filter" method="get" action="rekap.php">
            <label>Dari tanggal<input type="date" name="mulai" value="<?= h($startDate) ?>" required></label>
            <label>Sampai tanggal<input type="date" name="sampai" value="<?= h($endDate) ?>" required></label>
            <button class="button-primary" type="submit">Tampilkan rekap</button>
        </form>
        <div class="report-actions">
            <form method="post" action="rekap.php">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="mulai" value="<?= h($startDate) ?>">
                <input type="hidden" name="sampai" value="<?= h($endDate) ?>">
                <button class="button-secondary" type="submit">Simpan rekap</button>
            </form>
            <button class="button-secondary" type="button" onclick="window.print()">Cetak</button>
        </div>
    </div>
</section>
<?php if ($savedReport): ?><p class="hint">Rentang tanggal dari riwayat yang disimpan pada <?= h(date('d M Y H:i', strtotime($savedReport['tgl_simpan']))) ?>. Data presensi menampilkan catatan terbaru.</p><?php endif; ?>

<section class="stats-grid report-stats">
    <article class="stat-card stat-card-0"><span>Total catatan</span><strong><?= h($totalRecords) ?></strong><small>Dalam rentang tanggal terpilih</small><i>▤</i></article>
    <?php foreach (array_slice($summary, 0, 3) as $index => $item): ?>
        <article class="stat-card stat-card-<?= ($index + 1) % 4 ?>"><span><?= h(ucfirst($item['keterangan_kehadiran'])) ?></span><strong><?= h($item['total']) ?></strong><small>Catatan kehadiran</small><i><?= ['✓', '◷', '✦'][$index] ?></i></article>
    <?php endforeach; ?>
</section>

<section class="app-section">
    <div class="app-section-heading"><div><span class="section-kicker">DETAIL PRESENSI</span><h2>Riwayat kehadiran</h2></div><span class="count-pill"><?= count($records) ?> catatan</span></div>
    <div class="table-panel"><div class="table-scroll"><table>
        <thead><tr><?php if ($role !== 'siswa'): ?><th>ID siswa</th><th>Nama siswa</th><th>Kelas</th><?php endif; ?><th>Tanggal</th><th>Jam</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($records as $record): ?><tr>
            <?php if ($role !== 'siswa'): ?><td><?= h($record['id_siswa']) ?></td><td><strong><?= h($record['nama_siswa']) ?></strong></td><td><?= h($record['nama_kelas']) ?></td><?php endif; ?>
            <td><?= h(date('d M Y', strtotime($record['tanggal']))) ?></td><td><?= h(substr($record['jam_absen'], 0, 5)) ?></td>
            <td><span class="status-badge <?= strtolower($record['keterangan_kehadiran']) === 'hadir' ? 'status-on' : 'status-off' ?>"><?= h(ucfirst($record['keterangan_kehadiran'])) ?></span></td>
        </tr><?php endforeach; ?>
        <?php if (!$records): ?><tr><td class="table-empty" colspan="<?= $role === 'siswa' ? 3 : 6 ?>">Belum ada catatan kehadiran pada rentang tanggal ini.</td></tr><?php endif; ?>
        </tbody>
    </table></div></div>
    <?php if (count($records) >= 500): ?><p class="hint">Hanya 500 catatan terbaru yang ditampilkan. Persempit rentang tanggal untuk melihat data lainnya.</p><?php endif; ?>
</section>

<section class="app-section">
    <div class="app-section-heading"><div><span class="section-kicker">ARSIP REKAP</span><h2>Riwayat rekap absensi</h2></div><span class="count-pill"><?= count($reportHistory) ?> tersimpan</span></div>
    <div class="table-panel"><div class="table-scroll"><table>
        <thead><tr><th>Disimpan</th><th>Rentang tanggal</th><th>Total catatan</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($reportHistory as $history): ?><tr>
            <td><?= h(date('d M Y H:i', strtotime($history['tgl_simpan']))) ?></td>
            <td><?= h(date('d M Y', strtotime($history['tanggal_mulai']))) ?> – <?= h(date('d M Y', strtotime($history['tanggal_sampai']))) ?></td>
            <td><?= h($history['total_catatan']) ?></td>
            <td><a class="text-button" href="rekap.php?riwayat=<?= h($history['id_rekap']) ?>">Lihat rekap</a></td>
        </tr><?php endforeach; ?>
        <?php if (!$reportHistory): ?><tr><td class="table-empty" colspan="4">Belum ada riwayat rekap yang disimpan.</td></tr><?php endif; ?>
        </tbody>
    </table></div></div>
</section>
<?php app_footer(); ?>
