<?php


require_app_user();
$user = $_SESSION['user'];
$role = $user['role'];
if ($role === 'admin') {
    header('Location: dashboard.php');
    exit;
}

$notificationModel = new NotificationModel($pdo);
$errors = [];
$success = null;
$notificationWarning = null;
$statuses = $pdo->query(
    'SELECT id_status, keterangan_kehadiran
     FROM public.status_kehadiran WHERE status_aktif = TRUE ORDER BY id_status'
)->fetchAll();

$today = date('Y-m-d');
$date = $role === 'guru'
    ? (string) ($_GET['tanggal'] ?? post_value('tanggal', $today))
    : $today;
$dateObject = DateTime::createFromFormat('!Y-m-d', $date);
if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
    $date = $today;
    $dateObject = DateTime::createFromFormat('!Y-m-d', $today);
    $errors[] = 'Tanggal yang dipilih tidak valid.';
}
$weekdayNames = [
    1 => 'senin',
    2 => 'selasa',
    3 => 'rabu',
    4 => 'kamis',
    5 => 'jumat',
    6 => 'sabtu',
    7 => 'minggu',
];
$weekday = $weekdayNames[(int) $dateObject->format('N')] ?? null;
$scheduleQuery = $pdo->prepare(
    'SELECT id_jadwal, jam_mulai, jam_selesai
     FROM public.jadwal_absensi
     WHERE status_aktif = TRUE AND lower(hari) = :day
     ORDER BY jam_mulai'
);
$scheduleQuery->execute(['day' => $weekday]);
$daySchedules = $scheduleQuery->fetchAll();
$scheduleById = [];
foreach ($daySchedules as $schedule) {
    $scheduleById[(int) $schedule['id_jadwal']] = $schedule;
}

