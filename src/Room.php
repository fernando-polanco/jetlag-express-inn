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

    /**
     * Valida datos de habitación y coherencia con el estado del tipo asociado.
     */
    public static function validate(array $data, ?array $existing = null): array
    {
        $errors = [];
        $length = mb_strlen($data['name']);
        if ($length < 3 || $length > 120) {
            $errors['name'] = 'El nombre debe tener entre 3 y 120 caracteres.';
        }

        $type = $data['room_type_id'] > 0 ? RoomType::find($data['room_type_id']) : null;
        if ($type === null) {
            $errors['room_type_id'] = 'Selecciona un tipo de habitación válido.';
        } elseif ((int) $type['is_active'] !== 1) {
            $sameInactiveType = $existing !== null
                && (int) $existing['room_type_id'] === $data['room_type_id'];
            if ($data['is_active'] === 1) {
                $errors['room_type_id'] = 'No se puede activar una habitación con un tipo inactivo.';
            } elseif (!$sameInactiveType) {
                $errors['room_type_id'] = 'Selecciona un tipo de habitación activo.';
            }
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
        $stmt = Database::connection()->prepare(
            'SELECT id, slug, name, room_type_id, room_type_name, room_type_active,
                    capacity, description, image_path, is_active, created_at, updated_at
             FROM v_rooms_catalog
             WHERE id = :id'
        );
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

    /**
     * Obtiene las habitaciones activas con tipo de habitación activo para el catálogo público.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function publicCatalog(): array
    {
        return Database::connection()->query(
            'SELECT id, slug, name, room_type_id, room_type_name,
                    capacity, description, image_path
             FROM v_rooms_catalog
             WHERE is_active = 1
               AND room_type_active = 1
             ORDER BY id ASC'
        )->fetchAll();
    }

    /**
     * Crea una habitación generando un slug único (reintenta una vez ante colisión).
     */
    public static function create(array $data, ?string $imagePath): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO rooms
               (slug, name, room_type_id, capacity, description, image_path, is_active)
             VALUES
               (:slug, :name, :room_type_id, :capacity, :description, :image_path, :is_active)'
        );

        for ($attempt = 0; $attempt < 2; $attempt++) {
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
                return (int) $pdo->lastInsertId();
            } catch (PDOException $e) {
                $isSlugCollision = (int) ($e->errorInfo[1] ?? 0) === 1062
                    && str_contains((string) ($e->errorInfo[2] ?? ''), 'uq_rooms_slug');
                if ($isSlugCollision && $attempt === 0) {
                    continue;
                }
                throw Database::translate($e);
            }
        }

        throw new DomainException('No se pudo generar un identificador único para la habitación.');
    }

    /**
     * Actualiza una habitación en transacción y devuelve la imagen anterior si existía.
     */
    public static function update(int $id, array $data, ?string $imagePath): ?string
    {
        $pdo = Database::connection();
        $startedTx = !$pdo->inTransaction();
        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            $lockStmt = $pdo->prepare(
                'SELECT name, slug, image_path FROM rooms WHERE id = :id FOR UPDATE'
            );
            $lockStmt->execute(['id' => $id]);
            $current = $lockStmt->fetch();

            if ($current === false) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw new DomainException('La habitación indicada no existe.');
            }

            $slug = $current['name'] !== $data['name']
                ? self::uniqueSlug($data['name'], $id)
                : (string) $current['slug'];

            $sql = 'UPDATE rooms
                    SET slug = :slug, name = :name, room_type_id = :room_type_id,
                        capacity = :capacity, description = :description, is_active = :is_active';
            $params = [
                'slug' => $slug,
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

            $pdo->prepare($sql . ' WHERE id = :id')->execute($params);

            if ($startedTx) {
                $pdo->commit();
            }

            return $current['image_path'] !== null ? (string) $current['image_path'] : null;
        } catch (PDOException $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw Database::translate($e);
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Elimina una habitación en transacción y devuelve su imagen asociada para limpieza posterior.
     */
    public static function delete(int $id): ?string
    {
        $pdo = Database::connection();
        $startedTx = !$pdo->inTransaction();
        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            $lockStmt = $pdo->prepare('SELECT image_path FROM rooms WHERE id = :id FOR UPDATE');
            $lockStmt->execute(['id' => $id]);
            $current = $lockStmt->fetch();

            if ($current === false) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw new DomainException('La habitación indicada no existe.');
            }

            $pdo->prepare('DELETE FROM rooms WHERE id = :id')->execute(['id' => $id]);

            if ($startedTx) {
                $pdo->commit();
            }

            return $current['image_path'] !== null ? (string) $current['image_path'] : null;
        } catch (PDOException $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                throw new DomainException(
                    'No se puede eliminar: la habitación tiene reservas. Desactívala en su lugar.'
                );
            }
            throw Database::translate($e);
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function slugify(string $name): string
    {
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ñ' => 'n', 'ç' => 'c',
        ];
        $slug = strtr(mb_strtolower($name, 'UTF-8'), $map);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-');

        return $slug === '' ? 'habitacion' : substr($slug, 0, 70);
    }

    private static function uniqueSlug(string $name, ?int $excludeId = null): string
    {
        $base = self::slugify($name);
        $slug = $base;
        $suffix = 2;
        $stmt = Database::connection()->prepare(
            'SELECT 1 FROM rooms WHERE slug = :slug AND (:exclude_id IS NULL OR id <> :exclude_id)'
        );

        while (true) {
            $stmt->execute(['slug' => $slug, 'exclude_id' => $excludeId]);
            if ($stmt->fetchColumn() === false) {
                return $slug;
            }
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
    }
}
