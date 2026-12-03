<?php

declare(strict_types=1);

$authUserPayload = '';
if ($isGuestLoggedIn && $guestUser !== null) {
    $authUserPayload = json_encode([
        'name' => (string) ($guestUser['name'] ?? ''),
        'email' => (string) ($guestUser['email'] ?? ''),
        'role' => (string) ($guestUser['role'] ?? 'guest'),
        'avatar_path' => $hasAvatar ? $avatarPath : null,
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
?>
  <header data-auth-source="php"
    data-authenticated="<?= $isGuestLoggedIn ? '1' : '0' ?>"
    data-remember="<?= $isGuestLoggedIn && !empty($_COOKIE[REMEMBER_COOKIE_NAME]) ? '1' : '0' ?>"
    data-session-url="<?= e(url('actions/auth-session.php')) ?>"
    data-auth-user="<?= e($authUserPayload) ?>">
    <div class="content flex_space">
      <a href="<?= e(url('index.php#home')) ?>" class="logo">
        <img src="<?= e(url('assets/images/logo-airplane.svg')) ?>" alt="Logotipo de Jetlag Express Inn">
        <span class="logo-text">Jetlag Express Inn</span>
      </a>
      <nav class="navlinks" aria-label="Navegación principal">
        <ul id="menulist">
          <li><a href="<?= e(url('index.php#home')) ?>">inicio</a></li>
          <li><a href="<?= e(url('about.php')) ?>">nosotros</a></li>
          <li><a href="<?= e(url('rooms.php')) ?>">habitaciones</a></li>
          <li><a href="<?= e(url('index.php#services')) ?>">servicios</a></li>
          <li><a href="<?= e(url('index.php#gallery')) ?>">galería</a></li>
          <li><a href="<?= e(url('index.php#news')) ?>">noticias</a></li>
          <li><a href="<?= e(url('contact.php')) ?>">contacto</a></li>
          <li>
            <a href="<?= e(url('index.php#book')) ?>" class="nav-icon-link" aria-label="Buscar disponibilidad">
              <span class="material-symbols-outlined" aria-hidden="true">search</span>
            </a>
          </li>
          <li id="nav-reserve-item"<?= $isGuestLoggedIn ? '' : ' hidden' ?>>
            <a href="<?= e(url('reservations.php#nueva-reserva')) ?>" class="primary-btn">RESERVAR</a>
          </li>
          <li id="nav-auth-item"<?= $isGuestLoggedIn ? ' hidden' : '' ?>>
            <a href="<?= e(url('login.php')) ?>" class="nav-auth-btn">INICIAR SESIÓN</a>
          </li>
          <li id="nav-user-item" class="nav-user-menu"<?= $isGuestLoggedIn ? '' : ' hidden' ?>>
            <button type="button" id="user-menu-btn" class="user-menu-btn" aria-label="Menú de usuario"
              aria-haspopup="true" aria-expanded="false" aria-controls="user-dropdown">
              <img id="user-menu-avatar" class="user-menu-avatar"
                src="<?= $hasAvatar ? e(url($avatarPath)) : '' ?>"
                alt="Foto de perfil"<?= $hasAvatar ? '' : ' hidden' ?>>
              <span id="user-menu-icon" class="material-symbols-outlined" aria-hidden="true"<?= $hasAvatar ? ' hidden' : '' ?>>account_circle</span>
            </button>
            <div id="user-dropdown" class="user-dropdown" hidden>
              <div class="user-dropdown-header">
                <span id="user-dropdown-name" class="user-dropdown-name"><?= e($guestUser['name'] ?? 'Huésped') ?></span>
                <span id="user-dropdown-email" class="user-dropdown-email"><?= e($guestUser['email'] ?? '') ?></span>
              </div>
              <a href="<?= e(url('account.php')) ?>" class="user-dropdown-item">
                <span class="material-symbols-outlined" aria-hidden="true">person</span>
                <span>Mi cuenta</span>
              </a>
              <a href="<?= e(url('reservations.php#mis-reservas')) ?>" class="user-dropdown-item">
                <span class="material-symbols-outlined" aria-hidden="true">calendar_month</span>
                <span>Mis reservas</span>
              </a>
              <form method="post" action="<?= e(url('actions/auth-logout.php')) ?>" class="user-dropdown-logout-form">
                <?= Security::csrfField() ?>
                <button type="submit" id="logout-btn" class="user-dropdown-item user-dropdown-item--danger">
                  <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                  <span>Cerrar sesión</span>
                </button>
              </form>
            </div>
          </li>
        </ul>
        <button type="button" id="menu-toggle" class="menu-toggle" aria-label="Abrir menú de navegación"
          aria-expanded="false" aria-controls="menulist">
          <span class="material-symbols-outlined" aria-hidden="true">menu</span>
        </button>
      </nav>
    </div>
  </header>
