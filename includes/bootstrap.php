<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/App.php';
require_once __DIR__ . '/../config/config.php';

ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

spl_autoload_register(static function (string $class): void {
    $file = BASE_PATH . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

set_exception_handler(static function (Throwable $e): void {
    error_log((string) $e);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (str_contains($accept, 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Error interno del servidor.']);
        return;
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo APP_DEBUG ? (string) $e : 'Ocurrió un error interno. Inténtalo más tarde.';
});

function e(?string $value): string
{
    return Security::escape($value);
}

function url(string $path = ''): string
{
    return App::url($path);
}

Security::startSession();
Security::sendHeaders();
