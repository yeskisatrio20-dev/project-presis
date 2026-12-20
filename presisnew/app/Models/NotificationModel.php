<?php

final class NotificationModel
{
    private const READ_STATUSES = [
        'dibaca',
        'sudah dibaca',
        'sudah_dibaca',
        'sudah-dibaca',
        'read',
        'true',
        '1',
    ];

    public function __construct(private PDO $db)
    {
    }

    public function latestForUser(array $user, string $date): array
    {
        $recipientColumn = $this->recipientColumn($user['role'] ?? '');
        if ($recipientColumn === null) {
            return [];
        }

        $statement = $this->db->prepare(
            "SELECT id_notifiaksi, judul, pesan, status_baca, tgl_created
             FROM public.notifikasi
             WHERE {$recipientColumn} = :user_id
               AND tanggal = :notification_date
               AND status_aktif = TRUE
             ORDER BY tgl_created DESC, id_notifiaksi DESC
             LIMIT 5"
        );
        $statement->execute([
            'user_id' => (int) $user['id'],
            'notification_date' => $date,
        ]);

        return $statement->fetchAll();
    }

    public function markReadForStudent(int $notificationId, int $studentId, string $date): bool
    {
        if ($notificationId < 1 || $studentId < 1) {
            return false;
        }

        $statement = $this->db->prepare(
            "UPDATE public.notifikasi
             SET status_baca = 'Dibaca', tgl_update = now()
             WHERE id_notifiaksi = :notification_id
               AND id_siswa = :student_id
               AND tanggal = :notification_date
               AND status_aktif = TRUE"
        );
        $statement->execute([
            'notification_id' => $notificationId,
            'student_id' => $studentId,
            'notification_date' => $date,
        ]);

        return $statement->rowCount() === 1;
    }

    public function create(
        int $studentId,
        int $teacherId,
        string $title,
        string $message,
        string $date
    ): void {
        if (!$this->db->inTransaction()) {
            throw new LogicException('Notifikasi harus disimpan dalam transaksi.');
        }

        $this->synchronizeSequence();

        $statement = $this->db->prepare(
            "INSERT INTO public.notifikasi
                (id_siswa, id_guru, judul, pesan, tanggal, status_baca, status_aktif)
             VALUES
                (:student_id, :teacher_id, :title, :message, :notification_date, 'Belum dibaca', TRUE)"
        );
        $statement->execute([
            'student_id' => $studentId,
            'teacher_id' => $teacherId,
            'title' => $title,
            'message' => $message,
            'notification_date' => $date,
        ]);
    }

    public static function isReadStatus(string $status): bool
    {
        return in_array(strtolower(trim($status)), self::READ_STATUSES, true);
    }

    private function synchronizeSequence(): void
    {
        $this->db->exec('LOCK TABLE public.notifikasi IN EXCLUSIVE MODE');
        $sequenceState = $this->db->query(
            'SELECT last_value, is_called FROM public.notifiaksi_id_notifiaksi_seq'
        )->fetch();
        $maximumId = $this->db->query(
            'SELECT MAX(id_notifiaksi) FROM public.notifikasi'
        )->fetchColumn();

        if (!$sequenceState) {
            throw new RuntimeException('Sequence ID notifikasi tidak dapat dibaca.');
        }
        if ($maximumId === false || $maximumId === null) {
            return;
        }

        $maximumId = (int) $maximumId;
        $lastSequenceValue = (int) $sequenceState['last_value'];
        $sequenceWasCalled = in_array(
            $sequenceState['is_called'],
            [true, 1, '1', 't', 'true'],
            true
        );
        if ($maximumId > $lastSequenceValue
            || (!$sequenceWasCalled && $maximumId >= $lastSequenceValue)) {
            $resetSequence = $this->db->prepare(
                "SELECT setval('public.notifiaksi_id_notifiaksi_seq', :last_id, TRUE)"
            );
            $resetSequence->execute(['last_id' => $maximumId]);
        }
    }

    private function recipientColumn(string $role): ?string
    {
        return match ($role) {
            'siswa' => 'id_siswa',
            'guru' => 'id_guru',
            default => null,
        };
    }
}
