<?php

declare(strict_types=1);

final class Mailer
{
    public static function sendReservationConfirmation(array $reservation): bool
    {
        $subject = 'Confirmación de tu reserva ' . $reservation['code'] . ' - Jetlag Express Inn';
        $body = "Hola {$reservation['guest_name']},\n\n"
            . "Tu reserva ha sido confirmada.\n\n"
            . self::summary($reservation)
            . "\nTe esperamos en Jetlag Express Inn.\n"
            . "Teléfono: +52 (999) 657 5243\n";
        return self::send((string) $reservation['contact_email'], $subject, $body);
    }

    public static function sendReservationCancellation(array $reservation): bool
    {
        $subject = 'Cancelación de tu reserva ' . $reservation['code'] . ' - Jetlag Express Inn';
        $body = "Hola {$reservation['guest_name']},\n\n"
            . "Tu reserva ha sido cancelada.\n\n"
            . self::summary($reservation)
            . "\nSi tienes dudas, contáctanos al +52 (999) 657 5243.\n";
        return self::send((string) $reservation['contact_email'], $subject, $body);
    }

    private static function summary(array $reservation): string
    {
        return "Código: {$reservation['code']}\n"
            . "Habitación: {$reservation['room_name']}\n"
            . 'Llegada: ' . Reservation::formatDate((string) $reservation['check_in']) . "\n"
            . 'Salida: ' . Reservation::formatDate((string) $reservation['check_out']) . "\n"
            . "Huéspedes: {$reservation['adults']} adulto(s), {$reservation['children']} niño(s)\n";
    }

    private static function send(string $to, string $subject, string $body): bool
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $from = MAIL_FROM_ADDRESS;
        $fromName = '=?UTF-8?B?' . base64_encode(MAIL_FROM_NAME) . '?=';
        $headers = [
            'From: ' . $fromName . ' <' . $from . '>',
            'Reply-To: ' . $from,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $sent = @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
        if (!$sent) {
            error_log('No se pudo enviar el correo a ' . $to);
        }
        return $sent;
    }
}
