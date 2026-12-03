<?php

declare(strict_types=1);

final class RoomType
{
    public static function fromInput(array $input): array
    {
        return [
            'name' => trim((string) ($input['name'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'is_active' => isset($input['is_active']) ? 1 : 0,
        ];
    }

    public static function validate(array $data): array
    {
        $errors = [];
        $length = mb_strlen($data['name']);
        if ($length < 2 || $length > 80) {
            $errors['name'] = 'El nombre debe tener entre 2 y 80 caracteres.';
        }
        if (mb_strlen($data['description']) > 255) {
            $errors['description'] = 'La descripción no puede superar 255 caracteres.';
        }
        return $errors;
    }

    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT t.*, COUNT(r.id) AS room_count
             FROM room_types t
             LEFT JOIN rooms r ON r.room_type_id = t.id
             GROUP BY t.id
             ORDER BY t.name'
        )->fetchAll();
    }

    public static function options(?int $includeId = null): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, name FROM room_types
             WHERE is_active = 1 OR id = :id
             ORDER BY name'
        );
        $stmt->execute(['id' => $includeId ?? 0]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM room_types WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO room_types (name, description, is_active)
             VALUES (:name, :description, :is_active)'
        );
        try {
            $stmt->execute([
                'name' => $data['name'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'is_active' => $data['is_active'],
            ]);
        } catch (PDOException $e) {
            throw self::translate($e);
        }
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE room_types
             SET name = :name, description = :description, is_active = :is_active
             WHERE id = :id'
        );
        try {
            $stmt->execute([
                'name' => $data['name'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'is_active' => $data['is_active'],
                'id' => $id,
            ]);
        } catch (PDOException $e) {
            throw self::translate($e);
        }
    }

    public static function delete(int $id): void
    {
        try {
            Database::connection()
                ->prepare('DELETE FROM room_types WHERE id = :id')
                ->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                throw new DomainException(
                    'No se puede eliminar: hay habitaciones asociadas a este tipo.'
                );
            }
            throw Database::translate($e);
        }
    }

    private static function translate(PDOException $e): Throwable
    {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            return new DomainException('Ya existe un tipo de habitación con ese nombre.');
        }
        return Database::translate($e);
    }
}
