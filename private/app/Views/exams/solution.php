<section class="question-card">
    <div class="d-flex justify-content-between gap-2 mb-2">
        <h1 class="h4 mb-0">Soru çözümü</h1>
        <span class="small muted"><?= e($question['subject']) ?> / <?= e($question['topic']) ?></span>
    </div>
    <p><?= e($question['body']) ?></p>
    <?php foreach ($options as $option): ?>
        <div class="mb-2 <?= (int) $option['is_correct'] === 1 ? 'text-success fw-bold' : '' ?>">
            <?= (int) $option['is_correct'] === 1 ? '✓' : '○' ?> <?= e($option['body']) ?>
        </div>
    <?php endforeach; ?>
    <div class="explanation mt-3">
        <strong>Çözüm anlatımı</strong>
        <div><?= nl2br(e($question['explanation'])) ?></div>
    </div>
</section>
