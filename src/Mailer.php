<?php

declare(strict_types=1);

final class Mailer
{
    /**
     * Envía el correo de confirmación para una reserva activa.
     *
     * @param array<string, mixed> $reservation
     */
    public static function sendReservationConfirmation(array $reservation): bool
    {
        $code = self::sanitizeText((string) ($reservation['code'] ?? ''));
        $status = (string) ($reservation['status'] ?? '');
        if ($status !== 'confirmed') {
            error_log(
                'Mailer: se omitió confirmación para reserva '
                . ($code !== '' ? $code : '(sin código)')
                . ' con estado "' . $status . '".'
            );
            return false;
        }

        $content = self::buildConfirmationContent($reservation);
        return self::send(
            (string) ($reservation['contact_email'] ?? ''),
            $content['subject'],
            $content['body'],
            'confirmación ' . $code
        );
    }

    /**
     * Envía el correo de notificación cuando una reserva ha sido cancelada.
     *
     * @param array<string, mixed> $reservation
     */
    public static function sendReservationCancellation(array $reservation): bool
    {
        $code = self::sanitizeText((string) ($reservation['code'] ?? ''));
        $status = (string) ($reservation['status'] ?? '');
        if ($status !== 'cancelled') {
            error_log(
                'Mailer: se omitió cancelación para reserva '
                . ($code !== '' ? $code : '(sin código)')
                . ' con estado "' . $status . '".'
            );
            return false;
        }

        $content = self::buildCancellationContent($reservation);
        return self::send(
            (string) ($reservation['contact_email'] ?? ''),
            $content['subject'],
            $content['body'],
            'cancelación ' . $code
        );
    }

    /**
     * Envía un mensaje del formulario público de contacto hacia el buzón del hotel.
     */
    public static function sendContactMessage(
        string $name,
        string $email,
        string $subject,
        string $message
    ): bool {
        $cleanName = self::sanitizeText($name);
        $cleanEmail = trim($email);
        $cleanSubject = self::sanitizeText($subject);
        if (!self::isValidEmailAddress($cleanEmail) || $cleanName === '' || $cleanSubject === '') {
            return false;
        }

        $recipient = trim((string) (defined('MAIL_REPLY_TO') ? MAIL_REPLY_TO : MAIL_FROM_ADDRESS));
        $fullSubject = '[Contacto Web] ' . $cleanSubject . ' - ' . MAIL_FROM_NAME;
        $body = "Nuevo mensaje recibido desde el formulario de contacto:\n\n"
            . "Nombre: {$cleanName}\n"
            . "Correo del remitente: {$cleanEmail}\n"
            . "Asunto: {$cleanSubject}\n\n"
            . "Mensaje:\n"
            . str_replace(["\r\n", "\r"], "\n", trim($message)) . "\n";

        return self::send($recipient, $fullSubject, $body, 'contacto web');
    }

