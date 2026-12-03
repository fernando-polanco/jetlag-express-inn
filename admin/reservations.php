<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();

$term = trim((string) ($_GET['q'] ?? ''));
$status = isset(Reservation::STATUS_LABELS[$_GET['status'] ?? '']) ? (string) $_GET['status'] : '';
$from = Reservation::parseDate(isset($_GET['from']) ? (string) $_GET['from'] : null);
$to = Reservation::parseDate(isset($_GET['to']) ? (string) $_GET['to'] : null);
$reservations = Reservation::search($term, $status, $from, $to);
$exportQuery = http_build_query([
    'q' => $term,
    'status' => $status,
    'from' => $from ?? '',
    'to' => $to ?? '',
]);

$pageTitle = 'Reservas';
$activeNav = 'reservations';
require __DIR__ . '/../includes/admin-header.php';
?>
      <div class="admin-page-header">
        <h1>Reservas</h1>
        <a href="../actions/admin-reservations-export.php?<?= e($exportQuery) ?>" class="admin-btn admin-btn--primary">
          <span class="material-symbols-outlined" aria-hidden="true">download</span>
          Descargar CSV
        </a>
      </div>

      <section class="admin-card">
        <form method="get" action="reservations.php" class="filter-form">
          <div class="form-group">
            <label for="res-q">Buscar</label>
            <input type="search" id="res-q" name="q" class="form-input" value="<?= e($term) ?>"
              maxlength="100" placeholder="Código, huésped, correo o habitación">
          </div>
          <div class="form-group">
            <label for="res-status">Estado</label>
            <select id="res-status" name="status" class="form-input">
              <option value="">Todos</option>
              <?php foreach (Reservation::STATUS_LABELS as $key => $label) : ?>
                <option value="<?= e($key) ?>"<?= $status === $key ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="res-from">Llegada desde</label>
            <input type="date" id="res-from" name="from" class="form-input" value="<?= e($from ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="res-to">Llegada hasta</label>
            <input type="date" id="res-to" name="to" class="form-input" value="<?= e($to ?? '') ?>">
          </div>
          <div class="form-group">
            <button type="submit" class="admin-btn admin-btn--ghost">Filtrar</button>
            <?php if ($term !== '' || $status !== '' || $from !== null || $to !== null) : ?>
              <a href="reservations.php" class="admin-btn admin-btn--ghost">Limpiar</a>
            <?php endif; ?>
          </div>
        </form>

        <?php if ($from !== null && $to !== null && $from > $to) : ?>
          <div class="form-feedback is-error" role="alert">
            La fecha "Llegada desde" no puede ser posterior a "Llegada hasta".
          </div>
        <?php endif; ?>

        <p class="form-hint" role="status"><?= e((string) count($reservations)) ?> reserva(s) encontrada(s).</p>

        <?php if ($reservations === []) : ?>
          <p class="admin-empty">No se encontraron reservas con esos criterios.</p>
        <?php else : ?>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th scope="col">Código</th>
                  <th scope="col">Huésped</th>
                  <th scope="col">Habitación</th>
                  <th scope="col">Llegada</th>
                  <th scope="col">Salida</th>
                  <th scope="col">Huéspedes</th>
                  <th scope="col">Estado</th>
                  <th scope="col">Notificación</th>
                  <th scope="col">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($reservations as $row) : ?>
                  <tr>
                    <td><strong><?= e($row['code']) ?></strong></td>
                    <td>
                      <?= e($row['guest_name']) ?>
                      <span class="cell-sub"><?= e($row['contact_email']) ?></span>
                    </td>
                    <td><?= e($row['room_name']) ?></td>
                    <td><?= e(Reservation::formatDate($row['check_in'])) ?></td>
                    <td><?= e(Reservation::formatDate($row['check_out'])) ?></td>
                    <td><?= e((string) $row['total_guests']) ?></td>
                    <td>
                      <span class="admin-badge is-<?= e($row['status']) ?>">
                        <?= e(Reservation::STATUS_LABELS[$row['status']] ?? $row['status']) ?>
                      </span>
                    </td>
                    <td>
                      <?php if ($row['status'] === 'cancelled') : ?>
                        —
                      <?php elseif (!empty($row['confirmation_sent_at'])) : ?>
                        <span class="admin-badge is-confirmed">Enviada</span>
                      <?php else : ?>
                        <span class="admin-badge is-inactive">Pendiente</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <a href="reservation-detail.php?code=<?= e(rawurlencode($row['code'])) ?>" class="admin-btn admin-btn--ghost">Ver</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
