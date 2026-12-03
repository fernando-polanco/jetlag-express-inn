<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$guestUser = AuthGuard::requireGuest(true);
Security::requirePost(true);

$file = $_FILES['avatar'] ?? null;
if (!ImageUploader::hasUpload($file)) {
    Security::json([
        'ok' => false,
        'error' => 'Selecciona una imagen en formato JPG, PNG o WebP.',
    ], 422);
}

$newFilename = null;
$newRelativePath = null;

try {
    $newFilename = ImageUploader::store(
        $file,
        AVATAR_IMAGE_DIR,
        AVATAR_IMAGE_PREFIX,
        AVATAR_IMAGE_MAX_BYTES
    );
    $newRelativePath = AVATAR_PUBLIC_PREFIX . $newFilename;

    $previousRelativePath = User::updateAvatarPath((int) $guestUser['id'], $newRelativePath);
    if ($previousRelativePath !== null && $previousRelativePath !== $newRelativePath) {
        ImageUploader::deleteByRelativePath(
            AVATAR_IMAGE_DIR,
            $previousRelativePath,
            AVATAR_PUBLIC_PREFIX,
            AVATAR_IMAGE_PREFIX
        );
    }

    $guestUser['avatar_path'] = $newRelativePath;
    Security::syncUserSession($guestUser);
} catch (DomainException $e) {
    if ($newFilename !== null) {
        ImageUploader::delete(AVATAR_IMAGE_DIR, $newFilename, AVATAR_IMAGE_PREFIX);
    }
    Security::json([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 422);
} catch (Throwable $e) {
    if ($newFilename !== null) {
        ImageUploader::delete(AVATAR_IMAGE_DIR, $newFilename, AVATAR_IMAGE_PREFIX);
    }
    error_log('Account avatar upload error: ' . $e->getMessage());
    Security::json([
        'ok' => false,
        'error' => 'No se pudo guardar la fotografía de perfil. Inténtalo de nuevo.',
    ], 500);
}

Security::json([
    'ok' => true,
    'message' => 'Foto de perfil actualizada correctamente.',
    'avatar_path' => $newRelativePath,
    'avatar_url' => App::url('/' . $newRelativePath),
]);
