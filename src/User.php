<?php

declare(strict_types=1);

final class User
{
    private const DUMMY_HASH = '$2y$10$6fOoYMI1jpWJRXqQ3DShyujE/Gu/NGfCZCGIG5gFfGxmyTGRI4Fhu';
    private const ALLOWED_GENDERS = ['femenino', 'masculino', 'otro'];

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

    public static function emailExists(string $email, ?int $excludeUserId = null): bool
    {
        $sql = 'SELECT 1 FROM users WHERE email = :email';
        $params = ['email' => strtolower(trim($email))];
        if ($excludeUserId !== null && $excludeUserId > 0) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeUserId;
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, name, email, role, avatar_path, birth_date, phone, gender, is_active, created_at
             FROM users WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Normaliza los campos editables del perfil de usuario desde una petición POST.
     *
     * @param array<string, mixed> $input
     * @return array{name: string, email: string, birth_date: ?string, phone: ?string, gender: ?string}
     */
    public static function profileFromInput(array $input): array
    {
        $rawBirthDate = trim((string) ($input['birth_date'] ?? ($input['birthDate'] ?? '')));
        $rawPhone = trim((string) ($input['phone'] ?? ''));
        $rawGender = trim((string) ($input['gender'] ?? ''));

        return [
            'name' => trim((string) ($input['name'] ?? '')),
            'email' => strtolower(trim((string) ($input['email'] ?? ''))),
            'birth_date' => $rawBirthDate !== '' ? $rawBirthDate : null,
            'phone' => $rawPhone !== '' ? $rawPhone : null,
            'gender' => $rawGender !== '' ? $rawGender : null,
        ];
    }

    /**
     * Valida los datos de perfil editables del usuario autenticado.
     *
     * @param array{name: string, email: string, birth_date: ?string, phone: ?string, gender: ?string} $data
     * @return array<string, string>
     */
    public static function validateProfile(array $data): array
    {
        $errors = [];
        $name = (string) ($data['name'] ?? '');
        $email = (string) ($data['email'] ?? '');
        $birthDate = $data['birth_date'] ?? null;
        $phone = $data['phone'] ?? null;
        $gender = $data['gender'] ?? null;

        $nameLength = mb_strlen($name);
        if ($nameLength < 2 || $nameLength > 100 || preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
            $errors['name'] = 'El nombre debe tener entre 2 y 100 caracteres válidos.';
        }

        if ($email === '' || mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Ingresa un correo electrónico válido.';
        }

        if ($birthDate !== null && $birthDate !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
            $today = new DateTimeImmutable('today');
            $minDate = new DateTimeImmutable('1900-01-01');
            if ($parsed === false || $parsed->format('Y-m-d') !== $birthDate) {
                $errors['birth_date'] = 'Ingresa una fecha de nacimiento válida.';
            } elseif ($parsed > $today) {
                $errors['birth_date'] = 'La fecha de nacimiento no puede ser futura.';
            } elseif ($parsed < $minDate) {
                $errors['birth_date'] = 'La fecha de nacimiento no puede ser anterior a 1900.';
            }
        }

        if ($phone !== null && $phone !== '') {
            $digits = preg_replace('/\D/', '', $phone) ?? '';
            if (
                preg_match('/^[+\d\s()-]{7,20}$/', $phone) !== 1
                || strlen($digits) < 7
                || strlen($digits) > 15
            ) {
                $errors['phone'] = 'Ingresa un teléfono válido (7 a 15 dígitos).';
            }
        }

        if ($gender !== null && $gender !== '' && !in_array($gender, self::ALLOWED_GENDERS, true)) {
            $errors['gender'] = 'Selecciona una opción de género válida.';
        }

        return $errors;
    }

    /**
     * Actualiza los datos del perfil del usuario autenticado y devuelve su registro actualizado.
     *
     * @param array{name: string, email: string, birth_date: ?string, phone: ?string, gender: ?string} $data
     * @return array<string, mixed>
     */
    public static function updateProfile(int $userId, array $data): array
    {
        $email = strtolower(trim((string) $data['email']));
        if (self::emailExists($email, $userId)) {
            throw new DomainException('Este correo ya está registrado en otra cuenta.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE users
             SET name = :name,
                 email = :email,
                 birth_date = :birth_date,
                 phone = :phone,
                 gender = :gender
             WHERE id = :id'
        );

        try {
            $stmt->execute([
                'name' => trim((string) $data['name']),
                'email' => $email,
                'birth_date' => $data['birth_date'] ?? null,
                'phone' => $data['phone'] ?? null,
                'gender' => $data['gender'] ?? null,
                'id' => $userId,
            ]);
        } catch (PDOException $e) {
            throw Database::translate($e);
        }

        $updated = self::findById($userId);
        if ($updated === null) {
            throw new DomainException('No se pudo localizar tu cuenta para actualizarla.');
        }

        return $updated;
    }

    /**
     * Actualiza avatar_path del usuario de forma atómica y devuelve la ruta anterior.
     */
    public static function updateAvatarPath(int $userId, ?string $avatarPath): ?string
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $select = $pdo->prepare(
                'SELECT avatar_path FROM users WHERE id = :id FOR UPDATE'
            );
            $select->execute(['id' => $userId]);
            $row = $select->fetch();
            if ($row === false) {
                throw new DomainException('No se encontró la cuenta activa.');
            }

            $previousPath = isset($row['avatar_path']) && is_string($row['avatar_path']) && $row['avatar_path'] !== ''
                ? $row['avatar_path']
                : null;

            $update = $pdo->prepare(
                'UPDATE users SET avatar_path = :avatar_path WHERE id = :id'
            );
            $update->execute([
                'avatar_path' => $avatarPath,
                'id' => $userId,
            ]);

            $pdo->commit();
            return $previousPath;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof PDOException) {
                throw Database::translate($e);
            }
            throw $e;
        }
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
