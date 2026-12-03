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

    public static function validate(array $data, ?int $id = null): array
    {
        $errors = [];
        $length = mb_strlen($data['name']);
        if ($length < 2 || $length > 80) {
            $errors['name'] = 'El nombre debe tener entre 2 y 80 caracteres.';
        }
        if (mb_strlen($data['description']) > 255) {
            $errors['description'] = 'La descripción no puede superar 255 caracteres.';
        }

        if ($id !== null && $data['is_active'] === 0) {
            $stmt = Database::connection()->prepare(
                'SELECT COUNT(*) FROM rooms WHERE room_type_id = :id AND is_active = 1'
            );
            $stmt->execute(['id' => $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors['form'] = 'Desactiva primero las habitaciones activas asociadas a este tipo.';
            }
        }

        return $errors;
    }

    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT t.id, t.name, t.description, t.is_active, t.created_at, t.updated_at,
                    COUNT(r.id) AS room_count
             FROM room_types t
             LEFT JOIN rooms r ON r.room_type_id = t.id
             GROUP BY t.id, t.name, t.description, t.is_active, t.created_at, t.updated_at
             ORDER BY t.name'
        )->fetchAll();
    }

    public static function options(?int $includeId = null): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, name
             FROM room_types
             WHERE is_active = 1 OR id = :id
             ORDER BY name'
        );
        $stmt->execute(['id' => $includeId ?? 0]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, name, description, is_active, created_at, updated_at
             FROM room_types
             WHERE id = :id'
        );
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
            throw Database::translate($e);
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
            throw Database::translate($e);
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
}
