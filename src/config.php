<?php
declare(strict_types=1);

function zarechie_base_path(string $path = ''): string
{
    $base = dirname(__DIR__);
    return $path === '' ? $base : $base . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
}

function zarechie_storage_path(string $path = ''): string
{
    $base = zarechie_base_path('storage');
    return $path === '' ? $base : $base . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
}

function zarechie_load_env(): void
{
    static $loaded = false;

    if ($loaded) {
        return;
    }

    $loaded = true;
    $envPath = zarechie_base_path('.env');

    $autoload = zarechie_base_path('vendor/autoload.php');
    if (is_file($autoload)) {
        require_once $autoload;
    }

    if (class_exists(\Dotenv\Dotenv::class) && is_file($envPath)) {
        \Dotenv\Dotenv::createImmutable(zarechie_base_path())->safeLoad();
        return;
    }

    if (!is_file($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        $value = trim($value, "\"'");

        if ($key !== '' && getenv($key) === false && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv($key . '=' . $value);
        }
    }
}

function zarechie_env(string $key, ?string $default = null): ?string
{
    zarechie_load_env();

    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return (string) $value;
}

function zarechie_bool_env(string $key, bool $default = false): bool
{
    $value = zarechie_env($key);
    if ($value === null) {
        return $default;
    }

    return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
}

function zarechie_int_env(string $key, int $default): int
{
    $value = zarechie_env($key);
    if ($value === null || !preg_match('/^-?\d+$/', $value)) {
        return $default;
    }

    return (int) $value;
}

function zarechie_config(): array
{
    static $config;

    if (is_array($config)) {
        return $config;
    }

    date_default_timezone_set(zarechie_env('APP_TIMEZONE', 'Europe/Moscow') ?? 'Europe/Moscow');

    $config = [
        'app' => [
            'env' => zarechie_env('APP_ENV', 'production'),
            'debug' => zarechie_bool_env('APP_DEBUG', false),
            'secret' => zarechie_env('APP_SECRET', 'change-this-long-random-secret'),
            'site_url' => rtrim(zarechie_env('SITE_URL', 'https://example.com') ?? 'https://example.com', '/'),
        ],
        'business' => [
            'name' => zarechie_env('BUSINESS_NAME', 'Заречье'),
            'phone' => zarechie_env('BUSINESS_PHONE', '+7 (965) 380-81-43'),
            'email' => zarechie_env('BUSINESS_EMAIL', 'leads@example.com'),
        ],
        'mail' => [
            'enabled' => zarechie_bool_env('MAIL_ENABLED', false),
            'host' => zarechie_env('MAIL_HOST', ''),
            'port' => zarechie_int_env('MAIL_PORT', 587),
            'username' => zarechie_env('MAIL_USERNAME', ''),
            'password' => zarechie_env('MAIL_PASSWORD', ''),
            'encryption' => zarechie_env('MAIL_ENCRYPTION', 'tls'),
            'from' => zarechie_env('MAIL_FROM', 'leads@example.com'),
            'from_name' => zarechie_env('MAIL_FROM_NAME', 'Сайт Заречье'),
            'to' => zarechie_env('MAIL_TO', 'service@example.com'),
        ],
        'telegram' => [
            'enabled' => zarechie_bool_env('TELEGRAM_ENABLED', false),
            'bot_token' => zarechie_env('TELEGRAM_BOT_TOKEN', ''),
            'chat_id' => zarechie_env('TELEGRAM_CHAT_ID', ''),
        ],
        'crm' => [
            'enabled' => zarechie_bool_env('CRM_ENABLED', false),
            'webhook_url' => zarechie_env('CRM_WEBHOOK_URL', ''),
            'webhook_secret' => zarechie_env('CRM_WEBHOOK_SECRET', ''),
        ],
        'storage' => [
            'save_leads' => zarechie_bool_env('SAVE_LEADS', true),
        ],
        'rate_limit' => [
            'max' => zarechie_int_env('RATE_LIMIT_MAX', 5),
            'window' => zarechie_int_env('RATE_LIMIT_WINDOW', 900),
        ],
    ];

    return $config;
}

function zarechie_log_error(string $message, array $context = []): void
{
    $dir = zarechie_storage_path('logs');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $record = [
        'time' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM),
        'message' => $message,
        'context' => $context,
    ];

    $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($line !== false) {
        file_put_contents($dir . DIRECTORY_SEPARATOR . 'app.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
