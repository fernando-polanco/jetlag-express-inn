<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Panel de administración';
$activeNav = $activeNav ?? '';
$adminUser = Security::currentUser();
$flash = Security::pullFlash();
$navItems = [
    'dashboard' => ['index.php', 'Panel'],
    'rooms' => ['rooms.php', 'Habitaciones'],
    'room-types' => ['room-types.php', 'Tipos de habitación'],
    'reservations' => ['reservations.php', 'Reservas'],
];
?>
<!DOCTYPE html>
<html lang="es" dir="ltr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle) ?> | Administración | Jetlag Express Inn</title>
  <link rel="stylesheet" href="../assets/css/variables.css">
  <link rel="stylesheet" href="../assets/css/reset.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/auth.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <link rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0..1,0">
</head>

<body>

  <header>
    <div class="admin-header-inner">
      <a href="index.php" class="logo">
        <img src="../assets/images/logo-airplane.svg" alt="Logotipo de Jetlag Express Inn">
        <span class="logo-text">Jetlag Express Inn</span>
      </a>
      <div class="admin-user">
        <span class="admin-user-name"><?= e($adminUser['name'] ?? '') ?></span>
        <a href="../index.html" class="admin-btn admin-btn--ghost">Ver sitio</a>
        <form method="post" action="../actions/admin-logout.php">
          <?= Security::csrfField() ?>
          <button type="submit" class="admin-btn admin-btn--danger">
            <span class="material-symbols-outlined" aria-hidden="true">logout</span>
            Salir
          </button>
        </form>
      </div>
    </div>
  </header>

  <nav class="admin-nav" aria-label="Navegación de administración">
    <?php foreach ($navItems as $key => [$href, $label]) : ?>
      <a href="<?= e($href) ?>"<?= $activeNav === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>

  <main class="admin-main">
    <div class="admin-container">
      <?php if ($flash !== null) : ?>
        <div class="form-feedback is-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"
          role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>