if ($role === 'guru' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid(post_value('csrf_token', null))) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    }

    $submittedDate = post_value('tanggal');
    $submittedDateObject = DateTime::createFromFormat('!Y-m-d', $submittedDate);
    if (!$submittedDateObject || $submittedDateObject->format('Y-m-d') !== $submittedDate) {
        $errors[] = 'Tanggal presensi tidak valid.';
    } else {
        $date = $submittedDate;
        $dateObject = $submittedDateObject;
        $weekday = $weekdayNames[(int) $dateObject->format('N')] ?? null;
        $scheduleQuery->execute(['day' => $weekday]);
        $daySchedules = $scheduleQuery->fetchAll();
        $scheduleById = [];
        foreach ($daySchedules as $schedule) {
            $scheduleById[(int) $schedule['id_jadwal']] = $schedule;
        }
    }

    $submittedAttendance = $_POST['attendance'] ?? null;
    if (!is_array($submittedAttendance)) {
        $errors[] = 'Pilih setidaknya satu status kehadiran.';
    }

    if (!$errors) {
        $teacherStudentsQuery = $pdo->prepare(
            'SELECT s.id_siswa
             FROM public.siswa s
             JOIN public.kelas k ON k.id_kelas = s.id_kelas
             WHERE k.id_guru = :teacher_id AND k.status_aktif = TRUE AND s.status_aktif = TRUE'
        );
        $teacherStudentsQuery->execute(['teacher_id' => $user['id']]);
        $managedStudentIds = array_map('intval', $teacherStudentsQuery->fetchAll(PDO::FETCH_COLUMN));
        $allowedStatuses = array_map('intval', array_column($statuses, 'id_status'));
        $records = [];

        foreach ($submittedAttendance as $studentId => $statusId) {
            $studentId = filter_var((string) $studentId, FILTER_VALIDATE_INT);
            $statusId = filter_var(is_scalar($statusId) ? (string) $statusId : '', FILTER_VALIDATE_INT);
            if ($statusId === 0) {
                continue;
            }
            if (!$studentId || !in_array((int) $studentId, $managedStudentIds, true)
                || !$statusId || !in_array((int) $statusId, $allowedStatuses, true)) {
                $errors[] = 'Data siswa atau status kehadiran tidak valid.';
                break;
            }
            $records[(int) $studentId] = (int) $statusId;
        }

        if (!$records && !$errors) {
            $errors[] = 'Pilih status untuk setidaknya satu siswa.';
        }

        if (!$errors) {
            $pdo->beginTransaction();
            try {
                $findExisting = $pdo->prepare(
                    'SELECT id_absensi, id_status FROM public.absensi
                     WHERE id_siswa = :student_id AND tanggal = :attendance_date
                       AND status_aktif = TRUE
                     ORDER BY id_absensi LIMIT 1 FOR UPDATE'
                );
                $updateAttendance = $pdo->prepare(
                    'UPDATE public.absensi
                     SET id_status = :status_id, tgl_update = now()
                     WHERE id_absensi = :attendance_id'
                );
                $insertAttendance = $pdo->prepare(
                    'INSERT INTO public.absensi
                        (id_siswa, id_jadwal, id_status, tanggal, jam_absen)
                     VALUES (:student_id, :schedule_id, :status_id, :attendance_date, CURRENT_TIME)'
                );
                $statusLabels = array_column($statuses, 'keterangan_kehadiran', 'id_status');
                $saved = 0;

                foreach ($records as $studentId => $statusId) {
                    $findExisting->execute([
                        'student_id' => $studentId,
                        'attendance_date' => $date,
                    ]);
                    $existingAttendance = $findExisting->fetch();
                    if ($existingAttendance) {
                        $updateAttendance->execute([
                            'status_id' => $statusId,
                            'attendance_id' => $existingAttendance['id_absensi'],
                        ]);
                    } else {
                        if (!$daySchedules) {
                            throw new RuntimeException('Belum ada jadwal aktif untuk hari ' . ucfirst($weekday) . '; siswa tanpa catatan belum dapat diberi presensi.');
                        }
                        $insertAttendance->execute([
                            'student_id' => $studentId,
                            'schedule_id' => $daySchedules[0]['id_jadwal'],
                            'status_id' => $statusId,
                            'attendance_date' => $date,
                        ]);
                    }
                    if (!$existingAttendance || (int) $existingAttendance['id_status'] !== $statusId) {
                        $notificationModel->create(
                            $studentId,
                            (int) $user['id'],
                            'Status absensi diperbarui',
                            'Status kehadiran Anda diperbarui menjadi '
                                . ucfirst((string) $statusLabels[$statusId])
                                . ' untuk tanggal ' . date('d-m-Y', strtotime($date)) . '.',
                            $date
                        );
                    }
                    $saved++;
                }

                $pdo->commit();
                $success = $saved . ' catatan kehadiran berhasil disimpan.';
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($error instanceof RuntimeException) {
                    $errors[] = $error->getMessage();
                } else {
                    throw $error;
                }
            }
        }
    }
} elseif ($role === 'siswa' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid(post_value('csrf_token', null))) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    }
    $submittedAttendanceCode = trim(post_value('attendance_qr'));
    if (!$errors && !preg_match('/^\d{10}$/', $submittedAttendanceCode)) {
        $errors[] = 'Pindai QR absensi hari ini atau masukkan kode 10 digit yang tampil di admin.';
    }
    if (!$errors && !$daySchedules) {
        $errors[] = 'Belum ada jadwal presensi aktif untuk hari ' . ucfirst($weekday) . '.';
    }

    if (!$errors) {
        $now = date('H:i:s');
        $currentSchedule = null;
        foreach ($daySchedules as $schedule) {
            if ($now >= $schedule['jam_mulai'] && $now <= $schedule['jam_selesai']) {
                $currentSchedule = $schedule;
                break;
            }
        }
        if (!$currentSchedule) {
            $hours = array_map(static function ($schedule) {
                return substr($schedule['jam_mulai'], 0, 5) . '–' . substr($schedule['jam_selesai'], 0, 5);
            }, $daySchedules);
            $errors[] = 'Presensi hanya dapat dikirim pada jam ' . implode(', ', $hours) . '.';
        }
    }

    if (!$errors) {
        $presentStatus = null;
        foreach ($statuses as $status) {
            if (strtolower(trim($status['keterangan_kehadiran'])) === 'hadir') {
                $presentStatus = (int) $status['id_status'];
                break;
            }
        }
        if ($presentStatus === null) {
            $errors[] = 'Status kehadiran "hadir" belum disiapkan. Hubungi admin sekolah.';
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->query('SELECT pg_advisory_xact_lock(314159265)');
                $dailyAttendanceCode = current_daily_attendance_qr_code($pdo, $today);
                if ($dailyAttendanceCode === null) {
                    $pdo->rollBack();
                    $errors[] = 'QR absensi belum dibuat admin atau belum ada jadwal aktif hari ini.';
                } elseif (!hash_equals($dailyAttendanceCode, $submittedAttendanceCode)) {
                    $pdo->rollBack();
                    $errors[] = 'Kode QR tidak sesuai atau tidak berlaku. Gunakan QR hari ini yang ditampilkan admin.';
                } else {
                    $lock = $pdo->prepare('SELECT pg_advisory_xact_lock(:student_id, hashtext(:attendance_date))');
                    $lock->execute(['student_id' => $user['id'], 'attendance_date' => $today]);
                    $existing = $pdo->prepare(
                        'SELECT 1 FROM public.absensi
                         WHERE id_siswa = :student_id AND tanggal = :attendance_date
                           AND status_aktif = TRUE LIMIT 1'
                    );
                    $existing->execute(['student_id' => $user['id'], 'attendance_date' => $today]);
                    if ($existing->fetchColumn()) {
                        $pdo->rollBack();
                        $errors[] = 'Presensi Anda hari ini sudah tercatat.';
                    } else {
                        $insert = $pdo->prepare(
                            'INSERT INTO public.absensi
                                (id_siswa, id_jadwal, id_status, tanggal, jam_absen)
                             VALUES (:student_id, :schedule_id, :status_id, CURRENT_DATE, CURRENT_TIME)'
                        );
                        $insert->execute([
                            'student_id' => $user['id'],
                            'schedule_id' => $currentSchedule['id_jadwal'],
                            'status_id' => $presentStatus,
                        ]);
                        $teacherQuery = $pdo->prepare(
                            'SELECT k.id_guru
                             FROM public.siswa s
                             JOIN public.kelas k ON k.id_kelas = s.id_kelas
                             WHERE s.id_siswa = :student_id AND k.status_aktif = TRUE
                             ORDER BY k.id_kelas
                             LIMIT 1'
                        );
                        $teacherQuery->execute(['student_id' => $user['id']]);
                        $teacherId = $teacherQuery->fetchColumn();
                        if ($teacherId === false || $teacherId === null) {
                            $notificationWarning = 'Absensi tersimpan, tetapi notifikasi tidak dibuat karena kelas Anda belum memiliki guru.';
                        } else {
                            $notificationModel->create(
                                (int) $user['id'],
                                (int) $teacherId,
                                'Absensi siswa tercatat',
                                'Absensi ' . $user['nama'] . ' berhasil dicatat pada '
                                    . date('d-m-Y') . ' pukul ' . date('H:i') . '.',
                                $today
                            );
                        }
                        $pdo->commit();
                        $success = 'Presensi berhasil dicatat pada pukul ' . date('H:i') . '. QR yang sama tetap dapat digunakan siswa lain hari ini.';
                    }
                }
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }
        }
    }
}

