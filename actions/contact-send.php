<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requirePost();

$honeypot = trim((string) ($_POST['website'] ?? ''));
if ($honeypot !== '') {
    Security::flash('success', 'Gracias por tu mensaje. Nuestro equipo se pondrá en contacto pronto.');
    Security::redirect('/contact.php');
}

$now = time();
$lastSent = (int) ($_SESSION['contact_last_sent_at'] ?? 0);
if ($lastSent > 0 && ($now - $lastSent) < 30) {
    Security::flash('error', 'Por favor espera unos segundos antes de enviar otro mensaje.');
    Security::redirect('/contact.php');
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

$errors = [];
$nameLength = mb_strlen($name);
if ($nameLength < 2 || $nameLength > 100 || preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
    $errors['name'] = 'Ingresa un nombre válido (entre 2 y 100 caracteres).';
}

if ($email === '' || mb_strlen($email) > 190 || !Mailer::isValidEmailAddress($email)) {
    $errors['email'] = 'Ingresa un correo electrónico válido.';
}

$subjectLength = mb_strlen($subject);
if ($subjectLength < 3 || $subjectLength > 120 || preg_match('/[\x00-\x1F\x7F]/', $subject) === 1) {
    $errors['subject'] = 'El asunto debe tener entre 3 y 120 caracteres válidos.';
}

$messageLength = mb_strlen($message);
if ($messageLength < 10 || $messageLength > 1000) {
    $errors['message'] = 'El mensaje debe tener entre 10 y 1000 caracteres.';
}

if ($errors !== []) {
    Security::rememberForm([
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $message,
    ], $errors);
    Security::redirect('/contact.php');
}

$sent = Mailer::sendContactMessage($name, $email, $subject, $message);
if ($sent) {
    $_SESSION['contact_last_sent_at'] = $now;
    Security::flash('success', 'Tu mensaje fue enviado correctamente. Te responderemos a la brevedad.');
} else {
    Security::rememberForm([
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $message,
    ], ['form' => 'No fue posible enviar el mensaje en este momento. Inténtalo más tarde o contáctanos por teléfono.']);
}

Security::redirect('/contact.php');
