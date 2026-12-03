<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requirePost();

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '' || mb_strlen($email) > 190 || strlen($password) > 72) {
    Security::rememberForm(['email' => $email], ['form' => 'Ingresa tu correo y contraseña.']);
    Security::redirect('/admin/login.php');
}

try {
    $user = User::authenticate($email, $password, Security::clientIp());
} catch (TooManyAttemptsException $e) {
    Security::rememberForm(['email' => $email], ['form' => $e->getMessage()]);
    Security::redirect('/admin/login.php');
}

if ($user === null || $user['role'] !== 'admin') {
    Security::rememberForm(
        ['email' => $email],
        ['form' => 'Credenciales incorrectas o sin permisos de administrador.']
    );
    Security::redirect('/admin/login.php');
}

Security::login($user);
Security::redirect('/admin/index.php');
