<?php

namespace App\Helpers;

use ReflectionClass;
use ReflectionMethod;
use App\Helpers\Attributes\Route;

class Router
{
    private array $routes = [];
    private array $protectedRoutes = [];

    public function registerControllers(string $controllerDir): void
    {
        // Load protected routes configuration
        $protectedRoutesConfig = __DIR__ . '/../../config/protected-routes.php';
        if (file_exists($protectedRoutesConfig)) {
            $this->protectedRoutes = require $protectedRoutesConfig;
        }

        foreach (glob($controllerDir . '/*.php') as $file) {
            require_once $file;
            $className = 'App\\Controllers\\' . basename($file, '.php');
            if (!class_exists($className))
                continue;

            $refClass = new ReflectionClass($className);
            foreach ($refClass->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getAttributes(Route::class) as $attr) {
                    $route = $attr->newInstance();
                    $this->routes[$route->method][$route->path] = [
                        'controller' => $className,
                        'action' => $method->getName()
                    ];
                }
            }
        }
    }

    public function dispatch(): void
    {
        // Get the request URI and trim slashes
        $uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

        // Remove project folder prefix (like "Axis/")
        $baseFolder = basename(dirname(__DIR__, 2)); // should be "Axis"

        // Redirect /Axis or /Axis/ to /Axis/home
        if ($uri === $baseFolder) {
            header("Location: /{$baseFolder}/home");
            exit;
        }

        if (str_starts_with($uri, $baseFolder . '/')) {
            $uri = substr($uri, strlen($baseFolder) + 1);
        }

        // Detect HTTP request method
        $method = $_SERVER['REQUEST_METHOD'];

        // First try exact match
        if (isset($this->routes[$method][$uri])) {
            $route = $this->routes[$method][$uri];
            $matches = [];
        } else {
            // Try regex pattern matching
            $route = null;
            $matches = [];

            if (isset($this->routes[$method])) {
                foreach ($this->routes[$method] as $pattern => $routeData) {
                    // Convert route pattern to regex if it contains regex characters
                    if (preg_match('/[()[\]{}*+?.|\\\\^$]/', $pattern)) {
                        $regex = '#^' . $pattern . '$#';
                        if (preg_match($regex, $uri, $matches)) {
                            $route = $routeData;
                            // Remove the full match from matches array, keep only captured groups
                            array_shift($matches);
                            break;
                        }
                    }
                }
            }

            // If no match found, show 404
            if (!$route) {
                require_once __DIR__ . '/../../pages/error/404.php';
                return;
            }
        }

        // Check if route requires authentication/authorization
        $this->checkRouteProtection($uri);

        $controller = new $route['controller']();
        $action = $route['action'];

        $refMethod = new ReflectionMethod($controller, $action);

        // Determine input data based on content type and request method
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $inputData = [];

        if (stripos($contentType, 'application/json') !== false) {
            // Parse JSON payload from php://input
            $rawInput = file_get_contents('php://input');
            $jsonData = json_decode($rawInput, true);
            $inputData = is_array($jsonData) ? $jsonData : [];
        } elseif ($method === 'POST') {
            $inputData = $_POST;
        } else {
            $inputData = $_GET;
        }

        $args = [];
        $matchIndex = 0; // Track which regex match we're using

        foreach ($refMethod->getParameters() as $param) {
            $name = $param->getName();

            // If parameter name is "data" and expects an array or no type, pass all input data
            $paramType = $param->getType();
            $isArrayType = $paramType && $paramType->allowsNull() === false && $paramType->getName() === 'array';
            if ($name === 'data' && ($paramType === null || $isArrayType)) {
                $args[] = $inputData;
                continue;
            }

            // First check if we have a captured group from regex match
            if (isset($matches[$matchIndex])) {
                $args[] = $matches[$matchIndex];
                $matchIndex++;
                continue;
            }

            // Map specific parameters from input data if available
            if (array_key_exists($name, $inputData)) {
                $args[] = $inputData[$name];
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } else {
                // Missing required parameter, show 404 error
                require_once __DIR__ . '/../../pages/error/404.php';
                return;
            }
        }

        $refMethod->invokeArgs($controller, $args);
    }

    /**
     * Check if the current route requires protection and validate session/role
     */
    private function checkRouteProtection(string $uri): void
    {
        foreach ($this->protectedRoutes as $pattern => $requirements) {
            if ($this->matchRoutePattern($uri, $pattern)) {
                $this->validateProtection($requirements);
                return; // Stop after first match
            }
        }
    }

    /**
     * Match a URI against a route pattern (supports wildcards)
     */
    private function matchRoutePattern(string $uri, string $pattern): bool
    {
        // Convert wildcard pattern to regex
        $regex = str_replace(
            ['*', '/'],
            ['.*', '\/'],
            $pattern
        );
        $regex = "#^{$regex}$#";

        return preg_match($regex, $uri) === 1;
    }

    /**
     * Validate session and role requirements
     */
    private function validateProtection(array $requirements): void
    {
        // Start session if not already started (with secure params)
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_lifetime' => 0,
                'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true
            ]);
        }

        // Check if session is required
        if (!empty($requirements['session'])) {
            // Check both user_id and logged_in flag for better security
            if (!isset($_SESSION['user_id']) || empty($_SESSION['logged_in'])) {
                $this->handleUnauthorized('Authentication required. Please log in.', 401);
            }
        }

        // Role 0 is the administrator. Check presence, not truthiness.
        if (array_key_exists('role', $requirements)) {
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== $requirements['role']) {
                $this->handleUnauthorized('Unauthorized access. Insufficient permissions.', 403);
            }
        }

        // Check if user has one of the allowed roles
        if (!empty($requirements['roles']) && is_array($requirements['roles'])) {
            if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $requirements['roles'], true)) {
                $allowedRoles = implode(', ', $requirements['roles']);
                $this->handleUnauthorized("Unauthorized access. Required role: {$allowedRoles}", 403);
            }
        }
    }

    /**
     * Handle unauthorized access - redirect to login/unauthorized page for HTML requests,
     * return JSON for API requests
     */
    private function handleUnauthorized(string $message, int $code): void
    {
        $uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

        // Remove project folder prefix
        $baseFolder = basename(dirname(__DIR__, 2));
        if (str_starts_with($uri, $baseFolder . '/')) {
            $uri = substr($uri, strlen($baseFolder) + 1);
        }

        // Detect if this is a JSON API request vs HTML page request
        // JSON endpoints include:
        // 1. Routes with 'api/' or 'api' prefix
        // 2. Admin JSON endpoints: order/admin/*, promo/admin/*, payment/*, reports/*
        // 3. Routes with JSON-specific patterns (create, update, delete, list, detail, etc.)
        $isApiRequest = str_contains($uri, 'api/')
            || str_starts_with($uri, 'api')
            || preg_match('#^(order|promo)/admin/#', $uri)
            || preg_match('#^payment/(list|detail|create-checkout|api)#', $uri)
            || $uri === 'dashboard/metrics'
            || str_starts_with($uri, 'reports/');

        if ($isApiRequest) {
            // API request - return JSON error
            http_response_code($code);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => $message,
                'code' => $code
            ]);
            exit;
        } else {
            // Page request - redirect to unauthorized page or login
            $_SESSION['auth_error'] = $message;

            if ($code === 401) {
                // Not logged in - redirect to login page
                $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
                $loginPage = str_contains($uri, 'admin') ? '/Axis/admin/login' : '/Axis/auth/login';
                header("Location: $loginPage");
            } else {
                // Logged in but insufficient permissions
                // Set appropriate error message based on role
                if (isset($_SESSION['role']) && (int)$_SESSION['role'] === 0) {
                    // Admin trying to access user page
                    $_SESSION['auth_error'] = 'Access Denied: You are not allowed to access the user interface. Please use the admin dashboard only.';
                } elseif (isset($_SESSION['role']) && (int)$_SESSION['role'] === 1) {
                    // User trying to access admin page
                    $_SESSION['auth_error'] = 'Access Denied: You do not have permission to access admin pages.';
                }
                // Show unauthorized error page
                header('Location: /Axis/pages/error/unauthorized.php');
            }
            exit;
        }
    }
}
