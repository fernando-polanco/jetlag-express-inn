<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$guestUser = AuthGuard::requireGuest(true);
Security::requirePost(true);

$data = User::profileFromInput($_POST);
$errors = User::validateProfile($data);

if ($errors !== []) {
    Security::json([
        'ok' => false,
        'error' => 'Revisa los campos marcados antes de guardar los cambios.',
        'errors' => $errors,
    ], 422);
}

try {
    $updatedUser = User::updateProfile((int) $guestUser['id'], $data);
    Security::syncUserSession($updatedUser);
} catch (DomainException $e) {
    $message = $e->getMessage();
    $fieldErrors = [];
    if (stripos($message, 'correo') !== false) {
        $fieldErrors['email'] = $message;
    }
    Security::json([
        'ok' => false,
        'error' => $message,
        'errors' => $fieldErrors,
    ], 422);
} catch (Throwable $e) {
    error_log('Account profile update error: ' . $e->getMessage());
    Security::json([
        'ok' => false,
        'error' => 'No fue posible actualizar tu perfil. Inténtalo de nuevo.',
    ], 500);
}

Security::json([
    'ok' => true,
    'message' => 'Tus datos se actualizaron correctamente.',
    'user' => [
        'name' => (string) $updatedUser['name'],
        'email' => (string) $updatedUser['email'],
        'birth_date' => $updatedUser['birth_date'] ?? '',
        'phone' => $updatedUser['phone'] ?? '',
        'gender' => $updatedUser['gender'] ?? '',
    ],
]);
