<?php

declare(strict_types=1);

/**
 * Gestiona tokens persistentes (selector + validador) para sesiones de huéspedes.
 */
final class RememberToken
{
    private const SELECTOR_BYTES = 12;
    private const VALIDATOR_BYTES = 32;

    /**
     * Emite un nuevo token persistente para un usuario y retorna "selector:validator".
     */
    public static function issue(int $userId, int $days = REMEMBER_COOKIE_DAYS): string
    {
        $selector = bin2hex(random_bytes(self::SELECTOR_BYTES));
        $validator = bin2hex(random_bytes(self::VALIDATOR_BYTES));
        $tokenHash = hash('sha256', $validator);
        $expiresAt = date('Y-m-d H:i:s', time() + max(1, $days) * 86400);

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO user_remember_tokens (user_id, selector, token_hash, expires_at)
             VALUES (:user_id, :selector, :token_hash, :expires_at)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'selector' => $selector,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);

        self::purgeExpired();

        return $selector . ':' . $validator;
    }

    /**
     * Valida el token recibido, rota el validador y retorna el usuario huésped activo.
     *
     * @return array{user: array<string, mixed>, token: string}|null
     */
    public static function consumeAndRotate(string $rawToken, int $days = REMEMBER_COOKIE_DAYS): ?array
    {
        $parts = self::parseRawToken($rawToken);
        if ($parts === null) {
            return null;
        }

        [$selector, $validator] = $parts;
        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'SELECT id, user_id, token_hash, expires_at
                 FROM user_remember_tokens
                 WHERE selector = :selector
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute(['selector' => $selector]);
            $row = $stmt->fetch();

            if ($row === false) {
                $pdo->commit();
                return null;
            }

            $expiresTimestamp = strtotime((string) $row['expires_at']);
            if ($expiresTimestamp === false || $expiresTimestamp <= time()) {
                self::deleteById($pdo, (int) $row['id']);
                $pdo->commit();
                return null;
            }

            $candidateHash = hash('sha256', $validator);
            if (!hash_equals((string) $row['token_hash'], $candidateHash)) {
                // Posible reutilización o robo de token: revocar todas las sesiones del usuario.
                self::deleteByUserId($pdo, (int) $row['user_id']);
                $pdo->commit();
                return null;
            }

            $user = User::findById((int) $row['user_id']);
            if ($user === null || (int) $user['is_active'] !== 1 || $user['role'] !== 'guest') {
                self::deleteById($pdo, (int) $row['id']);
                $pdo->commit();
                return null;
            }

            $newValidator = bin2hex(random_bytes(self::VALIDATOR_BYTES));
            $newHash = hash('sha256', $newValidator);
            $newExpiresAt = date('Y-m-d H:i:s', time() + max(1, $days) * 86400);

            $update = $pdo->prepare(
                'UPDATE user_remember_tokens
                 SET token_hash = :token_hash,
                     expires_at = :expires_at,
                     last_used_at = NOW()
                 WHERE id = :id'
            );
            $update->execute([
                'token_hash' => $newHash,
                'expires_at' => $newExpiresAt,
                'id' => (int) $row['id'],
            ]);

            $pdo->commit();

            return [
                'user' => $user,
                'token' => $selector . ':' . $newValidator,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('RememberToken consume error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Revoca un token específico usando su valor "selector:validator".
     */
    public static function revokeByToken(string $rawToken): void
    {
        $parts = self::parseRawToken($rawToken);
        if ($parts === null) {
            return;
        }

        $stmt = Database::connection()->prepare(
            'DELETE FROM user_remember_tokens WHERE selector = :selector'
        );
        $stmt->execute(['selector' => $parts[0]]);
    }

    /**
     * Revoca todos los tokens persistentes de un usuario.
     */
    public static function revokeAllForUser(int $userId): void
    {
        $pdo = Database::connection();
        self::deleteByUserId($pdo, $userId);
    }

    /**
     * Elimina tokens expirados de la base de datos.
     */
    public static function purgeExpired(): void
    {
        try {
            Database::connection()->exec(
                'DELETE FROM user_remember_tokens WHERE expires_at <= NOW()'
            );
        } catch (Throwable $e) {
            error_log('RememberToken purge error: ' . $e->getMessage());
        }
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private static function parseRawToken(string $rawToken): ?array
    {
        $parts = explode(':', trim($rawToken), 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$selector, $validator] = $parts;
        if (
            preg_match('/^[a-f0-9]{24}$/', $selector) !== 1
            || preg_match('/^[a-f0-9]{64}$/', $validator) !== 1
        ) {
            return null;
        }

        return [$selector, $validator];
    }

    private static function deleteById(PDO $pdo, int $id): void
    {
        $stmt = $pdo->prepare('DELETE FROM user_remember_tokens WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private static function deleteByUserId(PDO $pdo, int $userId): void
    {
        $stmt = $pdo->prepare('DELETE FROM user_remember_tokens WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
    }
}
