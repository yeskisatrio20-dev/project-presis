<?php

class SchoolController extends Controller
{
    public function qr(): void
    {
        $user = $this->requireUser(['admin']);
        $code = current_daily_attendance_qr_code($this->db, date('Y-m-d'), (int) $user['id']);
        $this->view('school/qr', ['dailyAttendanceCode' => $code, 'dateLabel' => date('d-m-Y')]);
    }
}
