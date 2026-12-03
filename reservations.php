<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth_guard.php';

$guestUser = AuthGuard::requireGuest();

$rooms = [];
$catalogError = false;
try {
    $rooms = Room::publicCatalog();
} catch (Throwable $e) {
    $catalogError = true;
    error_log('Reservations catalog error: ' . $e->getMessage());
}

$pageTitle = 'Mis Reservas';
$pageStyles = ['assets/css/auth.css', 'assets/css/reservations.css'];
$pageScripts = ['assets/js/rooms-data.js', 'assets/js/booking.js'];

require __DIR__ . '/includes/public-header.php';
?>

  <main>
    <section class="reservations-section"
      data-create-url="<?= e(url('actions/reservation-create.php')) ?>"
      data-list-url="<?= e(url('actions/reservation-list.php')) ?>"
      data-cancel-url="<?= e(url('actions/reservation-cancel.php')) ?>">
      <div class="container">
        <div class="heading reservations-heading">
          <h1>RESERVAS</h1>
          <h2>Tu Estancia en Jetlag Express Inn</h2>
          <p>Solicita una nueva reserva o consulta el historial de tus reservaciones.</p>
        </div>

        <div class="auth-tabs reservations-tabs" role="tablist" aria-label="Secciones de reservas">
          <button type="button" id="tab-new-reservation" class="auth-tab is-active" role="tab" aria-selected="true"
            aria-controls="new-reservation-panel">
            Nueva reserva
          </button>
          <button type="button" id="tab-my-reservations" class="auth-tab" role="tab" aria-selected="false"
            aria-controls="my-reservations-panel">
            Mis reservas
          </button>
        </div>

        <div id="new-reservation-panel" class="reservations-panel" role="tabpanel"
          aria-labelledby="tab-new-reservation">
          <div class="reservation-layout">
            <div class="booking-card">
              <form id="reservation-form" method="post" action="<?= e(url('actions/reservation-create.php')) ?>"
                novalidate>
                <?= Security::csrfField() ?>
                <h3 class="booking-card-title">Datos de tu reserva</h3>
                <p class="booking-card-intro">Completa el formulario para registrar tu estancia con disponibilidad
                  verificada en tiempo real.</p>

                <div id="reservation-feedback" class="form-feedback<?= $catalogError ? ' is-error' : '' ?>"
                  role="alert" aria-live="polite"<?= $catalogError ? '' : ' hidden' ?>><?= $catalogError
                    ? 'No fue posible cargar el catálogo de habitaciones.'
                    : '' ?></div>

                <div class="form-group">
                  <label for="reservation-room">Habitación</label>
                  <select id="reservation-room" name="room_id" class="form-input" required>
                    <option value="">Selecciona una habitación</option>
<?php foreach ($rooms as $room) : ?>
<?php
    $imageFile = trim((string) ($room['image_path'] ?? ''));
    if ($imageFile === '') {
        $imageFile = 'room-1.png';
    }
?>
                    <option value="<?= e((string) $room['id']) ?>"
                      data-slug="<?= e((string) $room['slug']) ?>"
                      data-type="<?= e((string) $room['room_type_name']) ?>"
                      data-capacity="<?= e((string) $room['capacity']) ?>"
                      data-description="<?= e((string) ($room['description'] ?? '')) ?>"
                      data-image="<?= e(url('assets/images/rooms/' . $imageFile)) ?>">
                      <?= e((string) $room['name']) ?> (<?= e((string) $room['room_type_name']) ?> · máx.
                      <?= e((string) $room['capacity']) ?>)
                    </option>
