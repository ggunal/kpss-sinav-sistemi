<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\DB;
use App\Core\View;
use DateTimeImmutable;

final class ExamController
{
    public function start(string $id): void
    {
        $user = Auth::requireLogin();
        $pdo = DB::pdo();
        $stmt = $pdo->prepare('SELECT * FROM exams WHERE id = ? AND status = "published"');
        $stmt->execute([(int) $id]);
        $exam = $stmt->fetch();
        if (!$exam) {
            http_response_code(404);
            exit('Sınav bulunamadı.');
        }

        $now = new DateTimeImmutable();
        $expires = $now->modify('+' . (int) $exam['duration_minutes'] . ' minutes');
        $attemptStmt = $pdo->prepare('INSERT INTO attempts (user_id, exam_id, started_at, expires_at, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)');
        $attemptStmt->execute([$user['id'], $exam['id'], $now->format('Y-m-d H:i:s'), $expires->format('Y-m-d H:i:s'), $_SERVER['REMOTE_ADDR'] ?? null, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
        $attemptId = (int) $pdo->lastInsertId();

        $sort = 1;
        $insert = $pdo->prepare('INSERT INTO exam_questions (exam_id, attempt_id, question_id, sort_order) VALUES (?, ?, ?, ?)');

        if (!empty($exam['official_exam_code'])) {
            $q = $pdo->prepare('SELECT question_id AS id FROM exam_questions WHERE exam_id = ? AND attempt_id IS NULL ORDER BY RAND()');
            $q->execute([$exam['id']]);
            foreach ($q->fetchAll() as $row) {
                $insert->execute([$exam['id'], $attemptId, $row['id'], $sort++]);
            }
        } elseif (!empty($exam['pool_code']) && !empty($exam['set_no'])) {
            $first = (((int) $exam['set_no'] - 1) * 20) + 1;
            $last = $first + 19;
            $q = $pdo->prepare('SELECT id FROM questions WHERE pool_code = ? AND pool_order BETWEEN ? AND ? AND status = "active" ORDER BY RAND()');
            $q->execute([$exam['pool_code'], $first, $last]);
            foreach ($q->fetchAll() as $row) {
                $insert->execute([$exam['id'], $attemptId, $row['id'], $sort++]);
            }
        } else {
            $parts = $pdo->prepare('SELECT * FROM exam_subjects WHERE exam_id = ?');
            $parts->execute([$exam['id']]);
            foreach ($parts->fetchAll() as $part) {
                $q = $pdo->prepare('SELECT id FROM questions WHERE subject_id = ? AND status = "active" ORDER BY RAND() LIMIT ' . (int) $part['question_count']);
                $q->execute([$part['subject_id']]);
                foreach ($q->fetchAll() as $row) {
                    $insert->execute([$exam['id'], $attemptId, $row['id'], $sort++]);
                }
            }
        }

        header('Location: /attempts/' . $attemptId);
    }

    public function show(string $id): void
    {
        $user = Auth::requireLogin();
        [$attempt, $exam] = $this->loadOwnedAttempt((int) $id, (int) $user['id']);
        if ($attempt['status'] !== 'started') {
            header('Location: /attempts/' . $attempt['id'] . '/result');
            return;
        }
        if (strtotime($attempt['expires_at']) <= time()) {
            $this->finishAttempt((int) $attempt['id'], true);
            header('Location: /attempts/' . $attempt['id'] . '/result');
            return;
        }
        $questions = $this->attemptQuestions((int) $attempt['id']);
        View::render('exams/show', compact('attempt', 'exam', 'questions'));
    }

    public function save(string $id): void
    {
        $user = Auth::requireLogin();
        [$attempt] = $this->loadOwnedAttempt((int) $id, (int) $user['id']);
        if ($attempt['status'] === 'started') {
            $this->saveAnswers((int) $id);
        }
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
    }

    public function finish(string $id): void
    {
        $user = Auth::requireLogin();
        Csrf::check();
        [$attempt] = $this->loadOwnedAttempt((int) $id, (int) $user['id']);
        if ($attempt['status'] === 'started') {
            $this->saveAnswers((int) $id);
            $this->finishAttempt((int) $id, false);
        }
        header('Location: /attempts/' . (int) $id . '/result');
    }

    public function result(string $id): void
    {
        $user = Auth::requireLogin();
        [$attempt, $exam] = $this->loadOwnedAttempt((int) $id, (int) $user['id'], $user['role'] === 'admin');
        if ($attempt['status'] === 'started' && strtotime($attempt['expires_at']) <= time()) {
            $this->finishAttempt((int) $attempt['id'], true);
            [$attempt, $exam] = $this->loadOwnedAttempt((int) $id, (int) $user['id'], $user['role'] === 'admin');
        }
        $questions = $this->attemptQuestions((int) $attempt['id']);
        $topicRows = DB::pdo()->prepare('SELECT t.name, COUNT(*) AS total FROM wrong_log wl JOIN questions q ON q.id = wl.question_id JOIN topics t ON t.id = q.topic_id WHERE wl.attempt_id = ? GROUP BY t.id ORDER BY total DESC');
        $topicRows->execute([$attempt['id']]);
        View::render('exams/result', ['attempt' => $attempt, 'exam' => $exam, 'questions' => $questions, 'topicRows' => $topicRows->fetchAll()]);
    }

    public function wrongBook(): void
    {
        $user = Auth::requireLogin();
        $stmt = DB::pdo()->prepare('SELECT wl.*, q.body, q.explanation, s.name AS subject, t.name AS topic FROM wrong_log wl JOIN questions q ON q.id = wl.question_id JOIN subjects s ON s.id = q.subject_id JOIN topics t ON t.id = q.topic_id WHERE wl.user_id = ? ORDER BY wl.id DESC');
        $stmt->execute([$user['id']]);
        View::render('exams/wrong_book', ['rows' => $stmt->fetchAll()]);
    }

    private function saveAnswers(int $attemptId): void
    {
        $answers = $_POST['answers'] ?? [];
        $marked = $_POST['marked'] ?? [];
        $stmt = DB::pdo()->prepare('INSERT INTO answers (attempt_id, question_id, option_id, is_marked) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE option_id = VALUES(option_id), is_marked = VALUES(is_marked)');
        $questionIds = array_column($this->attemptQuestions($attemptId), 'id');
        foreach ($questionIds as $qid) {
            $optionId = isset($answers[$qid]) && $answers[$qid] !== '' ? (int) $answers[$qid] : null;
            $stmt->execute([$attemptId, $qid, $optionId, isset($marked[$qid]) ? 1 : 0]);
        }
    }

    private function finishAttempt(int $attemptId, bool $expired): void
    {
        $pdo = DB::pdo();
        $questions = $this->attemptQuestions($attemptId);
        $correct = $wrong = $empty = 0;
        $answerStmt = $pdo->prepare('UPDATE answers SET is_correct = ? WHERE attempt_id = ? AND question_id = ?');
        $wrongInsert = $pdo->prepare('INSERT INTO wrong_log (user_id, question_id, attempt_id, reason) SELECT user_id, ?, id, ? FROM attempts WHERE id = ?');

        foreach ($questions as $question) {
            $selected = $question['selected_option_id'] ? (int) $question['selected_option_id'] : null;
            if ($selected === null) {
                $empty++;
                $wrongInsert->execute([$question['id'], 'empty', $attemptId]);
                continue;
            }
            $isCorrect = (int) $question['correct_option_id'] === $selected;
            $answerStmt->execute([$isCorrect ? 1 : 0, $attemptId, $question['id']]);
            if ($isCorrect) {
                $correct++;
            } else {
                $wrong++;
                $wrongInsert->execute([$question['id'], 'wrong', $attemptId]);
            }
        }
        $net = $correct - ($wrong / 4);
        $stmt = $pdo->prepare('UPDATE attempts SET status = ?, finished_at = NOW(), correct_count = ?, wrong_count = ?, empty_count = ?, net_score = ? WHERE id = ?');
        $stmt->execute([$expired ? 'expired' : 'finished', $correct, $wrong, $empty, $net, $attemptId]);
    }

    private function loadOwnedAttempt(int $attemptId, int $userId, bool $admin = false): array
    {
        $sql = 'SELECT a.*, e.title, e.duration_minutes, e.score_type FROM attempts a JOIN exams e ON e.id = a.exam_id WHERE a.id = ?';
        $params = [$attemptId];
        if (!$admin) {
            $sql .= ' AND a.user_id = ?';
            $params[] = $userId;
        }
        $stmt = DB::pdo()->prepare($sql);
        $stmt->execute($params);
        $attempt = $stmt->fetch();
        if (!$attempt) {
            http_response_code(404);
            exit('Deneme bulunamadı.');
        }
        return [$attempt, $attempt];
    }

    private function attemptQuestions(int $attemptId): array
    {
        $stmt = DB::pdo()->prepare('SELECT q.*, s.name AS subject, t.name AS topic, a.option_id AS selected_option_id, a.is_marked, co.id AS correct_option_id FROM exam_questions eq JOIN questions q ON q.id = eq.question_id JOIN subjects s ON s.id = q.subject_id JOIN topics t ON t.id = q.topic_id LEFT JOIN answers a ON a.attempt_id = eq.attempt_id AND a.question_id = q.id LEFT JOIN options co ON co.question_id = q.id AND co.is_correct = 1 WHERE eq.attempt_id = ? ORDER BY eq.sort_order');
        $stmt->execute([$attemptId]);
        $questions = $stmt->fetchAll();
        $optionsStmt = DB::pdo()->prepare('SELECT * FROM options WHERE question_id = ? ORDER BY sort_order');
        foreach ($questions as &$question) {
            $optionsStmt->execute([$question['id']]);
            $question['options'] = $optionsStmt->fetchAll();
        }
        return $questions;
    }
}
