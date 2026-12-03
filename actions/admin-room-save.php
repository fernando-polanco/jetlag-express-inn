<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();
Security::requirePost();

$id = (int) filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$formUrl = '/admin/room-form.php' . ($id > 0 ? '?id=' . $id : '');
$existing = $id > 0 ? Room::find($id) : null;

if ($id > 0 && $existing === null) {
    Security::flash('error', 'La habitación indicada no existe.');
    Security::redirect('/admin/rooms.php');
}

$data = Room::fromInput($_POST);
$errors = Room::validate($data, $existing);
$newImage = null;

if ($errors === [] && ImageUploader::hasUpload($_FILES['image'] ?? null)) {
    try {
        $newImage = ImageUploader::store($_FILES['image'], ROOM_IMAGE_DIR, ROOM_IMAGE_PREFIX);
    } catch (DomainException $e) {
        $errors['image'] = $e->getMessage();
    }
}

if ($errors !== []) {
    Security::rememberForm($data, $errors);
    Security::redirect($formUrl);
}

try {
    if ($existing !== null) {
        $previousImage = Room::update($id, $data, $newImage);
        if ($newImage !== null) {
            ImageUploader::delete(ROOM_IMAGE_DIR, $previousImage, ROOM_IMAGE_PREFIX);
        }
        Security::flash('success', 'Habitación actualizada correctamente.');
    } else {
        Room::create($data, $newImage);
        Security::flash('success', 'Habitación creada correctamente.');
    }
} catch (DomainException $e) {
    ImageUploader::delete(ROOM_IMAGE_DIR, $newImage, ROOM_IMAGE_PREFIX);
    Security::rememberForm($data, ['form' => $e->getMessage()]);
    Security::redirect($formUrl);
} catch (Throwable $e) {
    ImageUploader::delete(ROOM_IMAGE_DIR, $newImage, ROOM_IMAGE_PREFIX);
    throw $e;
}

Security::redirect('/admin/rooms.php');
