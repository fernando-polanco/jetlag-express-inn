<?php

declare(strict_types=1);

return [
    // Usa null para autodetectar la ruta desde Apache, '/' para raíz o '/subruta' para subdirectorio.
    'base_url' => null,
    'debug' => false,
    'timezone' => 'America/Merida',
    // Configuración opcional de remitente de correo (las credenciales SMTP van en php.ini / sendmail.ini).
    'mail_from_address' => 'contacto@jetlagexpressinn.com',
    'mail_from_name' => 'Jetlag Express Inn',
    'mail_reply_to' => 'contacto@jetlagexpressinn.com',
];
