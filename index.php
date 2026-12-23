<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
// 1. Load environment variables
$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}

// Autoload classes from the "app" folder (PSR-4 style)
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

// 2. Load app essentials
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/app/helpers/functions.php';
require_once __DIR__ . '/app/helpers/Router.php';
require_once __DIR__ . '/app/helpers/attributes/Route.php';

// 3. Load Composer autoloader (includes PHPMailer)
require_once __DIR__ . '/vendor/autoload.php';

use App\Helpers\Router;

// 4. Start router
$router = new Router();
$router->registerControllers(__DIR__ . '/app/controllers');
$router->dispatch();