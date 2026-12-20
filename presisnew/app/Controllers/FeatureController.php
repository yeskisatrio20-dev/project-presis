<?php

class FeatureController extends Controller
{
    public function attendance(): void
    {
        $this->requireUser();
        $pdo = $this->db;
        require dirname(__DIR__) . '/Views/legacy/absensi.php';
    }

    public function manageData(): void
    {
        $this->requireUser(['admin']);
        $pdo = $this->db;
        require dirname(__DIR__) . '/Views/legacy/kelola-data.php';
    }

    public function report(): void
    {
        $this->requireUser();
        $pdo = $this->db;
        require dirname(__DIR__) . '/Views/legacy/rekap.php';
    }
}
