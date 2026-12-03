<?php

declare(strict_types=1);

final class App
{
    /**
     * Normaliza una ruta base para URLs internas sin barra diagonal final.
     */
    public static function normalizeBaseUrl(string $baseUrl): string
    {
        $trimmed = trim(str_replace('\\', '/', $baseUrl));
        if ($trimmed === '' || $trimmed === '/') {
            return '';
        }

        $segments = array_values(array_filter(
            explode('/', trim($trimmed, '/')),
            static fn (string $segment): bool => $segment !== ''
        ));

        if ($segments === []) {
            return '';
        }

        $encoded = array_map(
            static fn (string $segment): string => rawurlencode(rawurldecode($segment)),
            $segments
        );

        return '/' . implode('/', $encoded);
    }

    /**
     * Detecta la ruta base comparando SCRIPT_FILENAME contra BASE_PATH y SCRIPT_NAME.
     */
    public static function detectBaseUrl(
        string $scriptName,
        string $scriptFilename,
        string $basePath
    ): string {
        if ($scriptName === '' || $scriptFilename === '' || $basePath === '') {
            return '';
        }

        $normalizedBase = rtrim(str_replace('\\', '/', $basePath), '/');
        $normalizedFile = str_replace('\\', '/', $scriptFilename);
        $prefixWithSlash = $normalizedBase . '/';

        $matchesBase = DIRECTORY_SEPARATOR === '\\'
            ? str_starts_with(strtolower($normalizedFile), strtolower($prefixWithSlash))
            : str_starts_with($normalizedFile, $prefixWithSlash);

        if (!$matchesBase) {
            return '';
        }

        $relativeScript = substr($normalizedFile, strlen($normalizedBase));
        $normalizedScriptName = str_replace('\\', '/', $scriptName);

        if (str_ends_with(strtolower($normalizedScriptName), strtolower($relativeScript))) {
            $prefix = substr(
                $normalizedScriptName,
                0,
                strlen($normalizedScriptName) - strlen($relativeScript)
            );
            return self::normalizeBaseUrl($prefix);
        }

        return '';
    }

    /**
     * Resuelve BASE_URL usando configuración explícita o autodetección web.
     */
    public static function resolveBaseUrl(?string $configured): string
    {
        if ($configured !== null && trim($configured) !== '') {
            return self::normalizeBaseUrl($configured);
        }

        if (PHP_SAPI === 'cli') {
            return '';
        }

        return self::detectBaseUrl(
            (string) ($_SERVER['SCRIPT_NAME'] ?? ''),
            (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''),
            BASE_PATH
        );
    }

    /**
     * Construye una URL interna relativa a la raíz del proyecto.
     */
    public static function url(string $path = ''): string
    {
        if ($path === '' || $path === '/') {
            return BASE_URL === '' ? '/' : BASE_URL . '/';
        }

        return BASE_URL . '/' . ltrim($path, '/');
    }
}