<?php endforeach; ?>
                  </select>
                  <span id="reservation-room-error" class="field-error" aria-live="polite"></span>
                </div>

                <div class="form-row">
                  <div class="form-group">
                    <label for="reservation-check-in">Fecha de llegada</label>
                    <input type="date" id="reservation-check-in" name="checkin" class="form-input" required>
                    <span id="reservation-check-in-error" class="field-error" aria-live="polite"></span>
                  </div>

                  <div class="form-group">
                    <label for="reservation-check-out">Fecha de salida</label>
                    <input type="date" id="reservation-check-out" name="checkout" class="form-input" required>
                    <span id="reservation-check-out-error" class="field-error" aria-live="polite"></span>
                  </div>
                </div>

                <div class="form-row form-row-pair">
                  <div class="form-group">
                    <label for="reservation-adults">Adultos</label>
                    <input type="number" id="reservation-adults" name="adults" class="form-input" min="1" max="10"
                      step="1" inputmode="numeric" placeholder="Ej. 2" required>
                    <span id="reservation-adults-error" class="field-error" aria-live="polite"></span>
                  </div>

                  <div class="form-group">
                    <label for="reservation-children">Niños</label>
                    <input type="number" id="reservation-children" name="children" class="form-input" min="0" max="10"
                      step="1" inputmode="numeric" placeholder="Ej. 0">
                    <span id="reservation-children-error" class="field-error" aria-live="polite"></span>
                  </div>
                </div>
                <p id="reservation-guests-hint" class="field-hint">Selecciona una habitación para conocer su capacidad
                  máxima.</p>

                <div class="form-group">
                  <label for="reservation-email">Correo de contacto</label>
                  <input type="email" id="reservation-email" name="contact_email" class="form-input"
                    autocomplete="email" maxlength="190" placeholder="tu@correo.com"
                    value="<?= e((string) ($guestUser['email'] ?? '')) ?>" required>
                  <span class="field-hint">Correo asociado al comprobante y seguimiento de tu reserva.</span>
                  <span id="reservation-email-error" class="field-error" aria-live="polite"></span>
                </div>

                <button type="submit" id="reservation-submit-btn" class="primary-btn auth-submit-btn">SOLICITAR
                  RESERVA</button>
              </form>

              <div id="reservation-confirmation" class="booking-confirmation" hidden>
                <span class="material-symbols-outlined icon-filled booking-confirmation-icon"
                  aria-hidden="true">check_circle</span>
                <h3 id="confirmation-title" class="booking-card-title" tabindex="-1">¡Reserva confirmada!</h3>
                <p id="confirmation-message" class="booking-card-intro" role="status" aria-live="polite"></p>

                <dl class="booking-detail-list">
                  <div class="booking-detail">
                    <dt>Código</dt>
                    <dd id="confirmation-code"></dd>
                  </div>
                  <div class="booking-detail">
                    <dt>Habitación</dt>
                    <dd id="confirmation-room"></dd>
                  </div>
                  <div class="booking-detail">
                    <dt>Llegada</dt>
                    <dd id="confirmation-check-in"></dd>
                  </div>
                  <div class="booking-detail">
                    <dt>Salida</dt>
                    <dd id="confirmation-check-out"></dd>
                  </div>
                  <div class="booking-detail">
                    <dt>Huéspedes</dt>
                    <dd id="confirmation-guests"></dd>
                  </div>
                </dl>

                <div class="email-preview" aria-label="Resumen de contacto registrado">
                  <p class="email-preview-label">
                    <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                    Contacto registrado para la reserva
                  </p>
                  <p class="email-preview-meta"><strong>Correo:</strong> <span id="confirmation-email"></span></p>
                  <p class="email-preview-meta"><strong>Referencia:</strong> <span id="confirmation-subject"></span></p>
                  <p class="email-preview-meta"><strong>Notificación:</strong>
                    <span id="confirmation-email-status"></span>
                  </p>
                  <p id="confirmation-body" class="email-preview-body"></p>
                </div>

                <div class="booking-actions">
                  <a id="download-confirmation-voucher-btn" href="#" class="primary-btn booking-action-btn">
                    <span class="material-symbols-outlined" aria-hidden="true">download</span>
                    <span>DESCARGAR COMPROBANTE</span>
                  </a>
                  <a href="<?= e(url('reservations.php#mis-reservas')) ?>" class="outline-btn">VER MIS RESERVAS</a>
                  <button type="button" id="new-reservation-btn" class="outline-btn">NUEVA RESERVA</button>
                </div>
              </div>
            </div>

            <aside class="booking-summary" aria-label="Resumen de la reserva">
              <h3 class="booking-summary-title"><span>Resumen</span> de tu estancia</h3>

              <p id="summary-empty" class="summary-empty">
                <span class="material-symbols-outlined" aria-hidden="true">bed</span>
                Elige una habitación para ver aquí el detalle de tu reserva.
              </p>

              <div id="summary-room-card" class="summary-room" hidden>
                <img id="summary-room-image" src="<?= e(url('assets/images/rooms/room-1.png')) ?>"
                  alt="Habitación seleccionada">
                <h4 id="summary-room-name" class="summary-room-name"></h4>
                <p id="summary-room-description" class="summary-room-description"></p>
              </div>

              <dl class="summary-list">
                <div class="summary-item">
                  <dt>Llegada</dt>
                  <dd id="summary-check-in">—</dd>
                </div>
                <div class="summary-item">
                  <dt>Salida</dt>
                  <dd id="summary-check-out">—</dd>
                </div>
                <div class="summary-item">
                  <dt>Noches</dt>
                  <dd id="summary-nights">—</dd>
                </div>
                <div class="summary-item">
                  <dt>Huéspedes</dt>
                  <dd id="summary-guests">—</dd>
                </div>
                <div class="summary-item">
                  <dt>Capacidad máxima</dt>
                  <dd id="summary-capacity">—</dd>
                </div>
              </dl>
            </aside>
          </div>
        </div>

        <div id="my-reservations-panel" class="reservations-panel" role="tabpanel" aria-labelledby="tab-my-reservations"
          hidden>
          <div class="reservations-toolbar">
            <p id="reservations-count" class="reservations-count" aria-live="polite"></p>
            <button type="button" id="go-new-reservation-btn" class="outline-btn">NUEVA RESERVA</button>
          </div>

          <div id="reservations-feedback" class="form-feedback" role="status" aria-live="polite" hidden></div>

          <div id="reservations-loading" class="reservations-empty" role="status" aria-live="polite">
            <span class="material-symbols-outlined" aria-hidden="true">hourglass_top</span>
            <h3>Consultando tus reservas</h3>
            <p>Recuperando el historial de tu cuenta...</p>
          </div>

          <div id="reservations-error" class="reservations-empty" role="alert" aria-live="polite" hidden>
            <span class="material-symbols-outlined" aria-hidden="true">warning</span>
            <h3>No fue posible cargar tus reservas</h3>
            <p id="reservations-error-message">Ocurrió un problema al consultar el servidor.</p>
            <button type="button" id="reservations-retry-btn" class="primary-btn">REINTENTAR</button>
          </div>

          <div id="reservations-empty" class="reservations-empty" hidden>
            <span class="material-symbols-outlined" aria-hidden="true">event_busy</span>
            <h3>Aún no tienes reservas</h3>
            <p>Cuando confirmes una reserva aparecerá aquí junto con su estado.</p>
            <a href="<?= e(url('reservations.php#nueva-reserva')) ?>" class="primary-btn">HACER UNA RESERVA</a>
          </div>

          <section id="upcoming-group" class="reservation-group" aria-labelledby="upcoming-title" hidden>
            <h3 id="upcoming-title" class="reservation-group-title">Próximas reservas</h3>
            <div id="upcoming-list" class="reservation-list"></div>
          </section>

          <section id="past-group" class="reservation-group" aria-labelledby="past-title" hidden>
            <h3 id="past-title" class="reservation-group-title">Historial de reservas</h3>
            <div id="past-list" class="reservation-list"></div>
          </section>
        </div>

        <template id="reservation-card-template">
          <article class="reservation-card">
            <img class="reservation-card-image" data-field="image"
              src="<?= e(url('assets/images/rooms/room-1.png')) ?>" alt="Habitación reservada">
            <div class="reservation-card-body">
              <div class="reservation-card-top">
                <div>
                  <h4 class="reservation-card-room" data-field="room"></h4>
                  <p class="reservation-card-code">
                    Código: <span data-field="code"></span> · Tipo: <span data-field="room-type"></span>
                  </p>
                </div>
                <span class="status-badge" data-field="status"></span>
              </div>

              <dl class="reservation-details">
                <div class="reservation-detail">
                  <dt><span class="material-symbols-outlined" aria-hidden="true">login</span>Llegada</dt>
                  <dd data-field="check-in"></dd>
                </div>
                <div class="reservation-detail">
                  <dt><span class="material-symbols-outlined" aria-hidden="true">logout</span>Salida</dt>
                  <dd data-field="check-out"></dd>
                </div>
                <div class="reservation-detail">
                  <dt><span class="material-symbols-outlined" aria-hidden="true">dark_mode</span>Noches</dt>
                  <dd data-field="nights"></dd>
                </div>
                <div class="reservation-detail">
                  <dt><span class="material-symbols-outlined" aria-hidden="true">group</span>Huéspedes</dt>
                  <dd data-field="guests"></dd>
                </div>
                <div class="reservation-detail">
                  <dt><span class="material-symbols-outlined" aria-hidden="true">schedule</span>Registro</dt>
                  <dd data-field="created-at"></dd>
                </div>
              </dl>

              <p class="reservation-card-notice">
                <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                <span>Correo de contacto: <strong data-field="email"></strong></span>
              </p>

              <div class="reservation-card-actions">
                <a href="#" class="outline-btn reservation-download-btn" data-action="download-voucher">
                  <span class="material-symbols-outlined" aria-hidden="true">download</span>
                  <span>Descargar comprobante</span>
                </a>
                <button type="button" class="outline-btn reservation-download-btn reservation-cancel-btn"
                  data-action="cancel-reservation" hidden>
                  <span class="material-symbols-outlined" aria-hidden="true">cancel</span>
                  <span>Cancelar reserva</span>
                </button>
              </div>
            </div>
          </article>
        </template>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/public-footer.php'; ?>
