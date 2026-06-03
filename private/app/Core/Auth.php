<?php
namespace App\Core;

final class Auth
{
    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        $stmt = DB::pdo()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch() ?: null;
    }

    public static function requireLogin(): array
    {
        $user = self::user();
        if (!$user) {
            header('Location: /login');
            exit;
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireLogin();
        if ($user['role'] !== 'admin') {
            http_response_code(403);
            exit('Bu sayfa için admin yetkisi gerekir.');
        }
        return $user;
    }
}
