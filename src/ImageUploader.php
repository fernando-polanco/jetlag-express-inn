<?php

declare(strict_types=1);

final class ImageUploader
{
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function hasUpload(?array $file): bool
    {
        return $file !== null
            && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    public static function store(array $file, string $directory, string $prefix): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new DomainException('La imagen supera el tamaño máximo permitido (2 MB).');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new DomainException('No se pudo cargar la imagen. Inténtalo de nuevo.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp)) {
            throw new DomainException('La carga de la imagen no es válida.');
        }
        if ((int) ($file['size'] ?? 0) > ROOM_IMAGE_MAX_BYTES) {
            throw new DomainException('La imagen supera el tamaño máximo permitido (2 MB).');
        }

        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::TYPES[$mime])) {
            throw new DomainException('Formato no permitido. Usa JPG, PNG o WebP.');
        }

        $info = getimagesize($tmp);
        if ($info === false || $info[0] > 6000 || $info[1] > 6000) {
            throw new DomainException('El archivo no es una imagen válida o es demasiado grande.');
        }

        $targetDir = rtrim($directory, '/\\');
        if (!is_dir($targetDir) || !is_writable($targetDir)) {
            throw new RuntimeException('El directorio de imágenes no existe o no tiene permisos de escritura.');
        }

        $name = $prefix . bin2hex(random_bytes(8)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($tmp, $targetDir . '/' . $name)) {
            throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
        }

        return $name;
    }

    public static function delete(string $directory, ?string $filename, string $prefix): void
    {
        if ($filename === null) {
            return;
        }

        $pattern = '/^' . preg_quote($prefix, '/') . '[0-9a-f]{16}\.(jpg|png|webp)$/';
        if (preg_match($pattern, $filename) !== 1) {
            return;
        }

        $path = rtrim($directory, '/\\') . '/' . $filename;
        if (is_file($path) && !unlink($path)) {
            error_log("No se pudo eliminar la imagen: {$path}");
        }
    }
}
