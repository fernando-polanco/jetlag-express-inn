<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth_guard.php';

$redirectTarget = Security::safeGuestRedirect((string) ($_GET['redirect'] ?? ''), '/index.php');
AuthGuard::redirectIfGuestAuthenticated($redirectTarget);

$form = Security::pullForm();
$old = $form['old'];
$errors = $form['errors'];
$flash = Security::pullFlash();

$requestedTab = (string) ($old['tab'] ?? ($_GET['tab'] ?? 'login'));
$activeTab = $requestedTab === 'register' ? 'register' : 'login';
$isLoginTab = $activeTab === 'login';

$loginFeedback = $errors['login_form'] ?? ($isLoginTab && $flash !== null ? $flash['message'] : '');
$loginFeedbackType = isset($errors['login_form'])
    ? 'error'
    : ($flash !== null && $flash['type'] === 'success' ? 'success' : 'error');

$registerFeedback = $errors['register_form'] ?? '';

$pageTitle = 'Iniciar Sesión';
$pageStyles = ['assets/css/auth.css'];
$pageScripts = ['assets/js/auth.js'];

require __DIR__ . '/includes/public-header.php';
?>

  <main>
    <section class="auth-section">
      <div class="auth-card">
        <div class="auth-header">
          <h1>Acceso de Huéspedes</h1>
          <p>Inicia sesión o crea tu cuenta para gestionar tus reservas en Jetlag Express Inn.</p>
        </div>

        <div class="auth-tabs" role="tablist" aria-label="Opciones de acceso">
          <button type="button" id="tab-login" class="auth-tab<?= $isLoginTab ? ' is-active' : '' ?>"
            role="tab" aria-selected="<?= $isLoginTab ? 'true' : 'false' ?>" aria-controls="login-form">
            Iniciar sesión
          </button>
          <button type="button" id="tab-register" class="auth-tab<?= !$isLoginTab ? ' is-active' : '' ?>"
            role="tab" aria-selected="<?= !$isLoginTab ? 'true' : 'false' ?>" aria-controls="register-form">
            Registrarse
          </button>
        </div>

        <form id="login-form" class="auth-form" method="post" action="<?= e(url('actions/auth-login.php')) ?>"
          role="tabpanel" aria-labelledby="tab-login" novalidate<?= $isLoginTab ? '' : ' hidden' ?>>
          <?= Security::csrfField() ?>
          <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">

          <div id="login-feedback"
            class="form-feedback<?= $loginFeedback !== '' ? ' is-' . $loginFeedbackType : '' ?>"
            role="<?= $loginFeedbackType === 'success' ? 'status' : 'alert' ?>"
            aria-live="polite"<?= $loginFeedback !== '' ? '' : ' hidden' ?>><?= e($loginFeedback) ?></div>

          <div class="form-group">
            <label for="login-email">Correo electrónico</label>
            <input type="email" id="login-email" name="email"
              class="form-input<?= $isLoginTab && isset($errors['email']) ? ' is-invalid' : '' ?>"
              autocomplete="email" placeholder="tu@correo.com" maxlength="190"
              value="<?= $isLoginTab ? e($old['email'] ?? '') : '' ?>"
              <?= $isLoginTab && isset($errors['email']) ? 'aria-invalid="true"' : '' ?> required>
            <span id="login-email-error" class="field-error" aria-live="polite"><?= $isLoginTab ? e($errors['email'] ?? '') : '' ?></span>
          </div>

          <div class="form-group">
            <label for="login-password">Contraseña</label>
            <input type="password" id="login-password" name="password"
              class="form-input<?= $isLoginTab && isset($errors['password']) ? ' is-invalid' : '' ?>"
              autocomplete="current-password" placeholder="Mínimo <?= PASSWORD_MIN_LENGTH ?> caracteres"
              maxlength="72"
              <?= $isLoginTab && isset($errors['password']) ? 'aria-invalid="true"' : '' ?> required>
            <span id="login-password-error" class="field-error" aria-live="polite"><?= $isLoginTab ? e($errors['password'] ?? '') : '' ?></span>
          </div>

          <div class="form-group form-checkbox-group">
            <input type="checkbox" id="login-remember" name="remember_me" value="1" class="form-checkbox" checked>
            <label for="login-remember" class="form-checkbox-label">Mantener sesión iniciada</label>
          </div>

          <button type="submit" class="primary-btn auth-submit-btn">INICIAR SESIÓN</button>
        </form>

        <form id="register-form" class="auth-form" method="post" action="<?= e(url('actions/auth-register.php')) ?>"
          role="tabpanel" aria-labelledby="tab-register" novalidate<?= !$isLoginTab ? '' : ' hidden' ?>>
          <?= Security::csrfField() ?>
          <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">

          <div id="register-feedback"
            class="form-feedback<?= $registerFeedback !== '' ? ' is-error' : '' ?>"
            role="alert" aria-live="polite"<?= $registerFeedback !== '' ? '' : ' hidden' ?>><?= e($registerFeedback) ?></div>

          <div class="form-group">
            <label for="register-name">Nombre completo</label>
            <input type="text" id="register-name" name="name"
              class="form-input<?= !$isLoginTab && isset($errors['name']) ? ' is-invalid' : '' ?>"
              autocomplete="name" placeholder="Ej. Ana García" maxlength="100"
              value="<?= !$isLoginTab ? e($old['name'] ?? '') : '' ?>"
              <?= !$isLoginTab && isset($errors['name']) ? 'aria-invalid="true"' : '' ?> required>
            <span id="register-name-error" class="field-error" aria-live="polite"><?= !$isLoginTab ? e($errors['name'] ?? '') : '' ?></span>
          </div>

          <div class="form-group">
            <label for="register-email">Correo electrónico</label>
            <input type="email" id="register-email" name="email"
              class="form-input<?= !$isLoginTab && isset($errors['email']) ? ' is-invalid' : '' ?>"
              autocomplete="email" placeholder="tu@correo.com" maxlength="190"
              value="<?= !$isLoginTab ? e($old['email'] ?? '') : '' ?>"
              <?= !$isLoginTab && isset($errors['email']) ? 'aria-invalid="true"' : '' ?> required>
            <span id="register-email-error" class="field-error" aria-live="polite"><?= !$isLoginTab ? e($errors['email'] ?? '') : '' ?></span>
          </div>

          <div class="form-group">
            <label for="register-password">Contraseña</label>
            <input type="password" id="register-password" name="password"
              class="form-input<?= !$isLoginTab && isset($errors['password']) ? ' is-invalid' : '' ?>"
              autocomplete="new-password" placeholder="Mínimo <?= PASSWORD_MIN_LENGTH ?> caracteres (letras y números)"
              maxlength="72"
              <?= !$isLoginTab && isset($errors['password']) ? 'aria-invalid="true"' : '' ?> required>
            <span id="register-password-error" class="field-error" aria-live="polite"><?= !$isLoginTab ? e($errors['password'] ?? '') : '' ?></span>
          </div>

          <div class="form-group">
            <label for="register-confirm-password">Confirmar contraseña</label>
            <input type="password" id="register-confirm-password" name="confirm_password"
              class="form-input<?= !$isLoginTab && isset($errors['confirm_password']) ? ' is-invalid' : '' ?>"
              autocomplete="new-password" placeholder="Repite tu contraseña" maxlength="72"
              <?= !$isLoginTab && isset($errors['confirm_password']) ? 'aria-invalid="true"' : '' ?> required>
            <span id="register-confirm-password-error" class="field-error" aria-live="polite"><?= !$isLoginTab ? e($errors['confirm_password'] ?? '') : '' ?></span>
          </div>

          <button type="submit" class="primary-btn auth-submit-btn">CREAR CUENTA</button>
        </form>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/public-footer.php'; ?>
