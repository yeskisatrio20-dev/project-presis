<?php

class AccountModel
{
    public function __construct(private PDO $db)
    {
    }

    public function findForLogin(string $role, string $identifier): ?array
    {
        if ($role === 'admin') {
            $statement = $this->db->prepare(
                'SELECT id_admin AS id, nama_admin AS nama, username, password
                 FROM public.admin
                 WHERE username = :identifier AND status_aktif = TRUE
                 LIMIT 1'
            );
            $statement->execute(['identifier' => $identifier]);
        } elseif ($role === 'guru' && ctype_digit($identifier)) {
            $statement = $this->db->prepare(
                'SELECT id_guru AS id, nama_guru AS nama, password
                 FROM public.guru
                 WHERE id_guru = :identifier AND status_aktif = TRUE
                 LIMIT 1'
            );
            $statement->execute(['identifier' => (int) $identifier]);
        } elseif ($role === 'siswa' && ctype_digit($identifier)) {
            $statement = $this->db->prepare(
                'SELECT id_siswa AS id, nama_siswa AS nama, password
                 FROM public.siswa
                 WHERE id_siswa = :identifier AND status_aktif = TRUE
                 LIMIT 1'
            );
            $statement->execute(['identifier' => (int) $identifier]);
        } else {
            return null;
        }

        $account = $statement->fetch();
        return $account ?: null;
    }

    public function upgradeLegacyPassword(string $role, int $id, string $password): void
    {
        $table = ['admin' => 'admin', 'guru' => 'guru', 'siswa' => 'siswa'][$role];
        $idColumn = ['admin' => 'id_admin', 'guru' => 'id_guru', 'siswa' => 'id_siswa'][$role];
        $statement = $this->db->prepare(
            "UPDATE public.{$table} SET password = :password WHERE {$idColumn} = :id"
        );
        $statement->execute([
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $id,
        ]);
    }

    public function updatePassword(string $role, int $id, string $password): bool
    {
        $table = ['admin' => 'admin', 'guru' => 'guru', 'siswa' => 'siswa'][$role];
        $idColumn = ['admin' => 'id_admin', 'guru' => 'id_guru', 'siswa' => 'id_siswa'][$role];
        $statement = $this->db->prepare(
            "UPDATE public.{$table}
             SET password = :password
             WHERE {$idColumn} = :id AND status_aktif = TRUE
             RETURNING {$idColumn}"
        );
        $statement->execute([
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $id,
        ]);
        return (bool) $statement->fetchColumn();
    }

    public function activeClasses(): array
    {
        return $this->db->query(
            'SELECT id_kelas, nama_kelas, tingkat, jurusan
             FROM public.kelas
             WHERE status_aktif = TRUE
             ORDER BY tingkat, nama_kelas'
        )->fetchAll();
    }

    public function create(array $data): string|int
    {
        $role = $data['role'];
        $password = password_hash($data['password'], PASSWORD_DEFAULT);

        if ($role === 'admin') {
            $statement = $this->db->prepare(
                'INSERT INTO public.admin (nama_admin, username, password)
                 VALUES (:name, :username, :password)
                 RETURNING id_admin'
            );
            $statement->execute([
                'name' => $data['name'],
                'username' => $data['username'],
                'password' => $password,
            ]);
            return $data['username'];
        }

        if ($role === 'guru') {
            $statement = $this->db->prepare(
                'INSERT INTO public.guru (nama_guru, jenis_kelamin, no_hp, status_guru, password)
                 VALUES (:name, :gender, :phone, :teacher_status, :password)
                 RETURNING id_guru'
            );
            $statement->execute([
                'name' => $data['name'],
                'gender' => $data['gender'],
                'phone' => $data['phone'],
                'teacher_status' => $data['teacher_status'],
                'password' => $password,
            ]);
            return (int) $statement->fetchColumn();
        }

        $statement = $this->db->prepare(
            'INSERT INTO public.siswa (nama_siswa, jenis_kelamin, id_kelas, password)
             VALUES (:name, :gender, :class_id, :password)
             RETURNING id_siswa'
        );
        $statement->execute([
            'name' => $data['name'],
            'gender' => $data['gender'],
            'class_id' => $data['class_id'],
            'password' => $password,
        ]);
        return (int) $statement->fetchColumn();
    }
}