if ($role === 'guru') {
    $rosterQuery = $pdo->prepare(
        'SELECT s.id_siswa, s.nama_siswa, k.nama_kelas,
                a.id_absensi, a.jam_absen, sk.keterangan_kehadiran, a.id_status
         FROM public.siswa s
         JOIN public.kelas k ON k.id_kelas = s.id_kelas
         LEFT JOIN public.absensi a
           ON a.id_siswa = s.id_siswa AND a.tanggal = :attendance_date AND a.status_aktif = TRUE
         LEFT JOIN public.status_kehadiran sk ON sk.id_status = a.id_status
         WHERE k.id_guru = :teacher_id AND k.status_aktif = TRUE AND s.status_aktif = TRUE
         ORDER BY k.nama_kelas, s.nama_siswa'
    );
    $rosterQuery->execute(['attendance_date' => $date, 'teacher_id' => $user['id']]);
    $roster = $rosterQuery->fetchAll();
} else {
    $historyQuery = $pdo->prepare(
        'SELECT a.tanggal, a.jam_absen, sk.keterangan_kehadiran, j.hari,
                j.jam_mulai, j.jam_selesai
         FROM public.absensi a
         JOIN public.status_kehadiran sk ON sk.id_status = a.id_status
         JOIN public.jadwal_absensi j ON j.id_jadwal = a.id_jadwal
         WHERE a.id_siswa = :student_id AND a.status_aktif = TRUE
         ORDER BY a.tanggal DESC, a.jam_absen DESC LIMIT 20'
    );
    $historyQuery->execute(['student_id' => $user['id']]);
    $history = $historyQuery->fetchAll();
    $todayRecordQuery = $pdo->prepare(
        'SELECT sk.keterangan_kehadiran, a.jam_absen
         FROM public.absensi a JOIN public.status_kehadiran sk ON sk.id_status = a.id_status
         WHERE a.id_siswa = :student_id AND a.tanggal = CURRENT_DATE AND a.status_aktif = TRUE
         LIMIT 1'
    );
    $todayRecordQuery->execute(['student_id' => $user['id']]);
    $todayRecord = $todayRecordQuery->fetch();
}

