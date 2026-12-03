<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();
Security::requirePost();

$code = strtoupper(trim((string) ($_POST['code'] ?? '')));
$status = (string) ($_POST['status'] ?? '');
$detailUrl = '/admin/reservation-detail.php?code=' . rawurlencode($code);

if (preg_match('/^JEX-[A-Z0-9]{6}$/', $code) !== 1 || !in_array($status, ['completed', 'cancelled'], true)) {
    Security::flash('error', 'La solicitud no es válida.');
    Security::redirect('/admin/reservations.php');
}

try {
    Reservation::setStatus($code, $status);
} catch (DomainException $e) {
    Security::flash('error', $e->getMessage());
    Security::redirect($detailUrl);
}

if ($status === 'cancelled') {
    $reservation = Reservation::findByCode($code);
    $sent = $reservation !== null && Mailer::sendReservationCancellation($reservation);
    Security::flash(
        'success',
        'Reserva cancelada. ' . ($sent
            ? 'Se notificó al huésped por correo.'
            : 'No fue posible enviar el correo de notificación.')
    );
} else {
    Security::flash('success', 'Reserva marcada como finalizada.');
}

Security::redirect($detailUrl);
