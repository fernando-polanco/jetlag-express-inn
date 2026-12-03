<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();
Security::requirePost();

$id = (int) filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$formUrl = '/admin/room-types.php' . ($id > 0 ? '?edit=' . $id : '');

if ($id > 0 && RoomType::find($id) === null) {
    Security::flash('error', 'El tipo de habitación indicado no existe.');
    Security::redirect('/admin/room-types.php');
}

$data = RoomType::fromInput($_POST);
$errors = RoomType::validate($data, $id > 0 ? $id : null);

if ($errors !== []) {
    Security::rememberForm($data, $errors);
    Security::redirect($formUrl);
}

try {
    if ($id > 0) {
        RoomType::update($id, $data);
        Security::flash('success', 'Tipo de habitación actualizado correctamente.');
    } else {
        RoomType::create($data);
        Security::flash('success', 'Tipo de habitación creado correctamente.');
    }
} catch (DomainException $e) {
    Security::rememberForm($data, ['form' => $e->getMessage()]);
    Security::redirect($formUrl);
}

Security::redirect('/admin/room-types.php');
