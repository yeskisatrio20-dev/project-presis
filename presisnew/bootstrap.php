<?php

date_default_timezone_set('Asia/Jakarta');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/app/Core/Controller.php';
require_once __DIR__ . '/app/Core/Router.php';

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post_value(string $key, $default = '')
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_is_valid($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function generate_daily_attendance_qr_code(): string
{
    return str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
}

function current_daily_attendance_qr_code(PDO $pdo, $date, ?int $adminId = null): ?string
{
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $pdo->query('SELECT pg_advisory_xact_lock(314159265)');
        $dateObject = DateTime::createFromFormat('!Y-m-d', (string) $date);
        if (!$dateObject || $dateObject->format('Y-m-d') !== (string) $date) {
            throw new InvalidArgumentException('Tanggal QR absensi tidak valid.');
        }

        $weekdayNames = [
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'jumat',
            5 => 'sabtu',
            6 => 'minggu',
        ];
        $scheduleQuery = $pdo->prepare(
            'SELECT id_jadwal
             FROM public.jadwal_absensi
             WHERE status_aktif = TRUE AND lower(hari) = :day
             ORDER BY jam_mulai, id_jadwal
             LIMIT 1'
        );
        $scheduleQuery->execute(['day' => $weekdayNames[(int) $dateObject->format('N')]]);
        $scheduleId = $scheduleQuery->fetchColumn();
        if ($scheduleId === false || $scheduleId === null) {
            if ($ownsTransaction) {
                $pdo->commit();
            }

            return null;
        }

        $findCode = $pdo->prepare(
            'SELECT id_qr_code, kode_qr, id_admin, id_jadwal
             FROM public.qr_code
             WHERE tgl_dibuat::date = :attendance_date AND status_aktif = TRUE
             ORDER BY id_qr_code DESC
             LIMIT 1
             FOR UPDATE'
        );
        $findCode->execute(['attendance_date' => $date]);
        $existing = $findCode->fetch();

        if ($existing && is_string($existing['kode_qr']) && $existing['kode_qr'] !== '') {
            if ((int) $existing['id_jadwal'] !== (int) $scheduleId
                || ($existing['id_admin'] === null && $adminId !== null)) {
                $updateLink = $pdo->prepare(
                    'UPDATE public.qr_code
                     SET id_jadwal = :schedule_id,
                         id_admin = COALESCE(id_admin, :admin_id),
                         tgl_update = now()
                     WHERE id_qr_code = :id'
                );
                $updateLink->execute([
                    'schedule_id' => $scheduleId,
                    'admin_id' => $adminId,
                    'id' => $existing['id_qr_code'],
                ]);
            }
            if ($ownsTransaction) {
                $pdo->commit();
            }

            return (string) $existing['kode_qr'];
        }

        if ($adminId === null) {
            if ($ownsTransaction) {
                $pdo->commit();
            }

            return null;
        }

        $findDuplicate = $pdo->prepare(
            'SELECT 1 FROM public.qr_code WHERE kode_qr = :code LIMIT 1'
        );
        do {
            $code = generate_daily_attendance_qr_code();
            $findDuplicate->execute(['code' => $code]);
        } while ($findDuplicate->fetchColumn());

        if ($existing) {
            $saveCode = $pdo->prepare(
                'UPDATE public.qr_code
                 SET kode_qr = :code, id_jadwal = :schedule_id,
                     id_admin = COALESCE(id_admin, :admin_id), tgl_update = now()
                 WHERE id_qr_code = :id'
            );
            $saveCode->execute([
                'code' => $code,
                'schedule_id' => $scheduleId,
                'admin_id' => $adminId,
                'id' => $existing['id_qr_code'],
            ]);
        } else {
            $saveCode = $pdo->prepare(
                'INSERT INTO public.qr_code
                    (kode_qr, tgl_dibuat, status_qr, id_admin, id_jadwal)
                 VALUES (:code, :attendance_date, :status, :admin_id, :schedule_id)'
            );
            $saveCode->execute([
                'code' => $code,
                'attendance_date' => $date,
                'status' => 'aktif',
                'admin_id' => $adminId,
                'schedule_id' => $scheduleId,
            ]);
        }

        if ($ownsTransaction) {
            $pdo->commit();
        }

        return $code;
    } catch (Throwable $error) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
