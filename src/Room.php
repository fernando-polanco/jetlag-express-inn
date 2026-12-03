<?php

declare(strict_types=1);

final class Room
{
    public static function fromInput(array $input): array
    {
        return [
            'name' => trim((string) ($input['name'] ?? '')),
            'room_type_id' => (int) filter_var(
                $input['room_type_id'] ?? 0,
                FILTER_VALIDATE_INT,
                ['options' => ['default' => 0]]
            ),
            'capacity' => (int) filter_var(
                $input['capacity'] ?? 0,
                FILTER_VALIDATE_INT,
                ['options' => ['default' => 0]]
            ),
            'description' => trim((string) ($input['description'] ?? '')),
            'is_active' => isset($input['is_active']) ? 1 : 0,
        ];
    }

    public static function validate(array $data): array
    {
        $errors = [];
        $length = mb_strlen($data['name']);
        if ($length < 3 || $length > 120) {
            $errors['name'] = 'El nombre debe tener entre 3 y 120 caracteres.';
        }
        if ($data['room_type_id'] < 1 || RoomType::find($data['room_type_id']) === null) {
            $errors['room_type_id'] = 'Selecciona un tipo de habitación válido.';
        }
        if ($data['capacity'] < 1 || $data['capacity'] > 10) {
            $errors['capacity'] = 'La capacidad debe estar entre 1 y 10 huéspedes.';
        }
        if (mb_strlen($data['description']) > 500) {
            $errors['description'] = 'La descripción no puede superar 500 caracteres.';
        }
        return $errors;
    }

    public static function search(string $term = '', int $typeId = 0, string $status = ''): array
    {
        $term = mb_substr(trim($term), 0, 100);
        $status = in_array($status, ['active', 'inactive'], true) ? $status : '';
        return Database::call(
            'CALL sp_search_rooms(:term, :type_id, :status)',
            [
                'term' => addcslashes($term, '%_\\'),
                'type_id' => max(0, $typeId),
                'status' => $status,
            ]
        );
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM v_rooms_catalog WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function availableRooms(string $checkIn, string $checkOut, int $guests): array
    {
        return Database::call(
            'CALL sp_available_rooms(:check_in, :check_out, :guests)',
            ['check_in' => $checkIn, 'check_out' => $checkOut, 'guests' => $guests]
        );
    }

    public static function create(array $data, ?string $imagePath): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO rooms
               (slug, name, room_type_id, capacity, description, image_path, is_active)
             VALUES
               (:slug, :name, :room_type_id, :capacity, :description, :image_path, :is_active)'
        );
        try {
            $stmt->execute([
                'slug' => self::uniqueSlug($data['name']),
                'name' => $data['name'],
                'room_type_id' => $data['room_type_id'],
                'capacity' => $data['capacity'],
                'description' => $data['description'],
                'image_path' => $imagePath,
                'is_active' => $data['is_active'],
            ]);
        } catch (PDOException $e) {
            throw self::translate($e);
        }
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data, ?string $imagePath): void
    {
        $sql = 'UPDATE rooms
                SET name = :name, room_type_id = :room_type_id, capacity = :capacity,
                    description = :description, is_active = :is_active';
        $params = [
            'name' => $data['name'],
            'room_type_id' => $data['room_type_id'],
            'capacity' => $data['capacity'],
            'description' => $data['description'],
            'is_active' => $data['is_active'],
            'id' => $id,
        ];
        if ($imagePath !== null) {
            $sql .= ', image_path = :image_path';
            $params['image_path'] = $imagePath;
        }
        $stmt = Database::connection()->prepare($sql . ' WHERE id = :id');
        try {
            $stmt->execute($params);
        } catch (PDOException $e) {
            throw self::translate($e);
        }
    }

    public static function delete(int $id): void
    {
        try {
            Database::connection()
                ->prepare('DELETE FROM rooms WHERE id = :id')
                ->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                throw new DomainException(
                    'No se puede eliminar: la habitación tiene reservas. Desactívala en su lugar.'
                );
            }
            throw Database::translate($e);
        }
    }

    private static function translate(PDOException $e): Throwable
    {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            return new DomainException('Ya existe una habitación con ese nombre.');
        }
        return Database::translate($e);
    }

    private static function slugify(string $name): string
    {
        $map = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n'];
        $slug = strtr(mb_strtolower($name, 'UTF-8'), $map);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
        return $slug === '' ? 'habitacion' : substr($slug, 0, 70);
    }

    private static function uniqueSlug(string $name): string
    {
        $base = self::slugify($name);
        $slug = $base;
        $suffix = 2;
        $stmt = Database::connection()->prepare('SELECT 1 FROM rooms WHERE slug = :slug');
        while (true) {
            $stmt->execute(['slug' => $slug]);
            if ($stmt->fetchColumn() === false) {
                return $slug;
            }
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
    }
}
