<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\View;

final class QuestionController
{
    public function solution(string $id): void
    {
        Auth::requireLogin();
        $stmt = DB::pdo()->prepare('SELECT q.*, s.name AS subject, t.name AS topic FROM questions q JOIN subjects s ON s.id = q.subject_id JOIN topics t ON t.id = q.topic_id WHERE q.id = ?');
        $stmt->execute([(int) $id]);
        $question = $stmt->fetch();
        if (!$question) {
            http_response_code(404);
            exit('Soru bulunamadı.');
        }
        $options = DB::pdo()->prepare('SELECT * FROM options WHERE question_id = ? ORDER BY sort_order');
        $options->execute([$question['id']]);
        View::render('exams/solution', ['question' => $question, 'options' => $options->fetchAll()]);
    }
}
