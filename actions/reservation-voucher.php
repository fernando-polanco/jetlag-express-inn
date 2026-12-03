<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$guestUser = AuthGuard::requireGuest(false);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    exit('Método no permitido.');
}

$code = strtoupper(trim((string) ($_GET['code'] ?? '')));
if (preg_match('/^JEX-[A-Z0-9]{6}$/', $code) !== 1) {
    http_response_code(404);
    exit('Comprobante no encontrado.');
}

$reservation = Reservation::findOwnedByCode($code, (int) $guestUser['id']);
if ($reservation === null) {
    http_response_code(404);
    exit('Comprobante no encontrado.');
}

$status = (string) $reservation['status'];
$statusLabel = Reservation::STATUS_LABELS[$status] ?? $status;
$nights = (int) $reservation['nights'];
$nightsText = $nights === 1 ? '1 noche' : $nights . ' noches';
$adults = (int) $reservation['adults'];
$children = (int) $reservation['children'];
$guestsText = ($adults === 1 ? '1 adulto' : $adults . ' adultos')
    . ($children > 0 ? ', ' . ($children === 1 ? '1 niño' : $children . ' niños') : '');
$checkInText = Reservation::formatDate((string) $reservation['check_in']);
$checkOutText = Reservation::formatDate((string) $reservation['check_out']);
$createdAtRaw = (string) ($reservation['created_at'] ?? '');
$createdAtObj = $createdAtRaw !== '' ? date_create_immutable($createdAtRaw) : false;
$createdAtText = $createdAtObj !== false ? $createdAtObj->format('d/m/Y H:i') : $createdAtRaw;

$pillColor = '#2e7d32';
if ($status === 'cancelled') {
    $pillColor = '#c62828';
} elseif ($status === 'completed') {
    $pillColor = '#5a5d66';
}

header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="comprobante-' . $code . '.html"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Comprobante <?= e($code) ?> | Jetlag Express Inn</title>
  <style>
    @page { margin: 1.5cm; size: auto; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      background: #f7f8fa;
      color: #282834;
      font-family: 'Segoe UI', Arial, sans-serif;
      line-height: 1.5;
      padding: 24px 16px;
    }
    .voucher {
      background: #fff;
      border: 1px solid #d9dce1;
      border-top: 6px solid #7fc142;
      border-radius: 8px;
      margin: 0 auto;
      max-width: 720px;
      padding: 32px;
    }
    .voucher-header {
      border-bottom: 1px solid #d9dce1;
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
      justify-content: space-between;
      margin-bottom: 24px;
      padding-bottom: 18px;
    }
    .hotel-name { color: #282834; font-size: 24px; font-weight: 700; }
    .hotel-meta { color: #5a5d66; font-size: 13px; margin-top: 4px; }
    .voucher-badge-wrap { text-align: right; }
    .voucher-title {
      color: #5a5d66;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.6px;
      text-transform: uppercase;
    }
    .voucher-code { color: #282834; font-size: 20px; font-weight: 700; margin: 2px 0 6px; }
    .status-pill {
      border: 1px solid <?= e($pillColor) ?>;
      border-radius: 999px;
      color: <?= e($pillColor) ?>;
      display: inline-block;
      font-size: 12px;
      font-weight: 600;
      padding: 2px 10px;
      text-transform: uppercase;
    }
    .section-title { color: #282834; font-size: 15px; font-weight: 600; margin: 20px 0 10px; }
    .details { border: 1px solid #d9dce1; border-radius: 6px; padding: 4px 16px; }
    .row {
      border-bottom: 1px solid #d9dce1;
      display: flex;
      gap: 16px;
      justify-content: space-between;
      padding: 10px 0;
    }
    .row:last-child { border-bottom: none; }
    .row dt { color: #5a5d66; font-size: 13px; }
    .row dd { color: #282834; font-size: 14px; font-weight: 600; text-align: right; }
    .voucher-footer {
      border-top: 1px solid #d9dce1;
      color: #5a5d66;
      font-size: 12px;
      margin-top: 24px;
      padding-top: 14px;
      text-align: center;
    }
    @media print {
      body { background: #fff; padding: 0; }
      .voucher { border-left: none; border-right: none; border-bottom: none; border-radius: 0; max-width: none; padding: 0; }
    }
  </style>
</head>
<body>
  <main class="voucher">
    <header class="voucher-header">
      <div>
        <h1 class="hotel-name">Jetlag Express Inn</h1>
        <p class="hotel-meta">C. 15 410, Paseos de Chenkú, 97219 Mérida, Yucatán.</p>
        <p class="hotel-meta">Tel: +52 (999) 657 5243 · contacto@jetlagexpressinn.com</p>
      </div>
      <div class="voucher-badge-wrap">
        <p class="voucher-title">Comprobante de Reserva</p>
        <p class="voucher-code"><?= e($code) ?></p>
        <span class="status-pill"><?= e($statusLabel) ?></span>
      </div>
    </header>

    <h2 class="section-title">Detalles de la Estancia</h2>
    <dl class="details">
      <div class="row"><dt>Titular</dt><dd><?= e((string) $reservation['guest_name']) ?></dd></div>
      <div class="row"><dt>Habitación</dt><dd><?= e((string) $reservation['room_name']) ?></dd></div>
      <div class="row"><dt>Tipo de habitación</dt><dd><?= e((string) $reservation['room_type_name']) ?></dd></div>
      <div class="row"><dt>Fecha de llegada</dt><dd><?= e($checkInText) ?></dd></div>
      <div class="row"><dt>Fecha de salida</dt><dd><?= e($checkOutText) ?></dd></div>
      <div class="row"><dt>Duración</dt><dd><?= e($nightsText) ?></dd></div>
      <div class="row"><dt>Huéspedes</dt><dd><?= e($guestsText) ?></dd></div>
      <div class="row"><dt>Correo de contacto</dt><dd><?= e((string) $reservation['contact_email']) ?></dd></div>
      <div class="row"><dt>Fecha de registro</dt><dd><?= e($createdAtText) ?></dd></div>
    </dl>

    <footer class="voucher-footer">
      <p>Presenta este comprobante y una identificación oficial al momento de tu check-in.</p>
    </footer>
  </main>
</body>
</html>
