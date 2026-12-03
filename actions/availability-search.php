<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    Security::json([
        'ok' => false,
        'error' => 'Método no permitido.',
    ], 405);
}

$rawCheckIn = trim((string) ($_GET['checkin'] ?? ''));
$rawCheckOut = trim((string) ($_GET['checkout'] ?? ''));
$rawAdults = trim((string) ($_GET['adults'] ?? ''));
$rawChildren = isset($_GET['children']) && trim((string) $_GET['children']) !== ''
    ? trim((string) $_GET['children'])
    : '0';

$errors = [];
$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$checkIn = Reservation::parseDate($rawCheckIn);
$checkOut = Reservation::parseDate($rawCheckOut);

if ($rawCheckIn === '') {
    $errors[] = 'Selecciona la fecha de llegada.';
} elseif ($checkIn === null) {
    $errors[] = 'La fecha de llegada no es válida.';
} elseif ($checkIn < $today) {
    $errors[] = 'La fecha de llegada no puede ser anterior a hoy.';
}

$nights = 0;
if ($rawCheckOut === '') {
    $errors[] = 'Selecciona la fecha de salida.';
} elseif ($checkOut === null) {
    $errors[] = 'La fecha de salida no es válida.';
} elseif ($checkIn !== null) {
    if ($checkOut <= $checkIn) {
        $errors[] = 'La salida debe ser posterior a la llegada.';
    } else {
        $start = new DateTimeImmutable($checkIn);
        $end = new DateTimeImmutable($checkOut);
        $nights = (int) $start->diff($end)->days;
        if ($nights > 30) {
            $errors[] = 'La estancia máxima es de 30 noches.';
        }
    }
}

$adults = filter_var($rawAdults, FILTER_VALIDATE_INT);
if ($rawAdults === '') {
    $errors[] = 'Indica el número de adultos.';
} elseif ($adults === false || $adults < 1 || $adults > 10) {
    $errors[] = 'El número de adultos debe ser un entero entre 1 y 10.';
}

$children = filter_var($rawChildren, FILTER_VALIDATE_INT);
if ($children === false || $children < 0 || $children > 10) {
    $errors[] = 'El número de niños debe ser un entero entre 0 y 10.';
}

if ($adults !== false && $children !== false && $adults >= 1 && $children >= 0) {
    $totalGuests = $adults + $children;
    if ($totalGuests > 10) {
        $errors[] = 'El total de huéspedes no puede superar 10.';
    }
} else {
    $totalGuests = 0;
}

if ($errors !== []) {
    Security::json([
        'ok' => false,
        'error' => 'Algunos criterios de búsqueda no son válidos.',
        'errors' => $errors,
    ], 422);
}

try {
    $availableRooms = Room::availableRooms($checkIn, $checkOut, $totalGuests);
} catch (DomainException $e) {
    Security::json([
        'ok' => false,
        'error' => $e->getMessage(),
        'errors' => [$e->getMessage()],
    ], 422);
} catch (Throwable $e) {
    error_log('availability-search error: ' . $e->getMessage());
    Security::json([
        'ok' => false,
        'error' => 'No fue posible consultar la disponibilidad en este momento.',
    ], 500);
}

$rooms = array_map(static function (array $room): array {
    $imageFile = trim((string) ($room['image_path'] ?? ''));
    if ($imageFile === '') {
        $imageFile = 'room-1.png';
    }

    return [
        'id' => (int) $room['id'],
        'slug' => (string) $room['slug'],
        'name' => (string) $room['name'],
        'room_type_id' => (int) $room['room_type_id'],
        'room_type_name' => (string) $room['room_type_name'],
        'capacity' => (int) $room['capacity'],
        'description' => (string) ($room['description'] ?? ''),
        'image_path' => $imageFile,
        'image_url' => url('assets/images/rooms/' . $imageFile),
    ];
}, $availableRooms);

Security::json([
    'ok' => true,
    'criteria' => [
        'checkin' => $checkIn,
        'checkout' => $checkOut,
        'nights' => $nights,
        'adults' => $adults,
        'children' => $children,
        'total_guests' => $totalGuests,
    ],
    'count' => count($rooms),
    'rooms' => $rooms,
]);
