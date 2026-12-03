<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth_guard.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    Security::json(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$user = AuthGuard::currentActiveUser();
$isGuest = $user !== null && ($user['role'] ?? '') === 'guest';

if (!$isGuest) {
    Security::json([
        'ok' => true,
        'authenticated' => false,
        'user' => null,
    ]);
}

Security::json([
    'ok' => true,
    'authenticated' => true,
    'user' => [
        'name' => (string) $user['name'],
        'email' => (string) $user['email'],
        'role' => (string) $user['role'],
        'avatar_path' => isset($user['avatar_path']) && is_string($user['avatar_path'])
            && $user['avatar_path'] !== ''
            ? $user['avatar_path']
            : null,
    ],
]);
