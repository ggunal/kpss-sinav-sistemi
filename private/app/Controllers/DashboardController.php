<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\View;

final class DashboardController
{
    public function index(): void
    {
        $user = Auth::requireLogin();
        $exams = DB::pdo()->query('SELECT e.*, COALESCE(SUM(es.question_count), 0) AS question_total FROM exams e LEFT JOIN exam_subjects es ON es.exam_id = e.id WHERE e.status = "published" GROUP BY e.id ORDER BY e.id')->fetchAll();
        $attempts = [];
        if ($user['role'] === 'student') {
            $stmt = DB::pdo()->prepare('SELECT a.*, e.title FROM attempts a JOIN exams e ON e.id = a.exam_id WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 8');
            $stmt->execute([$user['id']]);
            $attempts = $stmt->fetchAll();
        }
        View::render('dashboard/index', compact('exams', 'attempts'));
    }
}
