<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin(true);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    Security::json(['error' => 'Método no permitido.'], 405);
}

$term = (string) ($_GET['q'] ?? '');
$typeId = (int) filter_var($_GET['type'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$status = (string) ($_GET['status'] ?? '');

$rooms = array_map(static function (array $room): array {
    return [
        'id' => (int) $room['id'],
        'name' => $room['name'],
        'slug' => $room['slug'],
        'room_type_name' => $room['room_type_name'],
        'capacity' => (int) $room['capacity'],
        'image' => $room['image_path'],
        'is_active' => (int) $room['is_active'] === 1,
    ];
}, Room::search($term, $typeId, $status));

Security::json(['count' => count($rooms), 'rooms' => $rooms]);
