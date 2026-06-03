<?php
use App\Core\Csrf;

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KPSS Yerel Sınav</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/app.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script defer src="/assets/exam.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white">
    <div class="container-fluid app-shell py-0">
        <a class="navbar-brand fw-bold" href="/">KPSS Yerel</a>
        <?php if ($user): ?>
            <div class="d-flex align-items-center gap-3">
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="btn btn-sm btn-outline-primary" href="/admin/results">Sonuçlar</a>
                <?php else: ?>
                    <a class="btn btn-sm btn-outline-primary" href="/wrong-book">Yanlış Defteri</a>
                <?php endif; ?>
                <span class="small muted"><?= e($user['name']) ?></span>
                <form method="post" action="/logout">
                    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                    <button class="btn btn-sm btn-outline-secondary">Çıkış</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</nav>
<main class="app-shell">
    <?php require PRIVATE_PATH . '/app/Views/' . $template . '.php'; ?>
</main>
</body>
</html>
