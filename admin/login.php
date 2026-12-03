<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$current = AuthGuard::currentActiveUser();
if ($current !== null && $current['role'] === 'admin') {
    Security::redirect('/admin/index.php');
}

$form = Security::pullForm();
$old = $form['old'];
$errors = $form['errors'];
$flash = Security::pullFlash();
?>
<!DOCTYPE html>
<html lang="es" dir="ltr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Acceso de administración | Jetlag Express Inn</title>
  <link rel="stylesheet" href="../assets/css/variables.css">
  <link rel="stylesheet" href="../assets/css/reset.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/auth.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

  <header>
    <div class="admin-header-inner">
      <a href="../index.php#home" class="logo">
        <img src="../assets/images/logo-airplane.svg" alt="Logotipo de Jetlag Express Inn">
        <span class="logo-text">Jetlag Express Inn</span>
      </a>
    </div>
  </header>

  <main>
    <section class="auth-section">
      <div class="auth-card">
        <div class="auth-header">
          <h1>Administración</h1>
          <p>Ingresa con una cuenta de administrador para gestionar el hotel.</p>
        </div>

        <?php if ($flash !== null) : ?>
          <div class="form-feedback is-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
            <?= e($flash['message']) ?>
          </div>
        <?php endif; ?>
        <?php if (isset($errors['form'])) : ?>
          <div class="form-feedback is-error" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="post" action="../actions/admin-login.php" class="auth-form" novalidate>
          <?= Security::csrfField() ?>
          <div class="form-group">
            <label for="admin-email">Correo electrónico</label>
            <input type="email" id="admin-email" name="email" class="form-input"
              value="<?= e($old['email'] ?? '') ?>" autocomplete="username" maxlength="190" required>
          </div>
          <div class="form-group">
            <label for="admin-password">Contraseña</label>
            <input type="password" id="admin-password" name="password" class="form-input"
              autocomplete="current-password" maxlength="72" required>
          </div>
          <button type="submit" class="auth-submit-btn primary-btn">INICIAR SESIÓN</button>
        </form>
      </div>
    </section>
  </main>

  <div class="legal">
    <p class="container">Copyright (c) 2026 Jetlag Express Inn. Todos los derechos reservados.</p>
  </div>
</body>

</html>
