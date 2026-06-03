<div class="panel mb-3">
    <h1 class="h4 mb-1">Yanlış Defteri</h1>
    <p class="muted mb-0">Tüm zamanlarda yanlış veya boş bırakılan sorular.</p>
</div>

<?php if (!$rows): ?>
    <div class="panel">Henüz yanlış kaydı yok.</div>
<?php endif; ?>

<?php foreach ($rows as $row): ?>
    <section class="question-card">
        <div class="d-flex justify-content-between gap-2">
            <strong><?= e($row['subject']) ?> / <?= e($row['topic']) ?></strong>
            <span class="badge text-bg-warning"><?= e($row['reason']) ?></span>
        </div>
        <p class="mt-2"><?= e($row['body']) ?></p>
        <div class="explanation"><?= nl2br(e($row['explanation'])) ?></div>
        <a class="small" href="/questions/<?= (int) $row['question_id'] ?>/solution">Çözüm sayfası</a>
    </section>
<?php endforeach; ?>
