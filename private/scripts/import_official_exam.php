<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("This script must be run from CLI.\n");
}

$csvPath = $argv[1] ?? '';
if ($csvPath === '' || !is_file($csvPath)) {
    exit("Usage: php private/scripts/import_official_exam.php private/imports/kpss_2024_gygk.csv\n");
}

define('BASE_PATH', dirname(__DIR__, 2));
define('PRIVATE_PATH', BASE_PATH . '/private');

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $path = PRIVATE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

$config = require PRIVATE_PATH . '/config/config.php';

use App\Core\DB;
use App\Core\Installer;

DB::init($config['db']);
Installer::ensure();
$pdo = DB::pdo();

$handle = fopen($csvPath, 'rb');
if (!$handle) {
    exit("CSV could not be opened.\n");
}

$headers = fgetcsv($handle);
if (!$headers) {
    exit("CSV is empty.\n");
}
$headers = array_map(fn ($h) => trim((string) $h), $headers);
$required = ['exam_code', 'exam_title', 'year', 'score_type', 'duration_minutes', 'subject', 'topic', 'question_no', 'body', 'option_a', 'option_b', 'option_c', 'option_d', 'option_e', 'correct', 'explanation'];
foreach ($required as $key) {
    if (!in_array($key, $headers, true)) {
        exit("Missing column: {$key}\n");
    }
}

$exam = null;
$rows = [];
while (($data = fgetcsv($handle)) !== false) {
    $row = array_combine($headers, $data);
    if (!$row) {
        continue;
    }
    $rows[] = array_map(fn ($v) => trim((string) $v), $row);
}
fclose($handle);

if (!$rows) {
    exit("No question rows found.\n");
}

$first = $rows[0];
$examCode = strtoupper($first['exam_code']);
$examTitle = $first['exam_title'];
$year = (int) $first['year'];
$scoreType = strtoupper($first['score_type']);
$duration = (int) $first['duration_minutes'];

$pdo->beginTransaction();
try {
    $findExam = $pdo->prepare('SELECT id FROM exams WHERE official_exam_code = ? LIMIT 1');
    $findExam->execute([$examCode]);
    $examId = (int) ($findExam->fetchColumn() ?: 0);

    if ($examId === 0) {
        $createExam = $pdo->prepare('INSERT INTO exams (title, duration_minutes, score_type, official_exam_code, pool_code, set_no, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $createExam->execute([$examTitle, $duration, $scoreType, $examCode, null, null, 'published']);
        $examId = (int) $pdo->lastInsertId();
    } else {
        $pdo->prepare('DELETE FROM exam_questions WHERE exam_id = ? AND attempt_id IS NULL')->execute([$examId]);
    }

    $subjectStmt = $pdo->prepare('SELECT id FROM subjects WHERE name = ?');
    $topicStmt = $pdo->prepare('SELECT id FROM topics WHERE subject_id = ? AND name = ?');
    $createSubject = $pdo->prepare('INSERT INTO subjects (name) VALUES (?)');
    $createTopic = $pdo->prepare('INSERT INTO topics (subject_id, name) VALUES (?, ?)');
    $questionStmt = $pdo->prepare(
        'INSERT INTO questions (subject_id, topic_id, body, explanation, source_year, source_label, is_official, official_exam_code, pool_code, pool_order, difficulty, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $optionStmt = $pdo->prepare('INSERT INTO options (question_id, body, is_correct, sort_order) VALUES (?, ?, ?, ?)');
    $examQuestionStmt = $pdo->prepare('INSERT INTO exam_questions (exam_id, attempt_id, question_id, sort_order) VALUES (?, NULL, ?, ?)');

    $sort = 1;
    foreach ($rows as $row) {
        $subject = $row['subject'];
        $topic = $row['topic'];

        $subjectStmt->execute([$subject]);
        $subjectId = (int) ($subjectStmt->fetchColumn() ?: 0);
        if ($subjectId === 0) {
            $createSubject->execute([$subject]);
            $subjectId = (int) $pdo->lastInsertId();
        }

        $topicStmt->execute([$subjectId, $topic]);
        $topicId = (int) ($topicStmt->fetchColumn() ?: 0);
        if ($topicId === 0) {
            $createTopic->execute([$subjectId, $topic]);
            $topicId = (int) $pdo->lastInsertId();
        }

        $poolOrder = (int) $row['question_no'];
        $questionStmt->execute([
            $subjectId,
            $topicId,
            $row['body'],
            $row['explanation'],
            $year,
            "{$year} KPSS gerçek sınav - lisanslı kullanıcı içe aktarımı",
            1,
            $examCode,
            $examCode,
            $poolOrder,
            2,
            'active',
        ]);
        $questionId = (int) $pdo->lastInsertId();

        $correct = strtoupper($row['correct']);
        foreach (['A', 'B', 'C', 'D', 'E'] as $index => $letter) {
            $optionStmt->execute([
                $questionId,
                $row['option_' . strtolower($letter)],
                $correct === $letter ? 1 : 0,
                $index + 1,
            ]);
        }
        $examQuestionStmt->execute([$examId, $questionId, $sort++]);
    }

    $pdo->commit();
    echo "Imported " . count($rows) . " questions into exam {$examTitle} ({$examCode}).\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    exit("Import failed: " . $e->getMessage() . "\n");
}
