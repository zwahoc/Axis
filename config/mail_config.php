<?php
// Mail Configuration
// Credentials are loaded from .env file (NEVER commit .env to Git!)

// Load environment variables from .env file
$env_file = __DIR__ . '/../.env';
if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Set as environment variable
            if (!empty($key) && !isset($_ENV[$key])) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

return [
    'smtp_host' => $_ENV['MAIL_SMTP_HOST'] ?? getenv('MAIL_SMTP_HOST') ?? 'smtp.gmail.com',
    'smtp_port' => (int)($_ENV['MAIL_SMTP_PORT'] ?? getenv('MAIL_SMTP_PORT') ?? 587),
    'smtp_username' => $_ENV['MAIL_SMTP_USERNAME'] ?? getenv('MAIL_SMTP_USERNAME') ?? '',
    'smtp_password' => $_ENV['MAIL_SMTP_PASSWORD'] ?? getenv('MAIL_SMTP_PASSWORD') ?? '',
    'from_email' => $_ENV['MAIL_FROM_EMAIL'] ?? getenv('MAIL_FROM_EMAIL') ?? '',
    'from_name' => $_ENV['MAIL_FROM_NAME'] ?? getenv('MAIL_FROM_NAME') ?? 'AXIS Support',
];
