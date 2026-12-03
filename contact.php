<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth_guard.php';

$guestUser = AuthGuard::currentActiveUser();
$isGuestLoggedIn = $guestUser !== null && ($guestUser['role'] ?? '') === 'guest';

$flash = Security::pullFlash();
$form = Security::pullForm();
$old = $form['old'];
$errors = $form['errors'];

$defaultName = (string) ($old['name'] ?? ($isGuestLoggedIn ? ($guestUser['name'] ?? '') : ''));
$defaultEmail = (string) ($old['email'] ?? ($isGuestLoggedIn ? ($guestUser['email'] ?? '') : ''));

$pageTitle = 'Contacto';
$pageStyles = ['assets/css/auth.css'];
require __DIR__ . '/includes/public-header.php';
?>

  <main>
    <section class="auth-section">
      <div class="auth-card">
        <div class="auth-header">
          <h1>Contáctanos</h1>
          <p>Estamos disponibles las 24 horas para ayudarte con tu reserva o cualquier consulta.</p>
        </div>

        <?php if ($flash !== null) : ?>
          <div class="form-feedback is-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"
            role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>">
            <?= e($flash['message']) ?>
          </div>
        <?php endif; ?>

        <?php if (isset($errors['form'])) : ?>
          <div class="form-feedback is-error" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('actions/contact-send.php')) ?>" class="auth-form" novalidate>
          <?= Security::csrfField() ?>

          <div class="hp-field" aria-hidden="true">
            <label for="contact-website">Sitio web</label>
            <input type="text" id="contact-website" name="website" tabindex="-1" autocomplete="off">
          </div>

          <div class="form-group">
            <label for="contact-name">Nombre completo</label>
            <input type="text" id="contact-name" name="name"
              class="form-input<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
              value="<?= e($defaultName) ?>" maxlength="100" required>
            <span class="field-error"><?= e($errors['name'] ?? '') ?></span>
          </div>

          <div class="form-group">
            <label for="contact-email">Correo electrónico</label>
            <input type="email" id="contact-email" name="email"
              class="form-input<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
              value="<?= e($defaultEmail) ?>" maxlength="190" required>
            <span class="field-error"><?= e($errors['email'] ?? '') ?></span>
          </div>

          <div class="form-group">
            <label for="contact-subject">Asunto</label>
            <input type="text" id="contact-subject" name="subject"
              class="form-input<?= isset($errors['subject']) ? ' is-invalid' : '' ?>"
              value="<?= e((string) ($old['subject'] ?? '')) ?>" maxlength="120" required>
            <span class="field-error"><?= e($errors['subject'] ?? '') ?></span>
          </div>

          <div class="form-group">
            <label for="contact-message">Mensaje</label>
            <textarea id="contact-message" name="message" rows="4" maxlength="1000"
              class="form-input<?= isset($errors['message']) ? ' is-invalid' : '' ?>"
              required><?= e((string) ($old['message'] ?? '')) ?></textarea>
            <span class="field-error"><?= e($errors['message'] ?? '') ?></span>
          </div>

          <button type="submit" class="auth-submit-btn primary-btn">ENVIAR MENSAJE</button>
        </form>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/public-footer.php'; ?>
