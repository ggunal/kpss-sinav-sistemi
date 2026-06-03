<?php use App\Core\Csrf; ?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="panel">
            <h1 class="h4 mb-3">Giriş</h1>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" action="/login">
                <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                <div class="mb-3">
                    <label class="form-label" for="email">E-posta</label>
                    <input class="form-control" id="email" type="email" name="email" value="kizim@example.com" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Şifre</label>
                    <input class="form-control" id="password" type="password" name="password" value="123456" required>
                </div>
                <button class="btn btn-primary w-100">Giriş yap</button>
            </form>
            <div class="small muted mt-3">Admin: admin@example.com / 123456</div>
        </div>
    </div>
</div>