app_header($role === 'siswa' ? 'Absensi saya' : 'Validasi absensi', 'absensi');
?>
<section class="page-heading">
    <div><span class="section-kicker"><?= $role === 'siswa' ? 'PRESENSI HARIAN' : 'KELAS BINAAN' ?></span>
        <h1><?= $role === 'siswa' ? 'Absensi saya' : 'Validasi kehadiran' ?></h1>
        <p><?= $role === 'siswa' ? 'Catat kehadiran dan lihat riwayat presensi Anda.' : 'Periksa status presensi dan kelola kehadiran siswa di kelas Anda.' ?></p>
    </div><span class="page-icon pink">✓</span>
</section>
<?php foreach ($errors as $error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endforeach; ?>
<?php if ($success): ?><div class="success-box" role="status"><?= h($success) ?></div><?php endif; ?>
<?php if ($notificationWarning): ?><div class="alert" role="alert"><?= h($notificationWarning) ?></div><?php endif; ?>

<?php if ($role === 'siswa'): ?>
    <section class="student-attendance-panel">
        <div><span class="section-kicker">HARI INI · <?= h(ucfirst($weekday)) ?></span><h2><?= h(date('d F Y')) ?></h2>
        <?php if ($todayRecord): ?>
            <p>Presensi sudah tercatat sebagai <strong><?= h($todayRecord['keterangan_kehadiran']) ?></strong> pukul <?= h(substr($todayRecord['jam_absen'], 0, 5)) ?>.</p>
        <?php else: ?>
            <p>Jadwal hari ini: <?= $daySchedules ? h(substr($daySchedules[0]['jam_mulai'], 0, 5) . '–' . substr($daySchedules[0]['jam_selesai'], 0, 5)) : 'Belum tersedia' ?>.</p>
        <?php endif; ?></div>
        <?php if (!$todayRecord): ?>
            <p class="hint">Pindai QR dengan kamera, pilih screenshot QR, atau masukkan kodenya secara manual.</p>
            <form id="student-attendance-form" method="post" action="absensi.php">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <div class="attendance-scan-tools">
                    <div class="attendance-camera">
                        <div class="attendance-scan-controls">
                            <button class="button-secondary" id="attendance-camera-toggle" type="button">Gunakan kamera</button>
                            <button class="button-secondary" id="attendance-image-select" type="button">Upload screenshot QR</button>
                            <input id="attendance-qr-image" type="file" accept="image/*" hidden>
                        </div>
                        <video id="attendance-qr-video" playsinline muted hidden></video>
                        <p class="hint" id="attendance-scan-status" role="status" aria-live="polite">
                            Screenshot diproses langsung di perangkat Anda.
                        </p>
                    </div>
                    <div class="attendance-code-entry">
                        <label for="attendance-qr-code">Kode QR absensi hari ini</label>
                        <input id="attendance-qr-code" name="attendance_qr" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" autocomplete="one-time-code" required>
                        <button class="button-primary" type="submit" <?= !$daySchedules ? 'disabled' : '' ?>>Presensi sekarang</button>
                    </div>
                </div>
            </form>
            <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
            <script>
                (() => {
                    const cameraButton = document.getElementById('attendance-camera-toggle');
                    const imageButton = document.getElementById('attendance-image-select');
                    const imageInput = document.getElementById('attendance-qr-image');
                    const video = document.getElementById('attendance-qr-video');
                    const codeInput = document.getElementById('attendance-qr-code');
                    const status = document.getElementById('attendance-scan-status');
                    const canvas = document.createElement('canvas');
                    const canvasContext = canvas.getContext('2d', { willReadFrequently: true });
                    let detector = null;
                    let cameraStream = null;
                    let scanning = false;

                    const setStatus = (message) => {
                        status.textContent = message;
                    };

                    const stopCamera = (message) => {
                        scanning = false;
                        if (cameraStream) {
                            cameraStream.getTracks().forEach((track) => track.stop());
                            cameraStream = null;
                        }
                        video.pause();
                        video.srcObject = null;
                        video.hidden = true;
                        cameraButton.textContent = 'Gunakan kamera';
                        if (message) {
                            setStatus(message);
                        }
                    };

                    const useDetectedCode = (value, source) => {
                        if (!/^\d{10}$/.test(value)) {
                            setStatus('QR terbaca, tetapi bukan kode absensi 10 digit.');
                            return false;
                        }
                        codeInput.value = value;
                        stopCamera();
                        setStatus('Kode QR berhasil dibaca dari ' + source + '. Tekan “Presensi sekarang” untuk mengirim.');
                        return true;
                    };

                    const scannerAvailable = () => {
                        if (!detector && typeof window.BarcodeDetector === 'function') {
                            try {
                                detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                            } catch (error) {
                                detector = null;
                            }
                        }
                        return Boolean(detector) || typeof window.jsQR === 'function';
                    };

                    const readQrValues = async (source, width, height) => {
                        if (detector) {
                            try {
                                const results = await detector.detect(source);
                                const values = results.map((result) => result.rawValue).filter(Boolean);
                                if (values.length || typeof window.jsQR !== 'function') {
                                    return values;
                                }
                            } catch (error) {
                                if (typeof window.jsQR !== 'function') {
                                    throw error;
                                }
                            }
                        }
                        if (typeof window.jsQR !== 'function' || !canvasContext) {
                            throw new Error('QR decoder is unavailable.');
                        }
                        const scale = Math.min(1, 1280 / Math.max(width, height));
                        canvas.width = Math.max(1, Math.round(width * scale));
                        canvas.height = Math.max(1, Math.round(height * scale));
                        canvasContext.drawImage(source, 0, 0, canvas.width, canvas.height);
                        const pixels = canvasContext.getImageData(0, 0, canvas.width, canvas.height);
                        const result = window.jsQR(pixels.data, canvas.width, canvas.height, {
                            inversionAttempts: 'attemptBoth'
                        });
                        return result ? [result.data] : [];
                    };

                    const scanFrame = async () => {
                        if (!scanning) {
                            return;
                        }
                        try {
                            if (video.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) {
                                const values = await readQrValues(video, video.videoWidth, video.videoHeight);
                                const qr = values.find((value) => /^\d{10}$/.test(value));
                                if (qr && useDetectedCode(qr, 'kamera')) {
                                    return;
                                }
                                if (values.length) {
                                    setStatus('QR terdeteksi, tetapi bukan kode absensi 10 digit. Arahkan kamera ke QR absensi.');
                                }
                            }
                        } catch (error) {
                            stopCamera('Gagal membaca QR dari kamera. Coba lagi atau upload screenshot QR.');
                            return;
                        }
                        if (scanning) {
                            window.setTimeout(scanFrame, 250);
                        }
                    };

                    cameraButton.addEventListener('click', async () => {
                        if (scanning) {
                            stopCamera('Pemindaian kamera dihentikan.');
                            return;
                        }
                        if (!scannerAvailable()) {
                            setStatus('Pemindai QR tidak tersedia. Coba muat ulang halaman atau masukkan kode secara manual.');
                            return;
                        }
                        if (!window.isSecureContext) {
                            setStatus('Kamera hanya dapat digunakan melalui localhost atau situs HTTPS. Upload screenshot QR sebagai alternatif.');
                            return;
                        }
                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                            setStatus('Akses kamera tidak tersedia. Upload screenshot QR atau masukkan kode manual.');
                            return;
                        }
                        try {
                            cameraStream = await navigator.mediaDevices.getUserMedia({
                                audio: false,
                                video: { facingMode: { ideal: 'environment' } }
                            });
                            video.srcObject = cameraStream;
                            video.hidden = false;
                            await video.play();
                            scanning = true;
                            cameraButton.textContent = 'Hentikan kamera';
                            setStatus('Arahkan kamera ke QR absensi.');
                            scanFrame();
                        } catch (error) {
                            let message = 'Kamera tidak dapat dibuka. Periksa izin kamera atau upload screenshot QR.';
                            if (error.name === 'NotAllowedError') {
                                message = 'Izin kamera ditolak. Izinkan kamera untuk situs ini, lalu coba lagi.';
                            } else if (error.name === 'NotFoundError') {
                                message = 'Kamera tidak ditemukan. Upload screenshot QR sebagai alternatif.';
                            } else if (error.name === 'NotReadableError') {
                                message = 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut atau upload screenshot QR.';
                            }
                            stopCamera(message);
                        }
                    });

                    imageButton.addEventListener('click', () => imageInput.click());
                    imageInput.addEventListener('change', async () => {
                        const image = imageInput.files && imageInput.files[0];
                        imageInput.value = '';
                        if (!image) {
                            return;
                        }
                        if (!image.type.startsWith('image/')) {
                            setStatus('Pilih file gambar berisi screenshot QR.');
                            return;
                        }
                        if (image.size > 10 * 1024 * 1024) {
                            setStatus('Ukuran gambar maksimal 10 MB.');
                            return;
                        }
                        if (!scannerAvailable()) {
                            setStatus('Pemindai QR tidak tersedia. Coba muat ulang halaman atau masukkan kode secara manual.');
                            return;
                        }

                        let bitmap;
                        try {
                            bitmap = await createImageBitmap(image);
                            const values = await readQrValues(bitmap, bitmap.width, bitmap.height);
                            const qr = values.find((value) => /^\d{10}$/.test(value));
                            if (qr) {
                                useDetectedCode(qr, 'gambar');
                            } else {
                                setStatus('QR absensi tidak ditemukan pada gambar. Pilih screenshot yang lebih jelas.');
                            }
                        } catch (error) {
                            setStatus('Gambar tidak dapat dibaca. Coba screenshot QR lain atau masukkan kode manual.');
                        } finally {
                            if (bitmap) {
                                bitmap.close();
                            }
                        }
                    });

                    if (!scannerAvailable()) {
                        setStatus('Pemindai QR tidak tersedia. Muat ulang halaman atau masukkan kode 10 digit secara manual.');
                    }
                    window.addEventListener('pagehide', () => stopCamera());
                })();
            </script>
        <?php endif; ?>
    </section>
    <section class="app-section">
        <div class="app-section-heading"><div><span class="section-kicker">RIWAYAT PRIBADI</span><h2>Presensi terakhir</h2></div></div>
        <div class="table-panel"><div class="table-scroll"><table>
            <thead><tr><th>Tanggal</th><th>Hari</th><th>Jam</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($history as $record): ?><tr>
                <td><?= h(date('d M Y', strtotime($record['tanggal']))) ?></td><td><?= h(ucfirst($record['hari'])) ?></td>
                <td><?= h(substr($record['jam_absen'], 0, 5)) ?></td><td><span class="status-badge status-on"><?= h($record['keterangan_kehadiran']) ?></span></td>
            </tr><?php endforeach; ?>
            <?php if (!$history): ?><tr><td colspan="4" class="table-empty">Belum ada riwayat kehadiran.</td></tr><?php endif; ?></tbody>
        </table></div></div>
    </section>
