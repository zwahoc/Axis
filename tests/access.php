<?php
// Run with "php tests/access.php". No database, HTTP server or live account needed.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/helpers/attributes/Route.php';
require_once __DIR__ . '/../app/helpers/Router.php';

if (isset($argv[1], $argv[2])) {
    // Isolate each case because the router terminates denied requests.
    session_start(['use_cookies' => false, 'cache_limiter' => '']);
    register_shutdown_function('session_destroy');
    $_SESSION = match ($argv[1]) {
        'guest' => [],
        'shopper' => ['user_id' => 2, 'logged_in' => true, 'role' => 1],
        'admin' => ['user_id' => 1, 'logged_in' => true, 'role' => 0],
        'missing' => ['user_id' => 3, 'logged_in' => true],
    };
    $_SERVER['REQUEST_URI'] = '/Axis/' . $argv[2];
    $router = new App\Helpers\Router();
    $router->registerControllers(__DIR__ . '/../app/controllers');
    $guard = new ReflectionMethod($router, 'checkRouteProtection');
    $guard->invoke($router, $argv[2]);
    echo 'allowed';
    exit;
}

$adminOnly = ['guest' => 401, 'shopper' => 403, 'missing' => 403, 'admin' => 200];
$cases = [
    'api/admin/profile' => $adminOnly,
    'api/admin/account' => $adminOnly,
    'dashboard/metrics' => $adminOnly,
    'product/admin/api/images/list' => $adminOnly,
    'product/api/create' => $adminOnly,
    'order/admin/list' => $adminOnly,
    'reports/low-stock' => $adminOnly,
    'cart/api/add' => ['guest' => 401, 'shopper' => 200, 'admin' => 403],
    'api/banners' => ['guest' => 200],
    'admin/login' => ['guest' => 200],
    'admin/process_login' => ['guest' => 200],
];
$failed = 0;
$total = 0;
foreach ($cases as $route => $checks) {
    foreach ($checks as $identity => $expected) {
        $total++;
        $process = proc_open([PHP_BINARY, __FILE__, $identity, $route], [1 => ['pipe', 'w']], $pipes);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $status = proc_close($process);
        $actual = $output === 'allowed' ? 200 : (json_decode($output, true)['code'] ?? 0);
        if ($status !== 0 || $actual !== $expected) {
            fwrite(STDERR, "FAIL $identity $route expected $expected, got $actual\n");
            $failed++;
        }
    }
}
echo "$total checks, $failed failures\n";
exit($failed === 0 ? 0 : 1);
