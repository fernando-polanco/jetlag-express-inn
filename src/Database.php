<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    /**
     * Devuelve la conexión PDO compartida tras validar la configuración local.
     */
    public static function connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $config = self::loadConfig();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset']
        );
        $offset = (new DateTimeImmutable('now'))->format('P');

        try {
            self::$connection = new PDO($dsn, $config['user'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => sprintf(
                    "SET collation_connection = 'utf8mb4_unicode_ci', time_zone = '%s'",
                    $offset
                ),
            ]);
        } catch (PDOException $e) {
            error_log(sprintf(
                'Error de conexión PDO [%s] hacia %s:%d/%s: %s',
                (string) $e->getCode(),
                $config['host'],
                $config['port'],
                $config['name'],
                $e->getMessage()
            ));
            throw new RuntimeException('No fue posible conectar con la base de datos.');
        }

        return self::$connection;
    }

    /**
     * Carga y valida las credenciales y parámetros de config/database.php.
     *
     * @return array{host: string, port: int, name: string, user: string, password: string, charset: string}
     */
    public static function loadConfig(?string $file = null): array
    {
        $path = $file ?? BASE_PATH . '/config/database.php';
        if (!is_file($path)) {
            throw new RuntimeException(
                'Falta config/database.php. Copia config/database.example.php.'
            );
        }

        $config = require $path;
        if (!is_array($config)) {
            throw new RuntimeException('El archivo config/database.php debe devolver un arreglo.');
        }

        $required = ['host', 'port', 'name', 'user', 'password', 'charset'];
        foreach ($required as $key) {
            if (!array_key_exists($key, $config)) {
                throw new RuntimeException(
                    "Falta la clave obligatoria '{$key}' en config/database.php."
                );
            }
        }

        $host = trim((string) $config['host']);
        $port = filter_var($config['port'], FILTER_VALIDATE_INT);
        $name = trim((string) $config['name']);
        $user = trim((string) $config['user']);
        $password = (string) $config['password'];
        $charset = strtolower(trim((string) $config['charset']));

        if ($host === '' || $user === '') {
            throw new RuntimeException('Host y usuario de base de datos son obligatorios.');
        }
        if ($port === false || $port < 1 || $port > 65535) {
            throw new RuntimeException('El puerto de base de datos debe estar entre 1 y 65535.');
        }
        if (preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
            throw new RuntimeException('El nombre de la base de datos contiene caracteres inválidos.');
        }
        if ($charset !== 'utf8mb4') {
            throw new RuntimeException('El charset de base de datos debe ser utf8mb4.');
        }
        if (
            $password === ''
            || str_starts_with($user, 'CAMBIAR_')
            || str_starts_with($password, 'CAMBIAR_')
        ) {
            throw new RuntimeException(
                'Configura un usuario de aplicación con contraseña segura en config/database.php.'
            );
        }

        return [
            'host' => $host,
            'port' => $port,
            'name' => $name,
            'user' => $user,
            'password' => $password,
            'charset' => $charset,
        ];
    }

    /**
     * Traduce errores conocidos de MySQL/MariaDB a excepciones de dominio.
     */
    public static function translate(PDOException $e): Throwable
    {
        $state = (string) ($e->errorInfo[0] ?? '');
        $code = (int) ($e->errorInfo[1] ?? 0);
        $message = (string) ($e->errorInfo[2] ?? '');

        if ($state === '45000') {
            return new DomainException($message !== '' ? $message : 'Operación no permitida.');
        }
        if ($code === 1062) {
            if (str_contains($message, 'uq_rooms_slug')) {
                return new DomainException('Ya existe una habitación con un identificador similar.');
            }
            if (str_contains($message, 'uq_rooms_name')) {
                return new DomainException('Ya existe una habitación con ese nombre.');
            }
            if (str_contains($message, 'uq_room_types_name')) {
                return new DomainException('Ya existe un tipo de habitación con ese nombre.');
            }
            if (str_contains($message, 'uq_users_email')) {
                return new DomainException('El correo ya está registrado.');
            }
            if (str_contains($message, 'uq_reservations_code')) {
                return new DomainException('No se pudo generar un código único de reserva.');
            }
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

    /**
     * Ejecuta una consulta o procedimiento almacenado parametrizado y devuelve todas las filas.
     */
    public static function call(string $sql, array $params = []): array
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
        $stmt->closeCursor();

        return $rows;
    }
}
