<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();
Security::requirePost();

$id = (int) filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);

if ($id < 1 || RoomType::find($id) === null) {
    Security::flash('error', 'El tipo de habitación indicado no existe.');
    Security::redirect('/admin/room-types.php');
}

try {
    RoomType::delete($id);
    Security::flash('success', 'Tipo de habitación eliminado correctamente.');
} catch (DomainException $e) {
    Security::flash('error', $e->getMessage());
}

Security::redirect('/admin/room-types.php');
