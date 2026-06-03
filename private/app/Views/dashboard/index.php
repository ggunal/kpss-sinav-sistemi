<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="h3 mb-1">KPSS Sınavları</h1>
        <p class="muted mb-0">GY-GK, Eğitim, Alan ve 2004 KPSS çalışma setleri; 20'şer soruluk otomatik denemeler hazır.</p>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($exams as $exam): ?>
        <div class="col-md-6 col-lg-4">
            <div class="panel h-100">
                <h2 class="h5"><?= e($exam['title']) ?></h2>
                <div class="muted mb-3"><?= (int) $exam['question_total'] ?> soru · <?= (int) $exam['duration_minutes'] ?> dk · <?= e($exam['score_type']) ?></div>
                <?php if (!empty($exam['pool_code'])): ?>
                    <div class="small muted mb-3">Havuz: <?= e($exam['pool_code']) ?> · Bölüm: <?= (int) $exam['set_no'] ?>/5</div>
                <?php endif; ?>
                <?php if ($user['role'] === 'student'): ?>
                    <a class="btn btn-primary" href="/exams/<?= (int) $exam['id'] ?>/start">Sınavı başlat</a>
                <?php else: ?>
                    <span class="badge text-bg-success">Yayında</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($user['role'] === 'student'): ?>
    <div class="panel mt-4">
        <h2 class="h5">Son denemeler</h2>
        <?php if (!$attempts): ?>
            <p class="muted mb-0">Henüz deneme çözülmedi.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Sınav</th><th>Durum</th><th>Doğru</th><th>Yanlış</th><th>Boş</th><th>Net</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($attempts as $attempt): ?>
                        <tr>
                            <td><?= e($attempt['title']) ?></td>
                            <td><?= e($attempt['status']) ?></td>
                            <td><?= (int) $attempt['correct_count'] ?></td>
                            <td><?= (int) $attempt['wrong_count'] ?></td>
                            <td><?= (int) $attempt['empty_count'] ?></td>
                            <td><?= e($attempt['net_score']) ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="/attempts/<?= (int) $attempt['id'] ?>/result">Sonuç</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
