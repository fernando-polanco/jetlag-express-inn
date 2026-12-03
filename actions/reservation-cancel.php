<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth_guard.php';

Security::requirePost(true);
$guestUser = AuthGuard::requireGuest(true);

$code = strtoupper(trim((string) ($_POST['code'] ?? '')));
if (preg_match('/^JEX-[A-Z0-9]{6}$/', $code) !== 1) {
    Security::json([
        'ok' => false,
        'error' => 'El código de reserva indicado no es válido.',
    ], 422);
}

$userId = (int) $guestUser['id'];

try {
    Reservation::cancel($code, $userId);
    $updated = Reservation::findOwnedByCode($code, $userId);
} catch (DomainException $e) {
    Security::json([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 422);
} catch (Throwable $e) {
    error_log('reservation-cancel error: ' . $e->getMessage());
    Security::json([
        'ok' => false,
        'error' => 'No fue posible cancelar la reserva en este momento.',
    ], 500);
}

$emailSent = false;
if ($updated !== null && ($updated['status'] ?? '') === 'cancelled') {
    $emailSent = Mailer::sendReservationCancellation($updated);
}

$message = $emailSent
    ? 'La reserva ' . $code . ' fue cancelada correctamente. Enviamos la notificación a '
        . $updated['contact_email'] . '.'
    : 'La reserva ' . $code . ' fue cancelada correctamente, pero no fue posible enviar '
        . 'la notificación por correo.';

Security::json([
    'ok' => true,
    'email_sent' => $emailSent,
    'message' => $message,
    'reservation' => $updated !== null ? Reservation::toPublicArray($updated) : null,
]);
