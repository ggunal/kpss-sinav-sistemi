<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\View;

final class AdminController
{
    public function results(): void
    {
        Auth::requireAdmin();
        $rows = DB::pdo()->query('SELECT a.*, u.name, u.email, e.title FROM attempts a JOIN users u ON u.id = a.user_id JOIN exams e ON e.id = a.exam_id ORDER BY a.id DESC')->fetchAll();
        View::render('admin/results', compact('rows'));
    }
}
