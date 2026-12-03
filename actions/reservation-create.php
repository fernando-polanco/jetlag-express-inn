<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth_guard.php';

Security::requirePost(true);
$guestUser = AuthGuard::requireGuest(true);

$rawRoomId = trim((string) ($_POST['room_id'] ?? ''));
$rawCheckIn = trim((string) ($_POST['checkin'] ?? ''));
$rawCheckOut = trim((string) ($_POST['checkout'] ?? ''));
$rawAdults = trim((string) ($_POST['adults'] ?? ''));
$rawChildren = isset($_POST['children']) && trim((string) $_POST['children']) !== ''
    ? trim((string) $_POST['children'])
    : '0';
$contactEmail = trim((string) ($_POST['contact_email'] ?? ''));

$errors = [];
$roomId = filter_var($rawRoomId, FILTER_VALIDATE_INT);
if ($roomId === false || $roomId < 1) {
    $errors['room_id'] = 'Selecciona una habitación válida.';
}

$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$checkIn = Reservation::parseDate($rawCheckIn);
$checkOut = Reservation::parseDate($rawCheckOut);

if ($rawCheckIn === '') {
    $errors['checkin'] = 'Selecciona la fecha de llegada.';
} elseif ($checkIn === null) {
    $errors['checkin'] = 'La fecha de llegada no es válida.';
} elseif ($checkIn < $today) {
    $errors['checkin'] = 'La fecha de llegada no puede ser anterior a hoy.';
}

if ($rawCheckOut === '') {
    $errors['checkout'] = 'Selecciona la fecha de salida.';
} elseif ($checkOut === null) {
    $errors['checkout'] = 'La fecha de salida no es válida.';
} elseif ($checkIn !== null) {
    if ($checkOut <= $checkIn) {
        $errors['checkout'] = 'La salida debe ser posterior a la llegada.';
    } else {
        $nights = (int) (new DateTimeImmutable($checkIn))
            ->diff(new DateTimeImmutable($checkOut))
            ->days;
        if ($nights > 30) {
            $errors['checkout'] = 'La estancia máxima es de 30 noches.';
        }
    }
}

$adults = filter_var($rawAdults, FILTER_VALIDATE_INT);
if ($rawAdults === '') {
    $errors['adults'] = 'Indica el número de adultos.';
} elseif ($adults === false || $adults < 1 || $adults > 10) {
    $errors['adults'] = 'Debe haber entre 1 y 10 adultos.';
}

$children = filter_var($rawChildren, FILTER_VALIDATE_INT);
if ($children === false || $children < 0 || $children > 10) {
    $errors['children'] = 'El número de niños debe ser un entero entre 0 y 10.';
}

if (
    $adults !== false
    && $children !== false
    && $adults >= 1
    && $children >= 0
    && ($adults + $children) > 10
) {
    $errors['adults'] = 'El total de huéspedes no puede superar 10.';
}

if (
    $contactEmail === ''
    || mb_strlen($contactEmail) > 190
    || filter_var($contactEmail, FILTER_VALIDATE_EMAIL) === false
) {
    $errors['contact_email'] = 'Ingresa un correo electrónico de contacto válido.';
}

if ($errors !== []) {
    Security::json([
        'ok' => false,
        'error' => 'Revisa los campos marcados antes de enviar tu reserva.',
        'errors' => $errors,
    ], 422);
}

$userId = (int) $guestUser['id'];

try {
    $code = Reservation::create(
        $userId,
        $roomId,
        $checkIn,
        $checkOut,
        $adults,
        $children,
        $contactEmail
    );
    $created = Reservation::findOwnedByCode($code, $userId);
} catch (DomainException $e) {
    Security::json([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 422);
} catch (Throwable $e) {
    error_log('reservation-create error: ' . $e->getMessage());
    Security::json([
        'ok' => false,
        'error' => 'No fue posible registrar la reserva en este momento.',
    ], 500);
}

if ($created === null) {
    Security::json([
        'ok' => false,
        'error' => 'La reserva fue creada pero no pudo recuperarse su detalle.',
    ], 500);
}

$emailSent = false;
if (($created['status'] ?? '') === 'confirmed' && empty($created['confirmation_sent_at'])) {
    $emailSent = Mailer::sendReservationConfirmation($created);
    if ($emailSent) {
        try {
            Reservation::markNotified($code);
            $refreshed = Reservation::findOwnedByCode($code, $userId);
            if ($refreshed !== null) {
                $created = $refreshed;
            }
        } catch (Throwable $e) {
            error_log('reservation-create markNotified error: ' . $e->getMessage());
        }
    }
}

$message = $emailSent
    ? 'Tu reserva quedó confirmada con el código ' . $code
        . '. Enviamos la confirmación a ' . $created['contact_email'] . '.'
    : 'Tu reserva quedó confirmada con el código ' . $code
        . ', pero no fue posible enviar el correo de confirmación en este momento. '
        . 'Puedes descargar tu comprobante aquí o solicitar el reenvío con el hotel.';

Security::json([
    'ok' => true,
    'email_sent' => $emailSent,
    'message' => $message,
    'reservation' => Reservation::toPublicArray($created),
], 201);
