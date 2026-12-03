<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();

$term = trim((string) ($_GET['q'] ?? ''));
$typeId = (int) filter_var($_GET['type'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$status = in_array($_GET['status'] ?? '', ['active', 'inactive'], true) ? (string) $_GET['status'] : '';
$rooms = Room::search($term, $typeId, $status);
$types = RoomType::options();
$imageBase = '../assets/images/rooms/';

$pageTitle = 'Habitaciones';
$activeNav = 'rooms';
require __DIR__ . '/../includes/admin-header.php';
?>
      <div class="admin-page-header">
        <h1>Habitaciones</h1>
        <a href="room-form.php" class="admin-btn admin-btn--primary">
          <span class="material-symbols-outlined" aria-hidden="true">add</span>
          Nueva habitación
        </a>
      </div>

      <section class="admin-card">
        <form id="room-search-form" method="get" action="rooms.php" class="filter-form">
          <div class="form-group">
            <label for="room-search-q">Buscar</label>
            <input type="search" id="room-search-q" name="q" class="form-input"
              value="<?= e($term) ?>" maxlength="100" placeholder="Nombre, descripción o tipo">
          </div>
          <div class="form-group">
            <label for="room-search-type">Tipo</label>
            <select id="room-search-type" name="type" class="form-input">
              <option value="0">Todos</option>
              <?php foreach ($types as $type) : ?>
                <option value="<?= e((string) $type['id']) ?>"<?= $typeId === (int) $type['id'] ? ' selected' : '' ?>>
                  <?= e($type['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="room-search-status">Estado</label>
            <select id="room-search-status" name="status" class="form-input">
              <option value="">Todos</option>
              <option value="active"<?= $status === 'active' ? ' selected' : '' ?>>Activas</option>
              <option value="inactive"<?= $status === 'inactive' ? ' selected' : '' ?>>Inactivas</option>
            </select>
          </div>
          <div class="form-group">
            <button type="submit" class="admin-btn admin-btn--ghost">Buscar</button>
            <?php if ($term !== '' || $typeId > 0 || $status !== '') : ?>
              <a href="rooms.php" class="admin-btn admin-btn--ghost">Limpiar</a>
            <?php endif; ?>
          </div>
        </form>

        <p id="room-search-count" class="form-hint" role="status" aria-live="polite">
          <?= e((string) count($rooms)) ?> habitación(es) encontrada(s).
        </p>

        <div class="table-wrap">
          <table class="data-table" id="rooms-table"
            data-endpoint="../actions/admin-room-search.php"
            data-image-base="<?= e($imageBase) ?>">
            <thead>
              <tr>
                <th scope="col">Imagen</th>
                <th scope="col">Nombre</th>
                <th scope="col">Tipo</th>
                <th scope="col">Capacidad</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
              </tr>
            </thead>
            <tbody id="rooms-body">
              <?php foreach ($rooms as $room) : ?>
                <tr>
                  <td>
                    <?php if ($room['image_path'] !== null) : ?>
                      <img class="room-thumb" src="<?= e($imageBase . $room['image_path']) ?>" alt="<?= e($room['name']) ?>">
                    <?php endif; ?>
                  </td>
                  <td>
                    <strong><?= e($room['name']) ?></strong>
                    <span class="cell-sub"><?= e($room['slug']) ?></span>
                  </td>
                  <td><?= e($room['room_type_name']) ?></td>
                  <td><?= e((string) $room['capacity']) ?></td>
                  <td>
                    <span class="admin-badge is-<?= (int) $room['is_active'] === 1 ? 'active' : 'inactive' ?>">
                      <?= (int) $room['is_active'] === 1 ? 'Activa' : 'Inactiva' ?>
                    </span>
                  </td>
                  <td>
                    <div class="row-actions">
                      <a href="room-form.php?id=<?= e((string) $room['id']) ?>" class="admin-btn admin-btn--ghost">Editar</a>
                      <form method="post" action="../actions/admin-room-delete.php"
                        data-confirm="¿Eliminar la habitación <?= e($room['name']) ?>? Esta acción no se puede deshacer.">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="id" value="<?= e((string) $room['id']) ?>">
                        <button type="submit" class="admin-btn admin-btn--danger">Eliminar</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p id="rooms-empty" class="admin-empty"<?= $rooms === [] ? '' : ' hidden' ?>>
          No se encontraron habitaciones con esos criterios.
        </p>
      </section>

      <template id="room-row-template">
        <tr>
          <td><img class="room-thumb" alt="" hidden></td>
          <td>
            <strong data-field="name"></strong>
            <span class="cell-sub" data-field="slug"></span>
          </td>
          <td data-field="type"></td>
          <td data-field="capacity"></td>
          <td><span class="admin-badge" data-field="status"></span></td>
          <td>
            <div class="row-actions">
              <a class="admin-btn admin-btn--ghost" data-field="edit">Editar</a>
              <form method="post" action="../actions/admin-room-delete.php" data-field="delete-form">
                <?= Security::csrfField() ?>
                <input type="hidden" name="id" value="">
                <button type="submit" class="admin-btn admin-btn--danger">Eliminar</button>
              </form>
            </div>
          </td>
        </tr>
      </template>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
