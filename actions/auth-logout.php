<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
$requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
$expectsJson = str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest';

Security::requirePost($expectsJson);
Security::logout();

if ($expectsJson) {
    Security::json([
        'ok' => true,
        'message' => 'Cerraste sesión correctamente.',
        'redirect' => App::url('/login.php'),
    ]);
}

Security::flash('success', 'Cerraste sesión correctamente.');
Security::redirect('/login.php');
