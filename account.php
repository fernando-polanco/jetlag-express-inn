<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth_guard.php';

$guestUser = AuthGuard::requireGuest();

$avatarPath = trim((string) ($guestUser['avatar_path'] ?? ''));
$hasAvatar = $avatarPath !== '';
$avatarUrl = $hasAvatar ? url($avatarPath) : '';
$userName = (string) ($guestUser['name'] ?? '');
$userEmail = (string) ($guestUser['email'] ?? '');
$userBirthDate = (string) ($guestUser['birth_date'] ?? '');
$userPhone = (string) ($guestUser['phone'] ?? '');
$userGender = (string) ($guestUser['gender'] ?? '');

$pageTitle = 'Mi Cuenta';
$pageStyles = ['assets/css/auth.css', 'assets/css/account.css'];
$pageScripts = ['assets/js/account.js'];

require __DIR__ . '/includes/public-header.php';
?>

  <main>
    <section class="account-section"
      data-profile-url="<?= e(url('actions/account-profile-update.php')) ?>"
      data-avatar-upload-url="<?= e(url('actions/account-avatar-upload.php')) ?>"
      data-avatar-delete-url="<?= e(url('actions/account-avatar-delete.php')) ?>"
      data-avatar-url="<?= e($avatarUrl) ?>">
      <div class="container">
        <div class="account-card">
          <div class="account-header">
            <h1>Mi Cuenta</h1>
            <p>Visualiza y actualiza la información básica de tu perfil y tu foto de usuario.</p>
          </div>

          <div id="account-avatar-panel" class="account-avatar-panel">
            <div class="account-avatar-preview" aria-live="polite">
              <img id="account-avatar-img" class="account-avatar-img"
                src="<?= $hasAvatar ? e($avatarUrl) : '' ?>"
                alt="Foto de perfil del usuario"<?= $hasAvatar ? '' : ' hidden' ?>>
              <span id="account-avatar-placeholder" class="material-symbols-outlined account-avatar-placeholder"
                aria-hidden="true"<?= $hasAvatar ? ' hidden' : '' ?>>account_circle</span>
            </div>
            <div class="account-avatar-controls">
              <h2>Foto de perfil</h2>
              <p class="account-avatar-hint">Formatos permitidos: JPG, PNG o WebP (máx. 2 MB). Arrastra una imagen aquí o
                selecciónala.</p>
              <div class="account-avatar-actions">
                <input type="file" id="avatar-input"
                  accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" hidden>
                <button type="button" id="avatar-upload-btn" class="primary-btn"><?= $hasAvatar
                    ? 'Editar foto'
                    : 'Agregar foto' ?></button>
                <button type="button" id="avatar-remove-btn" class="account-btn-secondary"<?= $hasAvatar
                    ? ''
                    : ' hidden' ?>>Eliminar foto</button>
              </div>
              <span id="avatar-error" class="field-error" role="alert"></span>
            </div>
          </div>

          <form id="account-form" class="account-form" method="post"
            action="<?= e(url('actions/account-profile-update.php')) ?>" novalidate>
            <?= Security::csrfField() ?>
            <div id="account-feedback" class="form-feedback" role="status" aria-live="polite" hidden></div>

            <fieldset class="account-fieldset">
              <legend class="account-legend">Datos de registro</legend>
              <div class="account-grid">
                <div class="form-group">
                  <label for="account-name">Nombre completo</label>
                  <input type="text" id="account-name" class="form-input" name="name"
                    value="<?= e($userName) ?>" placeholder="Ej. Ana García" autocomplete="name" required>
                  <span id="account-name-error" class="field-error" role="alert"></span>
                </div>

                <div class="form-group">
                  <label for="account-email">Correo electrónico</label>
                  <input type="email" id="account-email" class="form-input" name="email"
                    value="<?= e($userEmail) ?>" placeholder="tu@correo.com" autocomplete="email" required>
                  <span id="account-email-error" class="field-error" role="alert"></span>
                </div>
              </div>
            </fieldset>

            <fieldset class="account-fieldset">
              <legend class="account-legend">Datos opcionales</legend>
              <div class="account-grid">
                <div class="form-group">
                  <label for="account-birthdate">Fecha de nacimiento</label>
                  <input type="date" id="account-birthdate" class="form-input" name="birth_date"
                    value="<?= e($userBirthDate) ?>" autocomplete="bday">
                  <span id="account-birthdate-error" class="field-error" role="alert"></span>
                </div>

                <div class="form-group">
                  <label for="account-phone">Teléfono</label>
                  <input type="tel" id="account-phone" class="form-input" name="phone"
                    value="<?= e($userPhone) ?>" placeholder="Ej. +52 999 123 4567" autocomplete="tel">
                  <span id="account-phone-error" class="field-error" role="alert"></span>
                </div>

                <div class="form-group">
                  <label for="account-gender">Género</label>
                  <select id="account-gender" class="form-input" name="gender">
                    <option value=""<?= $userGender === '' ? ' selected' : '' ?>>Prefiero no especificar</option>
                    <option value="femenino"<?= $userGender === 'femenino' ? ' selected' : '' ?>>Femenino</option>
                    <option value="masculino"<?= $userGender === 'masculino' ? ' selected' : '' ?>>Masculino</option>
                    <option value="otro"<?= $userGender === 'otro' ? ' selected' : '' ?>>Otro</option>
                  </select>
                  <span id="account-gender-error" class="field-error" role="alert"></span>
                </div>
              </div>
            </fieldset>

            <div class="account-form-actions">
              <button type="submit" class="primary-btn">Guardar cambios</button>
            </div>
          </form>
        </div>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/public-footer.php'; ?>
