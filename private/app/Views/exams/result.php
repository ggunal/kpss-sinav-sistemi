<div class="panel mb-3">
    <div class="d-flex justify-content-between align-items-start gap-3">
        <div>
            <h1 class="h4 mb-1"><?= e($exam['title']) ?> sonucu</h1>
            <div class="muted">Net = Doğru - Yanlış / 4</div>
        </div>
        <div class="text-end">
            <div class="fs-3 fw-bold"><?= e($attempt['net_score']) ?></div>
            <div class="muted">net</div>
        </div>
    </div>
    <hr>
    <div class="row text-center">
        <div class="col"><strong><?= (int) $attempt['correct_count'] ?></strong><div class="muted">Doğru</div></div>
        <div class="col"><strong><?= (int) $attempt['wrong_count'] ?></strong><div class="muted">Yanlış</div></div>
        <div class="col"><strong><?= (int) $attempt['empty_count'] ?></strong><div class="muted">Boş</div></div>
    </div>
</div>

<?php if ($topicRows): ?>
    <div class="panel mb-3">
        <h2 class="h5">Zayıf konu analizi</h2>
        <canvas id="topicChart" height="90"></canvas>
    </div>
    <script>
    window.addEventListener('load', () => {
      new Chart(document.getElementById('topicChart'), {
        type: 'pie',
        data: {
          labels: <?= json_encode(array_column($topicRows, 'name'), JSON_UNESCAPED_UNICODE) ?>,
          datasets: [{ data: <?= json_encode(array_map('intval', array_column($topicRows, 'total'))) ?> }]
        }
      });
    });
    </script>
<?php endif; ?>

<?php foreach ($questions as $i => $question): ?>
    <?php
    $selected = $question['selected_option_id'] ? (int) $question['selected_option_id'] : null;
    $correct = (int) $question['correct_option_id'];
    $state = $selected === null ? 'empty' : ($selected === $correct ? 'correct' : 'wrong');
    ?>
    <section class="question-card result-<?= e($state) ?>">
        <div class="d-flex justify-content-between gap-2 mb-2">
            <strong><?= $i + 1 ?>. Soru</strong>
            <span class="small muted"><?= e($question['subject']) ?> / <?= e($question['topic']) ?></span>
        </div>
        <p><?= e($question['body']) ?></p>
        <?php foreach ($question['options'] as $option): ?>
            <?php
            $classes = 'form-check mb-2';
            if ((int) $option['id'] === $correct) {
                $classes .= ' text-success fw-bold';
            } elseif ($selected === (int) $option['id']) {
                $classes .= ' text-danger fw-bold';
            }
            ?>
            <div class="<?= $classes ?>">
                <span><?= (int) $option['id'] === $selected ? '●' : '○' ?></span>
                <?= e($option['body']) ?>
            </div>
        <?php endforeach; ?>
        <?php if ($state !== 'correct'): ?>
            <div class="explanation mt-3">
                <strong>Otomatik çözüm anlatımı</strong>
                <div><?= nl2br(e($question['explanation'])) ?></div>
            </div>
        <?php endif; ?>
        <a class="small" href="/questions/<?= (int) $question['id'] ?>/solution">Bağımsız çözüm sayfası</a>
    </section>
<?php endforeach; ?>
