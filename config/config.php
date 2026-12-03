<?php

declare(strict_types=1);

$localConfigFile = __DIR__ . '/app.local.php';
$localConfig = is_file($localConfigFile) ? require $localConfigFile : [];
if (!is_array($localConfig)) {
    $localConfig = [];
}

$envDebug = getenv('APP_DEBUG');
$debug = $envDebug !== false
    ? filter_var($envDebug, FILTER_VALIDATE_BOOL)
    : (bool) ($localConfig['debug'] ?? false);

$envTimezone = getenv('APP_TIMEZONE');
$timezone = $envTimezone !== false && $envTimezone !== ''
    ? $envTimezone
    : (string) ($localConfig['timezone'] ?? 'America/Merida');

date_default_timezone_set($timezone);

define('BASE_PATH', dirname(__DIR__));

$envBaseUrl = getenv('APP_BASE_URL');
$configuredBaseUrl = $envBaseUrl !== false
    ? $envBaseUrl
    : (isset($localConfig['base_url']) ? (string) $localConfig['base_url'] : null);

define('BASE_URL', App::resolveBaseUrl($configuredBaseUrl));
define('APP_DEBUG', $debug);
define('APP_TIMEZONE', $timezone);
define('SESSION_NAME', 'jetlag_sid');
define('SESSION_IDLE_SECONDS', 1800);
define('REMEMBER_COOKIE_NAME', 'jetlag_remember');
define('REMEMBER_COOKIE_DAYS', 30);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_WINDOW_MINUTES', 15);
define('PASSWORD_MIN_LENGTH', 8);
$envMailFromAddress = getenv('MAIL_FROM_ADDRESS');
$mailFromAddress = $envMailFromAddress !== false && trim($envMailFromAddress) !== ''
    ? trim($envMailFromAddress)
    : trim((string) ($localConfig['mail_from_address'] ?? 'contacto@jetlagexpressinn.com'));

$envMailFromName = getenv('MAIL_FROM_NAME');
$mailFromName = $envMailFromName !== false && trim($envMailFromName) !== ''
    ? trim($envMailFromName)
    : trim((string) ($localConfig['mail_from_name'] ?? 'Jetlag Express Inn'));

$envMailReplyTo = getenv('MAIL_REPLY_TO');
$mailReplyTo = $envMailReplyTo !== false && trim($envMailReplyTo) !== ''
    ? trim($envMailReplyTo)
    : trim((string) ($localConfig['mail_reply_to'] ?? $mailFromAddress));

define('MAIL_FROM_ADDRESS', $mailFromAddress);
define('MAIL_FROM_NAME', $mailFromName);
define('MAIL_REPLY_TO', $mailReplyTo);
define('HOTEL_ADDRESS', 'C. 15 410, Paseos de Chenkú, 97219 Mérida, Yucatán.');
define('HOTEL_PHONE', '+52 (999) 657 5243');
define('ROOM_IMAGE_DIR', BASE_PATH . '/assets/images/rooms/');
define('ROOM_IMAGE_PREFIX', 'room-');
define('ROOM_IMAGE_MAX_BYTES', 2097152);
define('AVATAR_IMAGE_DIR', BASE_PATH . '/assets/uploads/avatars/');
define('AVATAR_PUBLIC_PREFIX', 'assets/uploads/avatars/');
define('AVATAR_IMAGE_PREFIX', 'avatar-');
define('AVATAR_IMAGE_MAX_BYTES', 2097152);
