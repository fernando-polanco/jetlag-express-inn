<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
$requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
$expectsJson = str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest';

Security::requirePost($expectsJson);

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? ($_POST['confirmPassword'] ?? ''));
$redirect = Security::safeGuestRedirect((string) ($_POST['redirect'] ?? ''));

$errors = User::validate([
    'name' => $name,
    'email' => $email,
    'password' => $password,
    'confirm_password' => $confirmPassword,
]);

if ($errors !== []) {
    if ($expectsJson) {
        Security::json([
            'ok' => false,
            'error' => 'Corrige los errores del formulario para completar tu registro.',
            'errors' => $errors,
        ], 422);
    }
    Security::rememberForm(
        ['name' => $name, 'email' => $email, 'tab' => 'register'],
        $errors + ['register_form' => 'Corrige los errores del formulario para completar tu registro.']
    );
    Security::redirect('/login.php');
}

if (User::emailExists($email)) {
    $duplicateError = ['email' => 'Este correo electrónico ya está registrado.'];
    $message = 'Ya existe una cuenta con ese correo. Intenta iniciar sesión.';
    if ($expectsJson) {
        Security::json([
            'ok' => false,
            'error' => $message,
            'errors' => $duplicateError,
        ], 409);
    }
    Security::rememberForm(
        ['name' => $name, 'email' => $email, 'tab' => 'register'],
        $duplicateError + ['register_form' => $message]
    );
    Security::redirect('/login.php');
}

try {
    $userId = User::create($name, $email, $password, 'guest');
} catch (DomainException $e) {
    $message = 'Ya existe una cuenta con ese correo. Intenta iniciar sesión.';
    if ($expectsJson) {
        Security::json([
            'ok' => false,
            'error' => $message,
            'errors' => ['email' => 'Este correo electrónico ya está registrado.'],
        ], 409);
    }
    Security::rememberForm(
        ['name' => $name, 'email' => $email, 'tab' => 'register'],
        ['email' => 'Este correo electrónico ya está registrado.', 'register_form' => $message]
    );
    Security::redirect('/login.php');
}

$user = User::findById($userId);
if ($user === null) {
    if ($expectsJson) {
        Security::json(['ok' => false, 'error' => 'No fue posible iniciar la sesión del usuario.'], 500);
    }
    Security::flash('error', 'No fue posible completar el registro. Inténtalo de nuevo.');
    Security::redirect('/login.php');
}

Security::login($user);
Security::issueRememberCookie((int) $user['id']);

if ($expectsJson) {
    Security::json([
        'ok' => true,
        'message' => '¡Cuenta creada con éxito! Redirigiendo...',
        'redirect' => App::url($redirect),
        'remember' => true,
        'user' => [
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'avatar_path' => $user['avatar_path'] ?? null,
        ],
    ], 201);
}

Security::flash('success', '¡Cuenta creada con éxito! Bienvenido, ' . $user['name'] . '.');
Security::redirect($redirect);
