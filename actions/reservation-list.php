<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$guestUser = AuthGuard::requireGuest(true);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    Security::json([
        'ok' => false,
        'error' => 'Método no permitido.',
    ], 405);
}

try {
    $rows = Reservation::listByUser((int) $guestUser['id']);
} catch (Throwable $e) {
    error_log('reservation-list error: ' . $e->getMessage());
    Security::json([
        'ok' => false,
        'error' => 'No fue posible consultar tus reservas en este momento.',
    ], 500);
}

$reservations = array_map(
    static fn(array $row): array => Reservation::toPublicArray($row),
    $rows
);

Security::json([
    'ok' => true,
    'count' => count($reservations),
    'reservations' => $reservations,
]);
