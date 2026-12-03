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
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_WINDOW_MINUTES', 15);
define('PASSWORD_MIN_LENGTH', 8);
define('MAIL_FROM_ADDRESS', 'contacto@jetlagexpressinn.com');
define('MAIL_FROM_NAME', 'Jetlag Express Inn');
define('ROOM_IMAGE_DIR', BASE_PATH . '/assets/images/rooms/');
define('ROOM_IMAGE_PREFIX', 'room-');
define('ROOM_IMAGE_MAX_BYTES', 2097152);
