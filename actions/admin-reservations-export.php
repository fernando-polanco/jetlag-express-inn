<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requireAdmin();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Método no permitido.');
}

$reservations = Reservation::search(
    (string) ($_GET['q'] ?? ''),
    (string) ($_GET['status'] ?? ''),
    isset($_GET['from']) ? (string) $_GET['from'] : null,
    isset($_GET['to']) ? (string) $_GET['to'] : null
);

$safe = static function (mixed $value): string {
    $text = (string) $value;
    if ($text === '') {
        return '';
    }
    $trimmed = ltrim($text, " \t\r\n\0\x0B");
    if (
        strpbrk($text[0], "=+-@\t\r\n") !== false
        || ($trimmed !== '' && strpbrk($trimmed[0], "=+-@") !== false)
    ) {
        return "'" . $text;
    }

    return $text;
};

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="reservas-' . date('Ymd-His') . '.csv"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, [
    'Código', 'Huésped', 'Correo del huésped', 'Correo de contacto', 'Habitación',
    'Tipo', 'Llegada', 'Salida', 'Noches', 'Adultos', 'Niños', 'Estado', 'Registrada',
], ',', '"', '\\');

foreach ($reservations as $row) {
    fputcsv($output, [
        $row['code'],
        $safe($row['guest_name']),
        $safe($row['guest_email']),
        $safe($row['contact_email']),
        $safe($row['room_name']),
        $safe($row['room_type_name']),
        $row['check_in'],
        $row['check_out'],
        $row['nights'],
        $row['adults'],
        $row['children'],
        Reservation::STATUS_LABELS[$row['status']] ?? $row['status'],
        $row['created_at'],
    ], ',', '"', '\\');
}

fclose($output);
exit;
