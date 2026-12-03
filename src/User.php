<?php

declare(strict_types=1);

final class User
{
    private const DUMMY_HASH = '$2y$10$6fOoYMI1jpWJRXqQ3DShyujE/Gu/NGfCZCGIG5gFfGxmyTGRI4Fhu';

    public static function validate(array $data): array
    {
        $errors = [];
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $nameLength = mb_strlen($name);
        if ($nameLength < 2 || $nameLength > 100 || preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
            $errors['name'] = 'El nombre debe tener entre 2 y 100 caracteres válidos.';
        }
        if (mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Ingresa un correo electrónico válido.';
        }
        if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors['password'] = 'La contraseña debe tener al menos '
                . PASSWORD_MIN_LENGTH . ' caracteres.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'La contraseña no puede superar 72 bytes.';
        } elseif (preg_match('/[A-Za-z]/', $password) !== 1 || preg_match('/\d/', $password) !== 1) {
            $errors['password'] = 'La contraseña debe incluir al menos una letra y un número.';
        }
        if (array_key_exists('confirm_password', $data)) {
            $confirm = (string) $data['confirm_password'];
            if ($confirm === '') {
                $errors['confirm_password'] = 'Confirma tu contraseña para continuar.';
            } elseif ($password !== $confirm) {
                $errors['confirm_password'] = 'Las contraseñas no coinciden.';
            }
        }
        return $errors;
    }

    public static function create(
        string $name,
        string $email,
        string $password,
        string $role = 'guest'
    ): int {
        $role = $role === 'admin' ? 'admin' : 'guest';
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :hash, :role)'
        );
        try {
            $stmt->execute([
                'name' => trim($name),
                'email' => strtolower(trim($email)),
                'hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role,
            ]);
        } catch (PDOException $e) {
            throw Database::translate($e);
        }
        return (int) $pdo->lastInsertId();
    }

    public static function emailExists(string $email): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT 1 FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => strtolower(trim($email))]);
        return $stmt->fetchColumn() !== false;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, name, email, role, avatar_path, is_active, created_at
             FROM users WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function authenticate(string $email, string $password, string $ip): ?array
    {
        $pdo = Database::connection();
        $email = strtolower(trim($email));

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (email = :email OR ip_address = :ip)
               AND attempted_at > DATE_SUB(NOW(), INTERVAL :minutes MINUTE)'
        );
        $stmt->bindValue('email', $email);
        $stmt->bindValue('ip', $ip);
        $stmt->bindValue('minutes', LOGIN_WINDOW_MINUTES, PDO::PARAM_INT);
        $stmt->execute();
        if ((int) $stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS) {
            throw new TooManyAttemptsException(
                'Demasiados intentos fallidos. Inténtalo de nuevo en unos minutos.'
            );
        }

        $stmt = $pdo->prepare(
            'SELECT id, name, email, password_hash, role, avatar_path, is_active
             FROM users
             WHERE email = :email'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        $hash = $user !== false ? (string) $user['password_hash'] : self::DUMMY_HASH;
        $valid = password_verify($password, $hash)
            && $user !== false
            && (int) $user['is_active'] === 1;

        if (!$valid) {
            $pdo->prepare(
                'DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)'
            )->execute();
            $pdo->prepare(
                'INSERT INTO login_attempts (email, ip_address) VALUES (:email, :ip)'
            )->execute(['email' => $email, 'ip' => $ip]);
            return null;
        }

        $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')
            ->execute(['email' => $email]);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
                ->execute([
                    'hash' => password_hash($password, PASSWORD_DEFAULT),
                    'id' => $user['id'],
                ]);
        }
        unset($user['password_hash']);
        return $user;
    }
}
