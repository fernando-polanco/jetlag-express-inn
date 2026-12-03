<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();

$summary = Reservation::summary();
$occupancy = Reservation::todayOccupancy();
$report = Reservation::occupancyReport(date('Y-m-d'), date('Y-m-d', strtotime('+30 days')));
$occupancyLabels = ['occupied' => 'Ocupada', 'free' => 'Libre', 'inactive' => 'Inactiva'];
$stats = [
    ['active_rooms', 'Habitaciones activas'],
    ['occupied_rooms', 'Ocupadas hoy'],
    ['arrivals_today', 'Llegadas hoy'],
    ['departures_today', 'Salidas hoy'],
    ['confirmed_reservations', 'Reservas confirmadas'],
    ['cancelled_reservations', 'Reservas canceladas'],
    ['active_room_types', 'Tipos de habitación'],
    ['registered_guests', 'Huéspedes registrados'],
];

$pageTitle = 'Panel';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/admin-header.php';
?>
      <div class="admin-page-header">
        <h1>Panel de control</h1>
      </div>

      <div class="stat-grid">
        <?php foreach ($stats as [$key, $label]) : ?>
          <div class="stat-card">
            <span class="stat-value"><?= e((string) ($summary[$key] ?? 0)) ?></span>
            <span class="stat-label"><?= e($label) ?></span>
          </div>
        <?php endforeach; ?>
      </div>

      <section class="admin-card">
        <h2>Estado de las habitaciones hoy</h2>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Habitación</th>
                <th scope="col">Tipo</th>
                <th scope="col">Capacidad</th>
                <th scope="col">Estado</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($occupancy as $row) : ?>
                <tr>
                  <td><?= e($row['room_name']) ?></td>
                  <td><?= e($row['room_type_name']) ?></td>
                  <td><?= e((string) $row['capacity']) ?></td>
                  <td>
                    <span class="admin-badge is-<?= e($row['occupancy']) ?>">
                      <?= e($occupancyLabels[$row['occupancy']] ?? $row['occupancy']) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="admin-card">
        <h2>Actividad por tipo de habitación (llegadas en los próximos 30 días)</h2>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Tipo</th>
                <th scope="col">Reservas</th>
                <th scope="col">Noches</th>
                <th scope="col">Huéspedes</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($report as $row) : ?>
                <tr>
                  <td><?= e($row['room_type_name']) ?></td>
                  <td><?= e((string) $row['reservation_count']) ?></td>
                  <td><?= e((string) $row['total_nights']) ?></td>
                  <td><?= e((string) $row['total_guests']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
