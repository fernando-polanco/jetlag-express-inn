<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
$requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
$expectsJson = str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest';

Security::requirePost($expectsJson);

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$rememberMe = (string) ($_POST['remember_me'] ?? '') === '1';
$redirect = Security::safeGuestRedirect((string) ($_POST['redirect'] ?? ''));

$errors = [];
if ($email === '' || mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $errors['email'] = 'Ingresa un correo electrónico válido.';
}
if ($password === '') {
    $errors['password'] = 'La contraseña es obligatoria.';
} elseif (strlen($password) > 72) {
    $errors['password'] = 'La contraseña no puede superar 72 bytes.';
}

if ($errors !== []) {
    $message = 'Revisa los campos marcados antes de iniciar sesión.';
    if ($expectsJson) {
        Security::json(['ok' => false, 'error' => $message, 'errors' => $errors], 422);
    }
    Security::rememberForm(
        ['email' => $email, 'tab' => 'login'],
        $errors + ['login_form' => $message]
    );
    Security::redirect('/login.php');
}

try {
    $user = User::authenticate($email, $password, Security::clientIp());
} catch (TooManyAttemptsException $e) {
    if ($expectsJson) {
        Security::json(['ok' => false, 'error' => $e->getMessage()], 429);
    }
    Security::rememberForm(
        ['email' => $email, 'tab' => 'login'],
        ['login_form' => $e->getMessage()]
    );
    Security::redirect('/login.php');
}

if ($user === null || $user['role'] !== 'guest') {
    $message = 'Correo o contraseña incorrectos. Si aún no tienes cuenta, regístrate.';
    if ($expectsJson) {
        Security::json(['ok' => false, 'error' => $message], 401);
    }
    Security::rememberForm(
        ['email' => $email, 'tab' => 'login'],
        ['login_form' => $message]
    );
    Security::redirect('/login.php');
}

Security::login($user);
if ($rememberMe) {
    Security::issueRememberCookie((int) $user['id']);
} else {
    Security::clearRememberCookie();
}

if ($expectsJson) {
    Security::json([
        'ok' => true,
        'message' => '¡Bienvenido de nuevo, ' . $user['name'] . '! Redirigiendo...',
        'redirect' => App::url($redirect),
        'remember' => $rememberMe,
        'user' => [
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'avatar_path' => $user['avatar_path'] ?? null,
        ],
    ], 200);
}

Security::redirect($redirect);
