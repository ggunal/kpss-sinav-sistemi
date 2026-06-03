<?php use App\Core\Csrf; ?>
<div class="row g-3">
    <div class="col-lg-9">
        <form method="post"
              action="/attempts/<?= (int) $attempt['id'] ?>/finish"
              data-exam-form
              data-attempt-id="<?= (int) $attempt['id'] ?>"
              data-deadline="<?= strtotime($attempt['expires_at']) ?>"
              data-save-url="/attempts/<?= (int) $attempt['id'] ?>/save"
              data-finish-url="/attempts/<?= (int) $attempt['id'] ?>/finish">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <?php foreach ($questions as $i => $question): ?>
                <section class="question-card" id="q-<?= (int) $question['id'] ?>">
                    <div class="d-flex justify-content-between gap-2 mb-2">
                        <strong><?= $i + 1 ?>. Soru</strong>
                        <span class="small muted"><?= e($question['subject']) ?> / <?= e($question['topic']) ?></span>
                    </div>
                    <p><?= e($question['body']) ?></p>
                    <?php foreach ($question['options'] as $option): ?>
                        <label class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="answers[<?= (int) $question['id'] ?>]" value="<?= (int) $option['id'] ?>" <?= (int) $question['selected_option_id'] === (int) $option['id'] ? 'checked' : '' ?>>
                            <span class="form-check-label"><?= e($option['body']) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <label class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" name="marked[<?= (int) $question['id'] ?>]" value="1" <?= (int) $question['is_marked'] === 1 ? 'checked' : '' ?>>
                        <span class="form-check-label">İşaretle</span>
                    </label>
                </section>
            <?php endforeach; ?>
            <button class="btn btn-success btn-lg">Sınavı bitir</button>
        </form>
    </div>
    <aside class="col-lg-3">
        <div class="panel position-sticky top-0">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <strong>Süre</strong>
                <span class="timer" data-timer>--:--</span>
            </div>
            <div class="palette">
                <?php foreach ($questions as $i => $question): ?>
                    <button type="button" data-jump="<?= (int) $question['id'] ?>" data-palette="<?= (int) $question['id'] ?>"><?= $i + 1 ?></button>
                <?php endforeach; ?>
            </div>
            <div class="small muted mt-3">Yeşil cevaplandı, sarı işaretli.</div>
        </div>
    </aside>
</div>
