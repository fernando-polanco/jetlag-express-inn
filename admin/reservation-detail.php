<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();

$code = strtoupper(trim((string) ($_GET['code'] ?? '')));
$reservation = preg_match('/^JEX-[A-Z0-9]{6}$/', $code) === 1 ? Reservation::findByCode($code) : null;

if ($reservation === null) {
    Security::flash('error', 'La reserva indicada no existe.');
    Security::redirect('/admin/reservations.php');
}

$audit = Reservation::auditLog((int) $reservation['id']);
$isConfirmed = $reservation['status'] === 'confirmed';
$canComplete = $isConfirmed && $reservation['check_in'] <= date('Y-m-d');
$actionLabels = [
    'created' => 'Creada',
    'status_changed' => 'Cambio de estado',
    'updated' => 'Modificada',
];

$pageTitle = 'Reserva ' . $reservation['code'];
$activeNav = 'reservations';
require __DIR__ . '/../includes/admin-header.php';
?>
      <div class="admin-page-header">
        <h1>Reserva <?= e($reservation['code']) ?></h1>
        <a href="reservations.php" class="admin-btn admin-btn--ghost">Volver a reservas</a>
      </div>

      <section class="admin-card">
        <h2>
          Detalle
          <span class="admin-badge is-<?= e($reservation['status']) ?>">
            <?= e(Reservation::STATUS_LABELS[$reservation['status']] ?? $reservation['status']) ?>
          </span>
        </h2>
        <dl class="detail-list">
          <div><dt>Huésped</dt><dd><?= e($reservation['guest_name']) ?></dd></div>
          <div><dt>Correo de la cuenta</dt><dd><?= e($reservation['guest_email']) ?></dd></div>
          <div><dt>Correo de contacto</dt><dd><?= e($reservation['contact_email']) ?></dd></div>
          <div><dt>Habitación</dt><dd><?= e($reservation['room_name']) ?> (<?= e($reservation['room_type_name']) ?>)</dd></div>
          <div><dt>Llegada</dt><dd><?= e(Reservation::formatDate($reservation['check_in'])) ?></dd></div>
          <div><dt>Salida</dt><dd><?= e(Reservation::formatDate($reservation['check_out'])) ?></dd></div>
          <div><dt>Noches</dt><dd><?= e((string) $reservation['nights']) ?></dd></div>
          <div><dt>Huéspedes</dt><dd><?= e((string) $reservation['adults']) ?> adulto(s), <?= e((string) $reservation['children']) ?> niño(s)</dd></div>
          <div><dt>Registrada</dt><dd><?= e($reservation['created_at']) ?></dd></div>
          <div><dt>Último correo de confirmación</dt><dd><?= e($reservation['confirmation_sent_at'] ?? ($isConfirmed ? 'Pendiente de envío' : 'Sin enviar')) ?></dd></div>
        </dl>

        <?php if ($isConfirmed) : ?>
          <div class="form-actions">
            <form method="post" action="../actions/admin-reservation-resend.php">
              <?= Security::csrfField() ?>
              <input type="hidden" name="code" value="<?= e($reservation['code']) ?>">
              <button type="submit" class="admin-btn admin-btn--ghost">Reenviar confirmación</button>
            </form>
            <?php if ($canComplete) : ?>
              <form method="post" action="../actions/admin-reservation-status.php"
                data-confirm="¿Marcar la reserva como finalizada?">
                <?= Security::csrfField() ?>
                <input type="hidden" name="code" value="<?= e($reservation['code']) ?>">
                <input type="hidden" name="status" value="completed">
                <button type="submit" class="admin-btn admin-btn--primary">Marcar finalizada</button>
              </form>
            <?php endif; ?>
            <form method="post" action="../actions/admin-reservation-status.php"
              data-confirm="¿Cancelar la reserva? Se notificará al huésped por correo.">
              <?= Security::csrfField() ?>
              <input type="hidden" name="code" value="<?= e($reservation['code']) ?>">
              <input type="hidden" name="status" value="cancelled">
              <button type="submit" class="admin-btn admin-btn--danger">Cancelar reserva</button>
            </form>
          </div>
        <?php endif; ?>
      </section>

      <section class="admin-card">
        <h2>Historial</h2>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Fecha</th>
                <th scope="col">Evento</th>
                <th scope="col">Detalle</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($audit as $entry) : ?>
                <tr>
                  <td><?= e($entry['changed_at']) ?></td>
                  <td><?= e($actionLabels[$entry['action']] ?? $entry['action']) ?></td>
                  <td><?= e($entry['details']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