<?php else: ?>
    <section class="app-section">
        <div class="app-section-heading">
            <div><span class="section-kicker">DAFTAR PRESENSI</span><h2>Siswa SMA</h2></div>
            <form class="filter-form" method="get" action="absensi.php">
                <label>Tanggal<input type="date" name="tanggal" value="<?= h($date) ?>" required></label>
                <button class="button-secondary" type="submit">Tampilkan</button>
            </form>
        </div>
        <form method="post" action="absensi.php" class="table-panel">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="tanggal" value="<?= h($date) ?>">
            <div class="table-scroll"><table>
                <thead><tr><th>ID</th><th>Nama siswa</th><th>Kelas</th><th>Jam</th><th>Status saat ini</th><th>Ubah / verifikasi</th></tr></thead>
                <tbody><?php foreach ($roster as $student): ?><tr>
                    <td><?= h($student['id_siswa']) ?></td><td><strong><?= h($student['nama_siswa']) ?></strong></td><td><?= h($student['nama_kelas']) ?></td>
                    <td><?= $student['jam_absen'] ? h(substr($student['jam_absen'], 0, 5)) : '—' ?></td>
                    <td><?= $student['keterangan_kehadiran'] ? '<span class="status-badge status-on">' . h($student['keterangan_kehadiran']) . '</span>' : '<span class="status-badge status-off">Belum diinput</span>' ?></td>
                    <td><select class="status-select" name="attendance[<?= h($student['id_siswa']) ?>]">
                        <option value="0">Tidak diubah</option>
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?= h($status['id_status']) ?>" <?= (int) $student['id_status'] === (int) $status['id_status'] ? 'selected' : '' ?>><?= h(ucfirst($status['keterangan_kehadiran'])) ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr><?php endforeach; ?></tbody>
            </table></div>
            <div class="table-actions"><span class="hint">Perubahan hanya berlaku untuk siswa di kelas binaan Anda.</span><button class="button-primary" type="submit">Simpan perubahan</button></div>
        </form>
    </section>
<?php endif; ?>

<?php app_footer(); ?>
