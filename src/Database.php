<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $file = BASE_PATH . '/config/database.php';
            if (!is_file($file)) {
                throw new RuntimeException(
                    'Falta config/database.php. Copia config/database.example.php.'
                );
            }
            $config = require $file;
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['name'],
                $config['charset']
            );
            self::$connection = new PDO($dsn, $config['user'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$connection;
    }

    public static function translate(PDOException $e): Throwable
    {
        $state = (string) ($e->errorInfo[0] ?? '');
        $code = (int) ($e->errorInfo[1] ?? 0);
        if ($state === '45000') {
            return new DomainException((string) $e->errorInfo[2]);
        }
        if ($code === 1062) {
            return new DomainException('Ya existe un registro con ese valor.');
        }
        if ($code === 1451) {
            return new DomainException(
                'No se puede eliminar porque tiene información relacionada.'
            );
        }
        if ($code === 1452) {
            return new DomainException('El registro relacionado no existe.');
        }
        return $e;
    }

    public static function call(string $sql, array $params = []): array
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
        $stmt->closeCursor();
        return $rows;
    }
}
