<?php
declare(strict_types=1);

session_start();

define('BASE_PATH', dirname(__DIR__));
define('PRIVATE_PATH', BASE_PATH . '/private');

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $path = PRIVATE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

$config = require PRIVATE_PATH . '/config/config.php';

use App\Core\DB;
use App\Core\Installer;
use App\Core\Router;

DB::init($config['db']);
Installer::ensure();

$router = new Router();
require PRIVATE_PATH . '/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
