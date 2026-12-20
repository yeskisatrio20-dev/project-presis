<?php

abstract class Controller
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    protected function view(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require dirname(__DIR__) . '/Views/' . $view . '.php';
    }

    protected function redirect(string $location): never
    {
        header('Location: ' . $location);
        exit;
    }

    protected function requireUser(array $roles = []): array
    {
        $user = $_SESSION['user'] ?? null;
        if (!is_array($user) || !isset($user['id'], $user['nama'], $user['role'])) {
            $this->redirect('login.php');
        }
        if ($roles && !in_array($user['role'], $roles, true)) {
            $this->redirect('dashboard.php');
        }

        return $user;
    }
}
