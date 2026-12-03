<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth_guard.php';

$guestUser = AuthGuard::currentActiveUser();
$isGuestLoggedIn = $guestUser !== null && ($guestUser['role'] ?? '') === 'guest';

$rooms = [];
$catalogUnavailable = false;
try {
    $rooms = Room::publicCatalog();
} catch (Throwable $e) {
    $catalogUnavailable = true;
    error_log('rooms.php catalog error: ' . $e->getMessage());
}

$pageTitle = 'Habitaciones';
$pageStyles = ['assets/css/home.css'];
require __DIR__ . '/includes/public-header.php';
?>

  <main>
    <section id="rooms" class="rooms top">
      <div class="container">
        <div class="heading">
          <h1>EXPLORA</h1>
          <h2>Nuestras Habitaciones</h2>
          <p>Elige la opción que mejor se adapte a tu escala, viaje de negocios o estancia en familia.</p>
        </div>

        <div class="content mtop">
<?php if ($catalogUnavailable) : ?>
          <p role="alert">No fue posible cargar el catálogo de habitaciones en este momento.</p>
<?php elseif ($rooms === []) : ?>
          <p>No hay habitaciones disponibles en el catálogo en este momento.</p>
<?php else : ?>
          <div class="rooms-catalog-grid">
<?php foreach ($rooms as $room) : ?>
<?php
    $imageFile = trim((string) ($room['image_path'] ?? ''));
    if ($imageFile === '') {
        $imageFile = 'room-1.png';
    }
    $capacity = (int) $room['capacity'];
    $capacityLabel = $capacity === 1 ? 'Huésped máx.' : 'Huéspedes máx.';
    $reserveTarget = '/reservations.php?room=' . rawurlencode((string) $room['slug']) . '#nueva-reserva';
    $reserveHref = $isGuestLoggedIn
        ? url(ltrim($reserveTarget, '/'))
        : url('login.php?redirect=' . rawurlencode($reserveTarget));
?>
            <article class="items">
              <div class="image">
                <img src="<?= e(url('assets/images/rooms/' . $imageFile)) ?>"
                  alt="<?= e((string) $room['name']) ?>">
              </div>
              <div class="text">
                <h2><?= e((string) $room['name']) ?></h2>
                <div class="rate flex" aria-label="Tipo <?= e((string) $room['room_type_name']) ?>">
                  <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                  <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                  <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                  <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                  <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                </div>
                <p><?= e((string) ($room['description'] ?? '')) ?></p>
                <div class="button flex">
                  <a href="<?= e($reserveHref) ?>" class="primary-btn">RESERVAR</a>
                  <h3><?= e((string) $capacity) ?> <span><br><?= e($capacityLabel) ?></span></h3>
                </div>
              </div>
            </article>
<?php endforeach; ?>
          </div>
<?php endif; ?>
        </div>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/public-footer.php'; ?>
