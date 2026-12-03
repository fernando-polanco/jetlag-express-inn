<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$guestUser = AuthGuard::requireGuest(true);
Security::requirePost(true);

try {
    $previousRelativePath = User::updateAvatarPath((int) $guestUser['id'], null);
    if ($previousRelativePath !== null) {
        ImageUploader::deleteByRelativePath(
            AVATAR_IMAGE_DIR,
            $previousRelativePath,
            AVATAR_PUBLIC_PREFIX,
            AVATAR_IMAGE_PREFIX
        );
    }

    $guestUser['avatar_path'] = null;
    Security::syncUserSession($guestUser);
} catch (DomainException $e) {
    Security::json([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 422);
} catch (Throwable $e) {
    error_log('Account avatar delete error: ' . $e->getMessage());
    Security::json([
        'ok' => false,
        'error' => 'No se pudo eliminar la fotografía de perfil. Inténtalo de nuevo.',
    ], 500);
}

Security::json([
    'ok' => true,
    'message' => 'Foto de perfil eliminada correctamente.',
    'avatar_path' => null,
]);
