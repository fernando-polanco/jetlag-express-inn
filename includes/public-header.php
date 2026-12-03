<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Jetlag Express Inn';
$pageStyles = $pageStyles ?? [];
$guestUser = $guestUser ?? AuthGuard::currentActiveUser();
$isGuestLoggedIn = $guestUser !== null && ($guestUser['role'] ?? '') === 'guest';
$avatarPath = $isGuestLoggedIn && !empty($guestUser['avatar_path'])
    ? (string) $guestUser['avatar_path']
    : '';
$hasAvatar = $avatarPath !== '';
?>
<!DOCTYPE html>
<html lang="es" dir="ltr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | Jetlag Express Inn</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/reset.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
<?php foreach ($pageStyles as $stylesheet) : ?>
  <link rel="stylesheet" href="<?= e(url($stylesheet)) ?>">
<?php endforeach; ?>
  <link rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0..1,0">
</head>

<body>

  <header data-auth-source="php">
    <div class="content flex_space">
      <a href="<?= e(url('index.html#home')) ?>" class="logo">
        <img src="<?= e(url('assets/images/logo-airplane.svg')) ?>" alt="Logotipo de Jetlag Express Inn">
        <span class="logo-text">Jetlag Express Inn</span>
      </a>
      <nav class="navlinks" aria-label="Navegación principal">
        <ul id="menulist">
          <li><a href="<?= e(url('index.html#home')) ?>">inicio</a></li>
          <li><a href="<?= e(url('index.html#about')) ?>">nosotros</a></li>
          <li><a href="<?= e(url('index.html#rooms')) ?>">habitaciones</a></li>
          <li><a href="<?= e(url('index.html#services')) ?>">servicios</a></li>
          <li><a href="<?= e(url('index.html#gallery')) ?>">galería</a></li>
          <li><a href="<?= e(url('index.html#news')) ?>">noticias</a></li>
          <li><a href="<?= e(url('index.html#contact')) ?>">contacto</a></li>
          <li>
            <a href="<?= e(url('index.html#book')) ?>" class="nav-icon-link" aria-label="Buscar disponibilidad">
              <span class="material-symbols-outlined" aria-hidden="true">search</span>
            </a>
          </li>
          <li id="nav-reserve-item"<?= $isGuestLoggedIn ? '' : ' hidden' ?>>
            <a href="<?= e(url('reservations.html#nueva-reserva')) ?>" class="primary-btn">RESERVAR</a>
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
              <a href="<?= e(url('account.html')) ?>" class="user-dropdown-item">
                <span class="material-symbols-outlined" aria-hidden="true">person</span>
                <span>Mi cuenta</span>
              </a>
              <a href="<?= e(url('reservations.html#mis-reservas')) ?>" class="user-dropdown-item">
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
