<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();
Security::requirePost();

$id = (int) filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$room = $id > 0 ? Room::find($id) : null;

if ($room === null) {
    Security::flash('error', 'La habitación indicada no existe.');
    Security::redirect('/admin/rooms.php');
}

try {
    $previousImage = Room::delete($id);
    ImageUploader::delete(ROOM_IMAGE_DIR, $previousImage, ROOM_IMAGE_PREFIX);
    Security::flash('success', 'Habitación eliminada correctamente.');
} catch (DomainException $e) {
    Security::flash('error', $e->getMessage());
}

Security::redirect('/admin/rooms.php');
