<?php
namespace App\Core;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $user = Auth::user();
        require PRIVATE_PATH . '/app/Views/layout.php';
    }

    public static function partial(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require PRIVATE_PATH . '/app/Views/' . $template . '.php';
    }
}
