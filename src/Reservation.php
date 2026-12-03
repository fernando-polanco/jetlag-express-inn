<?php

declare(strict_types=1);

final class Reservation
{
    public const STATUS_LABELS = [
        'confirmed' => 'Confirmada',
        'completed' => 'Finalizada',
        'cancelled' => 'Cancelada',
    ];

    public static function parseDate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    public static function formatDate(string $isoDate): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', substr($isoDate, 0, 10));
        return $date !== false ? $date->format('d/m/Y') : $isoDate;
    }

    public static function create(
        int $userId,
        int $roomId,
        string $checkIn,
        string $checkOut,
        int $adults,
        int $children,
        string $contactEmail
    ): string {
        if ($userId < 1) {
            throw new DomainException('El usuario de la reserva no es válido.');
        }
        if ($roomId < 1) {
            throw new DomainException('Selecciona una habitación válida.');
        }
        if (self::parseDate($checkIn) === null || self::parseDate($checkOut) === null) {
            throw new DomainException('Las fechas de la reserva no son válidas.');
        }
        if (filter_var($contactEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('El correo de contacto no es válido.');
        }
        if ($adults < 1 || $adults > 10 || $children < 0 || $children > 10 || ($adults + $children) > 10) {
            throw new DomainException('El número de huéspedes debe estar entre 1 y 10.');
        }
        $pdo = Database::connection();
        try {
            $stmt = $pdo->prepare(
                'CALL sp_create_reservation(
                    :user_id, :room_id, :check_in, :check_out,
                    :adults, :children, :email, @reservation_code)'
            );
            $stmt->execute([
                'user_id' => $userId,
                'room_id' => $roomId,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'adults' => $adults,
                'children' => $children,
                'email' => $contactEmail,
            ]);
            $stmt->closeCursor();
        } catch (PDOException $e) {
            throw Database::translate($e);
        }
        return (string) $pdo->query('SELECT @reservation_code')->fetchColumn();
    }

    public static function search(
        string $term = '',
        string $status = '',
        ?string $from = null,
        ?string $to = null
    ): array {
        $term = mb_substr(trim($term), 0, 100);
        $status = isset(self::STATUS_LABELS[$status]) ? $status : '';
        return Database::call(
            'CALL sp_search_reservations(:term, :status, :from_date, :to_date)',
            [
                'term' => addcslashes($term, '%_\\'),
                'status' => $status,
                'from_date' => self::parseDate($from),
                'to_date' => self::parseDate($to),
            ]
        );
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT v.id, v.code, v.user_id, v.guest_name, v.guest_email,
                    v.room_id, v.room_slug, v.room_name, v.room_type_name,
                    rm.image_path AS room_image_path,
                    v.check_in, v.check_out, v.nights, v.adults, v.children,
                    v.total_guests, v.contact_email, v.status,
                    v.confirmation_sent_at, v.created_at
             FROM v_reservations_detail v
             INNER JOIN rooms rm ON rm.id = v.room_id
             WHERE v.code = :code'
        );
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Busca una reserva por código verificando que pertenezca al usuario indicado.
     */
    public static function findOwnedByCode(string $code, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT v.id, v.code, v.user_id, v.guest_name, v.guest_email,
                    v.room_id, v.room_slug, v.room_name, v.room_type_name,
                    rm.image_path AS room_image_path,
                    v.check_in, v.check_out, v.nights, v.adults, v.children,
                    v.total_guests, v.contact_email, v.status,
                    v.confirmation_sent_at, v.created_at
             FROM v_reservations_detail v
             INNER JOIN rooms rm ON rm.id = v.room_id
             WHERE v.code = :code AND v.user_id = :user_id'
        );
        $stmt->execute(['code' => $code, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public static function listByUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT v.id, v.code, v.user_id, v.guest_name, v.guest_email,
                    v.room_id, v.room_slug, v.room_name, v.room_type_name,
                    rm.image_path AS room_image_path,
                    v.check_in, v.check_out, v.nights, v.adults, v.children,
                    v.total_guests, v.contact_email, v.status,
                    v.confirmation_sent_at, v.created_at
             FROM v_reservations_detail v
             INNER JOIN rooms rm ON rm.id = v.room_id
             WHERE v.user_id = :user_id
             ORDER BY v.check_in DESC, v.id DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    public static function auditLog(int $reservationId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT action, old_status, new_status, details, changed_at
             FROM reservation_audit_log
             WHERE reservation_id = :id
             ORDER BY changed_at DESC, id DESC'
        );
        $stmt->execute(['id' => $reservationId]);
        return $stmt->fetchAll();
    }

    public static function setStatus(string $code, string $status): void
    {
        try {
            Database::call(
                'CALL sp_set_reservation_status(:code, :status)',
                ['code' => $code, 'status' => $status]
            );
        } catch (PDOException $e) {
            throw Database::translate($e);
        }
    }

    public static function cancel(string $code, ?int $userId = null): void
    {
        $normalizedCode = strtoupper(trim($code));
        if ($normalizedCode === '') {
            throw new DomainException('El código de reserva es obligatorio.');
        }

        try {
            Database::call(
                'CALL sp_cancel_reservation(:code, :user_id)',
                ['code' => $normalizedCode, 'user_id' => $userId]
            );
        } catch (PDOException $e) {
            throw Database::translate($e);
        }
    }

    public static function markNotified(string $code): void
    {
        Database::connection()
            ->prepare(
                "UPDATE reservations
                 SET confirmation_sent_at = NOW()
                 WHERE code = :code AND status = 'confirmed'"
            )
            ->execute(['code' => $code]);
    }

    public static function summary(): array
    {
        $row = Database::connection()->query('SELECT * FROM v_dashboard_summary')->fetch();
        return $row === false ? [] : $row;
    }

    public static function todayOccupancy(): array
    {
        return Database::connection()->query(
            'SELECT * FROM v_room_occupancy_today ORDER BY room_name'
        )->fetchAll();
    }

    public static function occupancyReport(string $from, string $to): array
    {
        return Database::call(
            'CALL sp_occupancy_report(:from_date, :to_date)',
            ['from_date' => $from, 'to_date' => $to]
        );
    }

    /**
     * Formatea una fila de reserva para respuestas JSON seguras hacia el huésped.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function toPublicArray(array $row): array
    {
        $code = (string) $row['code'];
        $status = (string) $row['status'];
        $checkIn = substr((string) $row['check_in'], 0, 10);
        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        $imageFile = trim((string) ($row['room_image_path'] ?? ''));
        if ($imageFile === '') {
            $imageFile = 'room-1.png';
        }

        return [
            'code' => $code,
            'room_id' => (int) $row['room_id'],
            'room_slug' => (string) $row['room_slug'],
            'room_name' => (string) $row['room_name'],
            'room_type_name' => (string) $row['room_type_name'],
            'image_url' => App::url('assets/images/rooms/' . $imageFile),
            'check_in' => $checkIn,
            'check_out' => substr((string) $row['check_out'], 0, 10),
            'nights' => (int) $row['nights'],
            'adults' => (int) $row['adults'],
            'children' => (int) $row['children'],
            'total_guests' => (int) $row['total_guests'],
            'contact_email' => (string) $row['contact_email'],
            'status' => $status,
            'status_label' => self::STATUS_LABELS[$status] ?? $status,
            'confirmation_sent_at' => $row['confirmation_sent_at'] ?? null,
            'created_at' => (string) $row['created_at'],
            'can_cancel' => $status === 'confirmed' && $checkIn > $today,
            'voucher_url' => App::url('actions/reservation-voucher.php?code=' . rawurlencode($code)),
        ];
    }
}
