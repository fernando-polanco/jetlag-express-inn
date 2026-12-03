<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin(true);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    Security::json([
        'ok' => false,
        'error' => 'Método no permitido.',
    ], 405);
}

$term = trim((string) ($_GET['q'] ?? ''));
$rawType = trim((string) ($_GET['type'] ?? ''));
$typeId = 0;
if ($rawType !== '') {
    $parsedType = filter_var($rawType, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($parsedType === false) {
        Security::json([
            'ok' => false,
            'error' => 'El tipo de habitación indicado no es válido.',
        ], 422);
    }
    $typeId = (int) $parsedType;
}

$status = trim((string) ($_GET['status'] ?? ''));
if ($status !== '' && !in_array($status, ['active', 'inactive'], true)) {
    Security::json([
        'ok' => false,
        'error' => 'El estado indicado no es válido.',
    ], 422);
}

try {
    $rows = Room::search($term, $typeId, $status);
} catch (Throwable $e) {
    error_log('admin-room-search error: ' . $e->getMessage());
    Security::json([
        'ok' => false,
        'error' => 'No fue posible consultar las habitaciones en este momento.',
    ], 500);
}

$rooms = array_map(static function (array $room): array {
    return [
        'id' => (int) $room['id'],
        'name' => (string) $room['name'],
        'slug' => (string) $room['slug'],
        'room_type_name' => (string) $room['room_type_name'],
        'capacity' => (int) $room['capacity'],
        'image' => $room['image_path'] !== null ? (string) $room['image_path'] : null,
        'is_active' => (int) $room['is_active'] === 1,
    ];
}, $rows);

Security::json([
    'ok' => true,
    'count' => count($rooms),
    'rooms' => $rooms,
]);
