<?php
namespace App\Controllers;

use App\Core\Csrf;
use App\Core\DB;
use App\Core\View;

final class AuthController
{
    public function showLogin(): void
    {
        View::render('auth/login');
    }

    public function login(): void
    {
        Csrf::check();
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $stmt = DB::pdo()->prepare('SELECT * FROM users WHERE email = ? AND status = "active"');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            View::render('auth/login', ['error' => 'E-posta veya şifre hatalı.']);
            return;
        }
        $_SESSION['user_id'] = (int) $user['id'];
        self::audit((int) $user['id'], 'login');
        header('Location: /');
    }

    public function logout(): void
    {
        Csrf::check();
        self::audit((int) ($_SESSION['user_id'] ?? 0), 'logout');
        session_destroy();
        header('Location: /login');
    }

    private static function audit(int $userId, string $action): void
    {
        $stmt = DB::pdo()->prepare('INSERT INTO audit_log (user_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId ?: null, $action, $_SERVER['REMOTE_ADDR'] ?? null, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
    }
}
