<?php

declare(strict_types=1);

date_default_timezone_set('America/Merida');

define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', '/DAW/Proyecto%20Final/jetlag-express-inn');
define('APP_DEBUG', false);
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
