<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();

$editId = (int) filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$editing = $editId > 0 ? RoomType::find($editId) : null;
if ($editId > 0 && $editing === null) {
    Security::flash('error', 'El tipo de habitación indicado no existe.');
    Security::redirect('/admin/room-types.php');
}
$form = Security::pullForm();
$errors = $form['errors'];
$values = $form['old'] + [
    'name' => $editing['name'] ?? '',
    'description' => $editing['description'] ?? '',
    'is_active' => $editing['is_active'] ?? 1,
];
$types = RoomType::all();

$pageTitle = 'Tipos de habitación';
$activeNav = 'room-types';
require __DIR__ . '/../includes/admin-header.php';
?>
      <div class="admin-page-header">
        <h1>Tipos de habitación</h1>
      </div>

      <section class="admin-card">
        <h2><?= $editing !== null ? 'Editar tipo' : 'Nuevo tipo' ?></h2>
        <?php if (isset($errors['form'])) : ?>
          <div class="form-feedback is-error" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>
        <form method="post" action="../actions/admin-room-type-save.php" class="admin-form" novalidate>
          <?= Security::csrfField() ?>
          <input type="hidden" name="id" value="<?= e((string) ($editing['id'] ?? 0)) ?>">
          <div class="form-grid">
            <div class="form-group">
              <label for="type-name">Nombre</label>
              <input type="text" id="type-name" name="name"
                class="form-input<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                value="<?= e((string) $values['name']) ?>" maxlength="80" required>
              <span class="field-error"><?= e($errors['name'] ?? '') ?></span>
            </div>
            <div class="form-group">
              <label for="type-description">Descripción</label>
              <input type="text" id="type-description" name="description"
                class="form-input<?= isset($errors['description']) ? ' is-invalid' : '' ?>"
                value="<?= e((string) $values['description']) ?>" maxlength="255">
              <span class="field-error"><?= e($errors['description'] ?? '') ?></span>
            </div>
            <div class="form-group form-group--full form-check">
              <input type="checkbox" id="type-active" name="is_active" value="1"<?= (int) $values['is_active'] === 1 ? ' checked' : '' ?>>
              <label for="type-active">Tipo activo</label>
            </div>
          </div>
          <div class="form-actions">
            <button type="submit" class="admin-btn admin-btn--primary">
              <?= $editing !== null ? 'Guardar cambios' : 'Crear tipo' ?>
            </button>
            <?php if ($editing !== null) : ?>
              <a href="room-types.php" class="admin-btn admin-btn--ghost">Cancelar</a>
            <?php endif; ?>
          </div>
        </form>
      </section>

      <section class="admin-card">
        <h2>Catálogo</h2>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Nombre</th>
                <th scope="col">Descripción</th>
                <th scope="col">Habitaciones</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($types as $type) : ?>
                <tr>
                  <td><strong><?= e($type['name']) ?></strong></td>
                  <td><?= e((string) $type['description']) ?></td>
                  <td><?= e((string) $type['room_count']) ?></td>
                  <td>
                    <span class="admin-badge is-<?= (int) $type['is_active'] === 1 ? 'active' : 'inactive' ?>">
                      <?= (int) $type['is_active'] === 1 ? 'Activo' : 'Inactivo' ?>
                    </span>
                  </td>
                  <td>
                    <div class="row-actions">
                      <a href="room-types.php?edit=<?= e((string) $type['id']) ?>" class="admin-btn admin-btn--ghost">Editar</a>
                      <form method="post" action="../actions/admin-room-type-delete.php"
                        data-confirm="¿Eliminar el tipo <?= e($type['name']) ?>?">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="id" value="<?= e((string) $type['id']) ?>">
                        <button type="submit" class="admin-btn admin-btn--danger">Eliminar</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
