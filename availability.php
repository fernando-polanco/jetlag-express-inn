<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth_guard.php';

$guestUser = AuthGuard::currentActiveUser();
$isGuestLoggedIn = $guestUser !== null && ($guestUser['role'] ?? '') === 'guest';

$pageTitle = 'Habitaciones Disponibles';
$pageStyles = ['assets/css/availability.css'];
$pageScripts = ['assets/js/rooms-data.js', 'assets/js/availability.js'];

require __DIR__ . '/includes/public-header.php';
?>

  <main>
    <section class="availability-page" aria-labelledby="availability-title"
      data-search-url="<?= e(url('actions/availability-search.php')) ?>"
      data-login-url="<?= e(url('login.php')) ?>"
      data-authenticated="<?= $isGuestLoggedIn ? '1' : '0' ?>">
      <div class="container">
        <div class="heading availability-heading">
          <h1>DISPONIBILIDAD</h1>
          <h2 id="availability-title">Habitaciones Disponibles</h2>
          <p>Consulta las habitaciones que cumplen con tus fechas y capacidad solicitada.</p>
        </div>

        <div id="availability-criteria-bar" class="availability-criteria-bar" hidden>
          <dl class="availability-criteria-list">
            <div class="availability-criteria-item">
              <dt>Llegada</dt>
              <dd id="criteria-checkin">—</dd>
            </div>
            <div class="availability-criteria-item">
              <dt>Salida</dt>
              <dd id="criteria-checkout">—</dd>
            </div>
            <div class="availability-criteria-item">
              <dt>Noches</dt>
              <dd id="criteria-nights">—</dd>
            </div>
            <div class="availability-criteria-item">
              <dt>Adultos</dt>
              <dd id="criteria-adults">—</dd>
            </div>
            <div class="availability-criteria-item">
              <dt>Niños</dt>
              <dd id="criteria-children">—</dd>
            </div>
          </dl>
          <a href="<?= e(url('index.php#book')) ?>" id="modify-search-link"
            class="primary-btn availability-modify-btn">
            MODIFICAR BÚSQUEDA
          </a>
        </div>

        <p id="availability-results-count" class="availability-results-count" aria-live="polite" hidden></p>

        <div id="availability-loading" class="availability-state" role="status" aria-live="polite">
          <span class="material-symbols-outlined" aria-hidden="true">hourglass_top</span>
          <div>
            <h3>Consultando disponibilidad</h3>
            <p>Verificando habitaciones disponibles para tu búsqueda...</p>
          </div>
        </div>

        <div id="availability-missing" class="availability-state" role="status" aria-live="polite" hidden>
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          <div>
            <h3>Ingresa tus criterios de búsqueda</h3>
            <p>No se recibieron fechas ni número de huéspedes en la dirección. Usa el buscador para consultar
              disponibilidad.</p>
            <div class="availability-state-actions">
              <a href="<?= e(url('index.php#book')) ?>" class="primary-btn">IR AL BUSCADOR</a>
            </div>
          </div>
        </div>

        <div id="availability-invalid" class="availability-state availability-state--error" role="alert"
          aria-live="polite" hidden>
          <span class="material-symbols-outlined" aria-hidden="true">error</span>
          <div>
            <h3>Criterios de búsqueda inválidos</h3>
            <p>Algunos parámetros de la URL no son válidos:</p>
            <ul id="availability-invalid-list" class="availability-error-list"></ul>
            <div class="availability-state-actions">
              <a href="<?= e(url('index.php#book')) ?>" id="invalid-modify-link" class="primary-btn">CORREGIR BÚSQUEDA</a>
            </div>
          </div>
        </div>

        <div id="availability-error" class="availability-state availability-state--error" role="alert" aria-live="polite"
          hidden>
          <span class="material-symbols-outlined" aria-hidden="true">warning</span>
          <div>
            <h3>No fue posible consultar la disponibilidad</h3>
            <p id="availability-error-message">Ocurrió un problema al consultar el catálogo y las reservas en el
              servidor.</p>
            <div class="availability-state-actions">
              <button type="button" id="availability-retry-btn" class="primary-btn">REINTENTAR</button>
              <a href="<?= e(url('index.php#book')) ?>" class="outline-btn">VOLVER AL BUSCADOR</a>
            </div>
          </div>
        </div>

        <div id="availability-empty" class="availability-state" role="status" aria-live="polite" hidden>
          <span class="material-symbols-outlined" aria-hidden="true">event_busy</span>
          <div>
            <h3>Ninguna habitación disponible</h3>
            <p>No encontramos habitaciones disponibles con capacidad suficiente para las fechas seleccionadas. Prueba
              ajustar tus fechas o la cantidad de huéspedes.</p>
            <div class="availability-state-actions">
              <a href="<?= e(url('index.php#book')) ?>" id="empty-modify-link" class="primary-btn">MODIFICAR FECHAS O
                HUÉSPEDES</a>
            </div>
          </div>
        </div>

        <div id="availability-list" class="availability-grid" hidden></div>

        <template id="availability-card-template">
          <article class="availability-card">
            <div class="availability-card-image">
              <img data-field="image" src="<?= e(url('assets/images/rooms/room-1.png')) ?>" alt="Habitación disponible">
            </div>
            <div class="availability-card-body">
              <h3 class="availability-card-title" data-field="name"></h3>
              <p class="availability-card-description" data-field="description"></p>
              <ul class="availability-card-meta">
                <li>
                  <span class="material-symbols-outlined" aria-hidden="true">hotel</span>
                  <span>Tipo: <strong data-field="room-type"></strong></span>
                </li>
                <li>
                  <span class="material-symbols-outlined" aria-hidden="true">group</span>
                  <span>Capacidad máxima: <strong data-field="capacity"></strong></span>
                </li>
                <li>
                  <span class="material-symbols-outlined" aria-hidden="true">date_range</span>
                  <span data-field="stay"></span>
                </li>
                <li>
                  <span class="material-symbols-outlined" aria-hidden="true">person</span>
                  <span data-field="guests"></span>
                </li>
              </ul>
              <div class="availability-card-actions">
                <a href="<?= e(url('reservations.html')) ?>" class="primary-btn availability-book-btn"
                  data-field="book-link">RESERVAR AHORA</a>
              </div>
            </div>
          </article>
        </template>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/public-footer.php'; ?>
