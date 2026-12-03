<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/bootstrap.php';

if ($argc !== 4) {
    fwrite(STDERR, "Uso: php database/create-admin.php \"Nombre\" correo@dominio.com \"Contraseña\"\n");
    exit(1);
}

[, $name, $email, $password] = $argv;

$errors = User::validate(['name' => $name, 'email' => $email, 'password' => $password]);
if ($errors !== []) {
    foreach ($errors as $message) {
        fwrite(STDERR, $message . PHP_EOL);
    }
    exit(1);
}

try {
    $id = User::create($name, $email, $password, 'admin');
} catch (DomainException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Administrador creado con id {$id}." . PHP_EOL;
