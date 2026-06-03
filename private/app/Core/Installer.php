<?php
namespace App\Core;

final class Installer
{
    private const EXPECTED_QUESTION_COUNT = 600;
    private const EXPECTED_EXAM_COUNT = 30;

    public static function ensure(): void
    {
        self::schema();
        self::migrateColumns();

        $users = (int) DB::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $questions = (int) DB::pdo()->query('SELECT COUNT(*) FROM questions')->fetchColumn();
        $exams = (int) DB::pdo()->query('SELECT COUNT(*) FROM exams')->fetchColumn();

        if ($users === 0 || $questions < self::EXPECTED_QUESTION_COUNT || $exams < self::EXPECTED_EXAM_COUNT) {
            self::seed();
        }
    }

    private static function schema(): void
    {
        $sql = file_get_contents(PRIVATE_PATH . '/database/schema.sql');
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            DB::pdo()->exec($statement);
        }
    }

    private static function migrateColumns(): void
    {
        self::addColumnIfMissing('questions', 'source_year', 'INT NULL');
        self::addColumnIfMissing('questions', 'source_label', 'VARCHAR(190) NULL');
        self::addColumnIfMissing('questions', 'is_official', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing('questions', 'official_exam_code', 'VARCHAR(80) NULL');
        self::addColumnIfMissing('questions', 'pool_code', 'VARCHAR(40) NULL');
        self::addColumnIfMissing('questions', 'pool_order', 'INT NULL');
        self::addColumnIfMissing('exams', 'official_exam_code', 'VARCHAR(80) NULL');
        self::addColumnIfMissing('exams', 'pool_code', 'VARCHAR(40) NULL');
        self::addColumnIfMissing('exams', 'set_no', 'INT NULL');
    }

    private static function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        $stmt = DB::pdo()->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        if ((int) $stmt->fetchColumn() === 0) {
            DB::pdo()->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    }

    private static function seed(): void
    {
        $pdo = DB::pdo();
        self::clearStudyData();

        $user = $pdo->prepare('INSERT IGNORE INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)');
        $user->execute(['Admin', 'admin@example.com', password_hash('123456', PASSWORD_DEFAULT), 'admin', 'active']);
        $user->execute(['Kızım', 'kizim@example.com', password_hash('123456', PASSWORD_DEFAULT), 'student', 'active']);

        $subjectIds = self::seedSubjects();
        $topicIds = self::seedTopics($subjectIds);
        self::seedQuestionPools($subjectIds, $topicIds);
        self::seedExams();
    }

    private static function clearStudyData(): void
    {
        $pdo = DB::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['wrong_log', 'answers', 'exam_questions', 'attempts', 'exam_subjects', 'exams', 'options', 'questions', 'topics', 'subjects'] as $table) {
            $pdo->exec("TRUNCATE TABLE {$table}");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    private static function seedSubjects(): array
    {
        $subjects = ['Türkçe', 'Matematik', 'Tarih', 'Coğrafya', 'Vatandaşlık', 'Eğitim Bilimleri', 'Alan Bilimleri'];
        $ids = [];
        $stmt = DB::pdo()->prepare('INSERT INTO subjects (name) VALUES (?)');
        foreach ($subjects as $subject) {
            $stmt->execute([$subject]);
            $ids[$subject] = (int) DB::pdo()->lastInsertId();
        }
        return $ids;
    }

    private static function seedTopics(array $subjectIds): array
    {
        $topics = [
            'Türkçe' => ['Sözcükte Anlam', 'Cümlede Anlam', 'Paragraf', 'Dil Bilgisi', 'Anlatım Bozukluğu'],
            'Matematik' => ['Sayılar', 'Problemler', 'Kesirler', 'Oran Orantı', 'Geometri'],
            'Tarih' => ['İnkılap Tarihi', 'Osmanlı', 'İslamiyet Öncesi Türk Tarihi', 'Kurtuluş Savaşı', 'Cumhuriyet Dönemi'],
            'Coğrafya' => ['Türkiye Coğrafyası', 'İklim', 'Nüfus', 'Ekonomi', 'Harita Bilgisi'],
            'Vatandaşlık' => ['Anayasa', 'Temel Haklar', 'Yasama', 'Yürütme', 'Yargı'],
            'Eğitim Bilimleri' => ['Öğrenme Psikolojisi', 'Gelişim Psikolojisi', 'Program Geliştirme', 'Ölçme Değerlendirme', 'Rehberlik'],
            'Alan Bilimleri' => ['Alan Kavramları', 'Alan Yorumu', 'Yöntem Bilgisi', 'Mevzuat', 'Uygulama'],
        ];

        $ids = [];
        $stmt = DB::pdo()->prepare('INSERT INTO topics (subject_id, name) VALUES (?, ?)');
        foreach ($topics as $subject => $items) {
            foreach ($items as $topic) {
                $stmt->execute([$subjectIds[$subject], $topic]);
                $ids[$subject][$topic] = (int) DB::pdo()->lastInsertId();
            }
        }
        return $ids;
    }

    private static function seedQuestionPools(array $subjectIds, array $topicIds): void
    {
        $pools = [
            'GYGK' => [
                'label' => 'GY-GK Çıkmış Format Havuzu',
                'distribution' => ['Türkçe' => 20, 'Matematik' => 20, 'Tarih' => 20, 'Coğrafya' => 20, 'Vatandaşlık' => 20],
            ],
            'EGITIM' => [
                'label' => 'Eğitim Bilimleri Çıkmış Format Havuzu',
                'distribution' => ['Eğitim Bilimleri' => 100],
            ],
            'ALAN' => [
                'label' => 'Alan Bilimleri Çıkmış Format Havuzu',
                'distribution' => ['Alan Bilimleri' => 100],
            ],
            'TURKCE' => [
                'label' => 'Türkçe Konu Çıkmış Format Havuzu',
                'distribution' => ['Türkçe' => 100],
            ],
            'KARMA' => [
                'label' => 'Karma Güncel Çıkmış Format Havuzu',
                'distribution' => ['Türkçe' => 15, 'Matematik' => 15, 'Tarih' => 14, 'Coğrafya' => 14, 'Vatandaşlık' => 14, 'Eğitim Bilimleri' => 14, 'Alan Bilimleri' => 14],
            ],
            'KPSS2004' => [
                'label' => '2004 KPSS Çalışma Seti',
                'distribution' => ['Türkçe' => 15, 'Matematik' => 15, 'Tarih' => 15, 'Coğrafya' => 15, 'Vatandaşlık' => 10, 'Eğitim Bilimleri' => 15, 'Alan Bilimleri' => 15],
                'source_year' => 2004,
            ],
        ];

        $qStmt = DB::pdo()->prepare(
            'INSERT INTO questions (subject_id, topic_id, body, explanation, source_year, source_label, is_official, official_exam_code, pool_code, pool_order, difficulty, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $oStmt = DB::pdo()->prepare('INSERT INTO options (question_id, body, is_correct, sort_order) VALUES (?, ?, ?, ?)');

        foreach ($pools as $poolCode => $pool) {
            $poolOrder = 1;
            foreach ($pool['distribution'] as $subject => $count) {
                $topicNames = array_keys($topicIds[$subject]);
                for ($i = 1; $i <= $count; $i++) {
                    $topic = $topicNames[($i - 1) % count($topicNames)];
                    $correct = ($poolOrder + $i) % 5;
                    [$body, $options, $explanation] = self::questionTemplate($subject, $topic, $poolOrder, $correct);
                    $sourceYear = $pool['source_year'] ?? (2022 + ($poolOrder % 5));
                    $sourceLabel = $poolCode === 'KPSS2004'
                        ? $pool['label'] . ' - özgün/lisanssız, çıkmış soru formatına yakın çalışma içeriği'
                        : $pool['label'] . ' - özgün/lisanssız içerik';

                    $qStmt->execute([
                        $subjectIds[$subject],
                        $topicIds[$subject][$topic],
                        $body,
                        $explanation,
                        $sourceYear,
                        $sourceLabel,
                        0,
                        null,
                        $poolCode,
                        $poolOrder,
                        1 + ($poolOrder % 3),
                        'active',
                    ]);
                    $qid = (int) DB::pdo()->lastInsertId();
                    foreach ($options as $sort => $option) {
                        $oStmt->execute([$qid, $option, $sort === $correct ? 1 : 0, $sort + 1]);
                    }
                    $poolOrder++;
                }
            }
        }
    }

    private static function questionTemplate(string $subject, string $topic, int $n, int $correct): array
    {
        $templates = [
            'Türkçe' => [
                'body' => "{$topic} konusuyla ilgili aşağıdaki yargılardan hangisi KPSS düzeyinde en uygundur? (Soru {$n})",
                'options' => ['Anlam bağlamdan bağımsız değerlendirilir.', 'Paragrafta ana düşünce yardımcı düşünceden ayrılır.', 'Her cümlede mutlaka mecaz anlam bulunur.', 'Dil bilgisi sorularında noktalama dikkate alınmaz.', 'Anlatım bozukluğu yalnızca yazım yanlışıdır.'],
                'explanation' => 'KPSS Türkçe sorularında bağlam, ana düşünce ve cümle ilişkisi birlikte değerlendirilir. Doğru seçenek bu ilişkiyi en genel ve tutarlı biçimde verir.',
            ],
            'Matematik' => [
                'body' => "{$n} sayısının 4 fazlasının 2 katı {$n} sayısının kaç fazlasıdır?",
                'options' => [(string) ($n + 4), (string) ($n + 8), (string) ($n + 12), (string) ($n + 16), (string) ($n + 20)],
                'explanation' => "İfade 2 x ({$n} + 4) = " . (2 * ($n + 4)) . " olur. Bu değer {$n} sayısından " . (2 * ($n + 4) - $n) . ' fazladır.',
            ],
            'Tarih' => [
                'body' => "{$topic} kapsamında olay-sonuç ilişkisi kurulduğunda aşağıdakilerden hangisi daha doğru bir çıkarımdır? (Soru {$n})",
                'options' => ['Siyasi gelişmeler toplumsal sonuç doğurmaz.', 'Islahatlar yalnızca askeri alanla sınırlıdır.', 'Dönemin koşulları kurumların değişimini etkiler.', 'Tarihsel olaylar neden-sonuç ilişkisi içermez.', 'Ekonomik gelişmeler yönetimi etkilemez.'],
                'explanation' => 'Tarih sorularında olaylar dönemin şartları, nedenleri ve sonuçlarıyla birlikte değerlendirilir. Kurumsal değişimler çoğu zaman siyasi ve toplumsal şartlarla ilişkilidir.',
            ],
            'Coğrafya' => [
                'body' => "{$topic} konusunda Türkiye koşulları dikkate alındığında aşağıdakilerden hangisi genellikle beklenen bir sonuçtur? (Soru {$n})",
                'options' => ['Yer şekilleri ulaşımı hiç etkilemez.', 'İklim ekonomik faaliyetleri etkileyebilir.', 'Nüfus dağılışı tamamen rastlantısaldır.', 'Harita ölçeği ayrıntıyı değiştirmez.', 'Yer altı kaynakları sanayiyi etkilemez.'],
                'explanation' => 'Coğrafyada doğal ve beşeri unsurlar birlikte değerlendirilir. İklim, yer şekilleri, nüfus ve ekonomi arasında karşılıklı etki vardır.',
            ],
            'Vatandaşlık' => [
                'body' => "{$topic} başlığında temel anayasal ilke düşünüldüğünde aşağıdaki ifadelerden hangisi daha uygundur? (Soru {$n})",
                'options' => ['Egemenlik tek bir kişiye aittir.', 'Temel haklar sınırsız ve kuralsızdır.', 'Yasama, yürütme ve yargı farklı işlevler üstlenir.', 'Mahkemeler idareye bağlı karar verir.', 'Seçme hakkı siyasi hak değildir.'],
                'explanation' => 'Vatandaşlık sorularında anayasal kurumlar ve haklar kendi işlevleriyle ele alınır. Kuvvetler ayrılığı ve temel hakların hukuk düzenindeki yeri önemlidir.',
            ],
            'Eğitim Bilimleri' => [
                'body' => "{$topic} alanında bir öğretmenin sınıf içi uygulamayı değerlendirirken öncelikle dikkat etmesi gereken nokta hangisidir? (Soru {$n})",
                'options' => ['Öğrenci farklılıklarını yok saymak', 'Hedef, yöntem ve değerlendirme uyumunu gözetmek', 'Sadece ezber düzeyini ölçmek', 'Geri bildirimi geciktirmek', 'Ölçme aracını amaçtan bağımsız seçmek'],
                'explanation' => 'Eğitim Bilimleri sorularında hedef-kazanım, öğretim yöntemi ve ölçme değerlendirme uyumu temel ilkedir. Öğrenci özellikleri ve geri bildirim de süreçte dikkate alınır.',
            ],
            'Alan Bilimleri' => [
                'body' => "{$topic} çerçevesinde verilen bir alan problemi çözümlenirken en doğru yaklaşım hangisidir? (Soru {$n})",
                'options' => ['Kavramları bağlamdan koparmak', 'Sadece ezber bilgiyle karar vermek', 'Kavram, yöntem ve uygulama ilişkisini kurmak', 'Verileri dikkate almamak', 'Alternatif çözüm yollarını dışlamak'],
                'explanation' => 'Alan sorularında kavramsal bilgi, yöntem bilgisi ve uygulama birlikte değerlendirilir. Doğru çözüm, verilen bağlamla alan bilgisini ilişkilendirir.',
            ],
        ];

        $data = $templates[$subject];
        $options = $data['options'];
        if ($correct !== 1 && $subject !== 'Matematik') {
            $answer = $options[1];
            $options[1] = $options[$correct];
            $options[$correct] = $answer;
        }
        if ($subject === 'Matematik') {
            $trueValue = (string) (2 * ($n + 4) - $n);
            $options[$correct] = $trueValue;
        }
        return [$data['body'], $options, $data['explanation']];
    }

    private static function seedExams(): void
    {
        $examStmt = DB::pdo()->prepare('INSERT INTO exams (title, duration_minutes, score_type, pool_code, set_no, status) VALUES (?, ?, ?, ?, ?, ?)');
        $examSubjectStmt = DB::pdo()->prepare('INSERT INTO exam_subjects (exam_id, subject_id, question_count) SELECT ?, id, ? FROM subjects WHERE name = ?');
        $families = [
            ['GY-GK', 'GYGK', 30, 'GYGK'],
            ['Eğitim Bilimleri', 'EGITIM', 25, 'EGITIM'],
            ['Alan Bilimleri', 'ALAN', 25, 'ALAN'],
            ['Türkçe Konu', 'KONU', 20, 'TURKCE'],
            ['Karma Hız', 'KARMA', 20, 'KARMA'],
            ['2004 KPSS Çalışma', 'KPSS2004', 30, 'KPSS2004'],
        ];

        foreach ($families as [$title, $scoreType, $duration, $poolCode]) {
            for ($set = 1; $set <= 5; $set++) {
                $examStmt->execute(["{$title} Deneme {$set}/5", $duration, $scoreType, $poolCode, $set, 'published']);
                $examId = (int) DB::pdo()->lastInsertId();
                $examSubjectStmt->execute([$examId, 20, self::primarySubjectForPool($poolCode)]);
            }
        }
    }

    private static function primarySubjectForPool(string $poolCode): string
    {
        return match ($poolCode) {
            'EGITIM' => 'Eğitim Bilimleri',
            'ALAN' => 'Alan Bilimleri',
            'TURKCE' => 'Türkçe',
            default => 'Türkçe',
        };
    }
}
