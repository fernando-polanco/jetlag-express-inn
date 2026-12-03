<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();
Security::requirePost();

$code = strtoupper(trim((string) ($_POST['code'] ?? '')));
$reservation = preg_match('/^JEX-[A-Z0-9]{6}$/', $code) === 1
    ? Reservation::findByCode($code)
    : null;

if ($reservation === null) {
    Security::flash('error', 'La reserva indicada no existe.');
    Security::redirect('/admin/reservations.php');
}

if ($reservation['status'] !== 'confirmed') {
    Security::flash('error', 'Solo se puede reenviar la confirmación de reservas confirmadas.');
} elseif (Mailer::sendReservationConfirmation($reservation)) {
    Reservation::markNotified($code);
    Security::flash('success', 'Confirmación enviada a ' . $reservation['contact_email'] . '.');
} else {
    Security::flash('error', 'No fue posible enviar el correo. Revisa la configuración SMTP.');
}

Security::redirect('/admin/reservation-detail.php?code=' . rawurlencode($code));