    /**
     * Construye asunto y cuerpo UTF-8 para la confirmación de reserva.
     *
     * @param array<string, mixed> $reservation
     * @return array{subject: string, body: string}
     */
    public static function buildConfirmationContent(array $reservation): array
    {
        $code = self::sanitizeText((string) ($reservation['code'] ?? ''));
        $guestName = self::sanitizeText((string) ($reservation['guest_name'] ?? 'Huésped'));

        $subject = 'Confirmación de tu reserva ' . $code . ' - ' . MAIL_FROM_NAME;
        $body = "Hola {$guestName},\n\n"
            . "Tu reserva en " . MAIL_FROM_NAME . " ha sido confirmada.\n\n"
            . "Resumen de la reserva:\n"
            . self::summary($reservation)
            . "\n" . self::hotelContactBlock()
            . "\nTe esperamos pronto.\n"
            . MAIL_FROM_NAME . "\n";

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    /**
     * Construye asunto y cuerpo UTF-8 para la cancelación de reserva.
     *
     * @param array<string, mixed> $reservation
     * @return array{subject: string, body: string}
     */
    public static function buildCancellationContent(array $reservation): array
    {
        $code = self::sanitizeText((string) ($reservation['code'] ?? ''));
        $guestName = self::sanitizeText((string) ($reservation['guest_name'] ?? 'Huésped'));

        $subject = 'Cancelación de tu reserva ' . $code . ' - ' . MAIL_FROM_NAME;
        $body = "Hola {$guestName},\n\n"
            . "Te informamos que tu reserva en " . MAIL_FROM_NAME . " ha sido cancelada.\n\n"
            . "Resumen de la reserva cancelada:\n"
            . self::summary($reservation)
            . "\n" . self::hotelContactBlock()
            . "\nSi necesitas realizar una nueva solicitud o tienes dudas, contáctanos.\n"
            . MAIL_FROM_NAME . "\n";

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    /**
     * Formatea el resumen de la reserva sin datos financieros.
     *
     * @param array<string, mixed> $reservation
     */
    private static function summary(array $reservation): string
    {
        $code = self::sanitizeText((string) ($reservation['code'] ?? ''));
        $roomName = self::sanitizeText((string) ($reservation['room_name'] ?? ''));
        $roomType = self::sanitizeText((string) ($reservation['room_type_name'] ?? ''));
        $checkIn = Reservation::formatDate((string) ($reservation['check_in'] ?? ''));
        $checkOut = Reservation::formatDate((string) ($reservation['check_out'] ?? ''));
        $nights = isset($reservation['nights']) ? (int) $reservation['nights'] : 0;
        $adults = (int) ($reservation['adults'] ?? 0);
        $children = (int) ($reservation['children'] ?? 0);

        $lines = [
            'Código de reserva: ' . $code,
            'Habitación: ' . $roomName,
            'Tipo de habitación: ' . ($roomType !== '' ? $roomType : 'Estándar'),
            'Fecha de llegada: ' . $checkIn,
            'Fecha de salida: ' . $checkOut,
        ];
        if ($nights > 0) {
            $lines[] = 'Estancia: ' . $nights . ' ' . ($nights === 1 ? 'noche' : 'noches');
        }
        $lines[] = 'Huéspedes: ' . $adults . ' ' . ($adults === 1 ? 'adulto' : 'adultos')
            . ', ' . $children . ' ' . ($children === 1 ? 'niño' : 'niños');

        return implode("\n", $lines) . "\n";
    }

    /**
     * Devuelve el bloque estándar de contacto del hotel.
     */
    private static function hotelContactBlock(): string
    {
        $replyTo = defined('MAIL_REPLY_TO') ? MAIL_REPLY_TO : MAIL_FROM_ADDRESS;
        $address = defined('HOTEL_ADDRESS')
            ? HOTEL_ADDRESS
            : 'C. 15 410, Paseos de Chenkú, 97219 Mérida, Yucatán.';
        $phone = defined('HOTEL_PHONE') ? HOTEL_PHONE : '+52 (999) 657 5243';

        return "Datos de contacto del hotel:\n"
            . "Hotel: " . MAIL_FROM_NAME . "\n"
            . "Dirección: " . $address . "\n"
            . "Teléfono: " . $phone . "\n"
            . "Correo: " . $replyTo . "\n";
    }

    /**
     * Valida y envía un correo UTF-8 usando la función nativa mail().
     */
    private static function send(
        string $to,
        string $subject,
        string $body,
        string $context = 'notificación'
    ): bool {
        $to = trim($to);
        if (!self::isValidEmailAddress($to)) {
            error_log('Mailer: destinatario inválido para ' . $context . '.');
            return false;
        }

        $from = trim((string) MAIL_FROM_ADDRESS);
        $replyTo = trim((string) (defined('MAIL_REPLY_TO') ? MAIL_REPLY_TO : $from));
        if (!self::isValidEmailAddress($from) || !self::isValidEmailAddress($replyTo)) {
            error_log('Mailer: dirección de remitente o Reply-To inválida para ' . $context . '.');
            return false;
        }

        if (self::hasHeaderInjection($subject)) {
            error_log('Mailer: asunto rechazado por caracteres de control en ' . $context . '.');
            return false;
        }

        $cleanSubject = self::sanitizeText($subject);
        $cleanFromName = self::sanitizeText((string) MAIL_FROM_NAME);
        if ($cleanFromName === '') {
            $cleanFromName = 'Jetlag Express Inn';
        }

        $encodedFromName = self::encodeHeaderValue($cleanFromName);
        $encodedSubject = self::encodeHeaderValue($cleanSubject);
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);

        $headers = [
            'From: ' . $encodedFromName . ' <' . $from . '>',
            'Reply-To: ' . $replyTo,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'Auto-Submitted: auto-generated',
        ];

        $mailWarning = null;
        set_error_handler(static function (int $severity, string $message) use (&$mailWarning): bool {
            $mailWarning = $message;
            return true;
        });

        try {
            $sent = mail($to, $encodedSubject, $normalizedBody, implode("\r\n", $headers));
        } finally {
            restore_error_handler();
        }

        if (!$sent) {
            $reason = self::sanitizeErrorReason($mailWarning);
            error_log(
                'Mailer: fallo al enviar ' . $context
                . ($reason !== '' ? ' (' . $reason . ')' : '')
            );
        }

        return $sent;
    }

    /**
     * Valida que una dirección de correo sea válida y carezca de saltos de línea o bytes nulos.
     */
    public static function isValidEmailAddress(string $email): bool
    {
        if ($email === '' || strlen($email) > 190 || self::hasHeaderInjection($email)) {
            return false;
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Detecta caracteres de control usados para inyección de encabezados MIME/SMTP.
     */
    private static function hasHeaderInjection(string $value): bool
    {
        return preg_match('/[\r\n\0]/', $value) === 1;
    }

    /**
     * Elimina caracteres de control de una cadena de una sola línea.
     */
    private static function sanitizeText(string $value): string
    {
        return trim((string) preg_replace('/[\r\n\0]+/', ' ', $value));
    }

    /**
     * Codifica un valor de encabezado en formato RFC 2047 UTF-8 Base64.
     */
    private static function encodeHeaderValue(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    /**
     * Resume el error técnico de mail() sin exponer credenciales ni rutas sensibles innecesarias.
     */
    private static function sanitizeErrorReason(?string $warning): string
    {
        if ($warning === null || trim($warning) === '') {
            return '';
        }

        $clean = self::sanitizeText($warning);
        $clean = (string) preg_replace('/(password|passwd|pwd|auth_password)\s*[:=]\s*\S+/i', '$1=[REDACTED]', $clean);

        return function_exists('mb_substr')
            ? mb_substr($clean, 0, 220)
            : substr($clean, 0, 220);
    }
}
