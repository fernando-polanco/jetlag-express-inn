<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();

$id = (int) filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$room = $id > 0 ? Room::find($id) : null;

if ($id > 0 && $room === null) {
    Security::flash('error', 'La habitación indicada no existe.');
    Security::redirect('/admin/rooms.php');
}

$form = Security::pullForm();
$errors = $form['errors'];
$values = $form['old'] + [
    'name' => $room['name'] ?? '',
    'room_type_id' => $room['room_type_id'] ?? 0,
    'capacity' => $room['capacity'] ?? 2,
    'description' => $room['description'] ?? '',
    'is_active' => $room['is_active'] ?? 1,
];
$types = RoomType::options($room !== null ? (int) $room['room_type_id'] : null);
$imageBase = '../assets/images/rooms/';

$pageTitle = $room !== null ? 'Editar habitación' : 'Nueva habitación';
$activeNav = 'rooms';
require __DIR__ . '/../includes/admin-header.php';
?>
      <div class="admin-page-header">
        <h1><?= e($pageTitle) ?></h1>
        <a href="rooms.php" class="admin-btn admin-btn--ghost">Volver al catálogo</a>
      </div>

      <section class="admin-card">
        <?php if (isset($errors['form'])) : ?>
          <div class="form-feedback is-error" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="post" action="../actions/admin-room-save.php" enctype="multipart/form-data"
          class="admin-form" id="room-form" novalidate>
          <?= Security::csrfField() ?>
          <input type="hidden" name="id" value="<?= e((string) $id) ?>">
          <input type="hidden" name="MAX_FILE_SIZE" value="<?= e((string) ROOM_IMAGE_MAX_BYTES) ?>">

          <div class="form-grid">
            <div class="form-group">
              <label for="room-name">Nombre</label>
              <input type="text" id="room-name" name="name" class="form-input<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                value="<?= e((string) $values['name']) ?>" maxlength="120" required>
              <span class="field-error"><?= e($errors['name'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label for="room-type">Tipo de habitación</label>
              <select id="room-type" name="room_type_id"
                class="form-input<?= isset($errors['room_type_id']) ? ' is-invalid' : '' ?>" required>
                <option value="">Selecciona un tipo</option>
                <?php foreach ($types as $type) : ?>
                  <option value="<?= e((string) $type['id']) ?>"<?= (int) $values['room_type_id'] === (int) $type['id'] ? ' selected' : '' ?>>
                    <?= e($type['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <span class="field-error"><?= e($errors['room_type_id'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label for="room-capacity">Capacidad (huéspedes)</label>
              <input type="number" id="room-capacity" name="capacity"
                class="form-input<?= isset($errors['capacity']) ? ' is-invalid' : '' ?>"
                value="<?= e((string) $values['capacity']) ?>" min="1" max="10" required>
              <span class="field-error"><?= e($errors['capacity'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label for="room-image">Imagen (JPG, PNG o WebP, máx. 2 MB)</label>
              <input type="file" id="room-image" name="image" class="form-input"
                accept="image/jpeg,image/png,image/webp"
                data-max-bytes="<?= e((string) ROOM_IMAGE_MAX_BYTES) ?>">
              <span class="field-error" id="room-image-error"><?= e($errors['image'] ?? '') ?></span>
            </div>

            <div class="form-group form-group--full">
              <label for="room-description">Descripción</label>
              <textarea id="room-description" name="description" maxlength="500"
                class="form-input<?= isset($errors['description']) ? ' is-invalid' : '' ?>"><?= e((string) $values['description']) ?></textarea>
              <span class="field-error"><?= e($errors['description'] ?? '') ?></span>
            </div>

            <div class="form-group form-group--full">
              <?php if ($room !== null && $room['image_path'] !== null) : ?>
                <img id="room-image-preview" class="image-preview"
                  src="<?= e($imageBase . $room['image_path']) ?>" alt="Imagen actual de la habitación">
              <?php else : ?>
                <img id="room-image-preview" class="image-preview" src="" alt="Vista previa de la imagen" hidden>
              <?php endif; ?>
            </div>

            <div class="form-group form-group--full form-check">
              <input type="checkbox" id="room-active" name="is_active" value="1"<?= (int) $values['is_active'] === 1 ? ' checked' : '' ?>>
              <label for="room-active">Habitación activa (disponible para reservas)</label>
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" class="admin-btn admin-btn--primary">Guardar</button>
            <a href="rooms.php" class="admin-btn admin-btn--ghost">Cancelar</a>
          </div>
        </form>
      </section>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
