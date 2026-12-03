<?php

declare(strict_types=1);

final class Security
{
    private const ALLOWED_GUEST_REDIRECTS = [
        '/index.php',
        '/rooms.php',
        '/about.php',
        '/availability.php',
        '/reservations.php',
        '/account.php',
        '/contact.php',
    ];

    public static function startSession(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        if (PHP_VERSION_ID < 80400) {
            ini_set('session.sid_length', '48');
            ini_set('session.sid_bits_per_character', '6');
        }

        session_name(SESSION_NAME);
        session_set_cookie_params(self::cookieParams(0));
        session_start();

        $now = time();
        $last = (int) ($_SESSION['last_activity'] ?? $now);
        if ($now - $last > SESSION_IDLE_SECONDS) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['last_activity'] = $now;
    }

    public static function sendHeaders(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        header(
            "Content-Security-Policy: default-src 'self'; "
            . "script-src 'self'; "
            . "style-src 'self' https://fonts.googleapis.com; "
            . "font-src https://fonts.gstatic.com; "
            . "img-src 'self' data: blob:; "
            . "connect-src 'self'; "
            . "form-action 'self'; "
            . "frame-ancestors 'none'; "
            . "base-uri 'self'"
        );
    }

    public static function isHttps(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }

    public static function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public static function clientIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . self::escape(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(mixed $token): bool
    {
        return is_string($token) && hash_equals(self::csrfToken(), $token);
    }

    public static function requirePost(bool $json = false): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            if ($json) {
                header('Allow: POST');
                self::json(['ok' => false, 'error' => 'Método no permitido.'], 405);
            }
            http_response_code(405);
            header('Allow: POST');
            exit('Método no permitido.');
        }

        if (!self::verifyCsrf($_POST['csrf_token'] ?? null)) {
            if ($json) {
                self::json(
                    ['ok' => false, 'error' => 'Solicitud inválida o expirada. Recarga la página e inténtalo de nuevo.'],
                    403
                );
            }
            http_response_code(403);
            exit('Solicitud inválida o expirada. Regresa e inténtalo de nuevo.');
        }
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
            'avatar_path' => isset($user['avatar_path']) && is_string($user['avatar_path'])
                ? $user['avatar_path']
                : null,
        ];
    }

    /**
     * Sincroniza datos del perfil en la sesión activa sin invalidar el token CSRF.
     */
    public static function syncUserSession(array $user): void
    {
        if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
            return;
        }

        $_SESSION['user']['name'] = (string) ($user['name'] ?? $_SESSION['user']['name'] ?? '');
        $_SESSION['user']['email'] = (string) ($user['email'] ?? $_SESSION['user']['email'] ?? '');
        $_SESSION['user']['avatar_path'] = isset($user['avatar_path'])
            && is_string($user['avatar_path'])
            && $user['avatar_path'] !== ''
            ? $user['avatar_path']
            : null;
    }

    public static function logout(): void
    {
        self::clearRememberCookie();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (ini_get('session.use_cookies')) {
                $params = self::cookieParams(0);
                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'],
                ]);
            }
            session_destroy();
        }
    }

    /**
     * Emite una cookie persistente HttpOnly para restaurar la sesión de huésped.
     */
    public static function issueRememberCookie(int $userId): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $token = RememberToken::issue($userId, REMEMBER_COOKIE_DAYS);
        $expires = time() + (REMEMBER_COOKIE_DAYS * 86400);
        setcookie(REMEMBER_COOKIE_NAME, $token, self::rememberCookieOptions($expires));
        $_COOKIE[REMEMBER_COOKIE_NAME] = $token;
    }

    /**
     * Revoca el token persistente en base de datos y expira la cookie en el navegador.
     */
    public static function clearRememberCookie(): void
    {
        $rawToken = $_COOKIE[REMEMBER_COOKIE_NAME] ?? null;
        if (is_string($rawToken) && $rawToken !== '') {
            RememberToken::revokeByToken($rawToken);
        }
        unset($_COOKIE[REMEMBER_COOKIE_NAME]);

        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        setcookie(REMEMBER_COOKIE_NAME, '', self::rememberCookieOptions(time() - 42000));
    }

    /**
     * Intenta restaurar la sesión de un huésped a partir de la cookie persistente.
     *
     * @return array<string, mixed>|null
     */
    public static function restoreFromRememberCookie(): ?array
    {
        $rawToken = $_COOKIE[REMEMBER_COOKIE_NAME] ?? null;
        if (!is_string($rawToken) || $rawToken === '') {
            return null;
        }

        $result = RememberToken::consumeAndRotate($rawToken, REMEMBER_COOKIE_DAYS);
        if ($result === null) {
            self::clearRememberCookie();
            return null;
        }

        $user = $result['user'];
        self::login($user);

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            $expires = time() + (REMEMBER_COOKIE_DAYS * 86400);
            setcookie(REMEMBER_COOKIE_NAME, $result['token'], self::rememberCookieOptions($expires));
            $_COOKIE[REMEMBER_COOKIE_NAME] = $result['token'];
        }

        return $user;
    }

    public static function currentUser(): ?array
    {
        $user = $_SESSION['user'] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function requireAdmin(bool $json = false): array
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }

        $session = self::currentUser();
        $user = $session !== null && isset($session['id'])
            ? User::findById((int) $session['id'])
            : null;
        if ($user === null || (int) $user['is_active'] !== 1) {
            self::logout();
            if ($json) {
                self::json(['ok' => false, 'error' => 'No autorizado.'], 401);
            }
            self::redirect('/admin/login.php');
        }

        if ($user['role'] !== 'admin') {
            if ($json) {
                self::json(['ok' => false, 'error' => 'Acceso denegado.'], 403);
            }
            self::logout();
            self::redirect('/admin/login.php');
        }

        return $user;
    }

    public static function redirect(string $path): never
    {
        if (
            preg_match('/[\x00-\x1F\x7F\\\\]/', $path) === 1
            || !str_starts_with($path, '/')
            || str_starts_with($path, '//')
            || str_contains($path, '://')
        ) {
            throw new InvalidArgumentException('Solo se permiten redirecciones internas.');
        }

        header('Location: ' . App::url($path));
        exit;
    }

    /**
     * Valida un destino de redirección para huéspedes contra una lista blanca interna.
     */
    public static function safeGuestRedirect(?string $target, string $default = '/index.php'): string
    {
        $raw = trim((string) $target);
        if ($raw === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $raw) === 1) {
            return $default;
        }
        if (str_starts_with($raw, '//') || str_contains($raw, '://')) {
            return $default;
        }

        $candidate = str_starts_with($raw, '/') ? $raw : '/' . $raw;
        $parts = parse_url($candidate);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user'])) {
            return $default;
        }

        $path = $parts['path'] ?? '';
        if (!in_array($path, self::ALLOWED_GUEST_REDIRECTS, true)) {
            return $default;
        }

        $safe = $path;
        if (isset($parts['query']) && $parts['query'] !== '') {
            $safe .= '?' . $parts['query'];
        }
        if (isset($parts['fragment']) && $parts['fragment'] !== '') {
            $safe .= '#' . $parts['fragment'];
        }

        return $safe;
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return is_array($flash) ? $flash : null;
    }

    public static function rememberForm(array $old, array $errors): void
    {
        $_SESSION['form'] = ['old' => $old, 'errors' => $errors];
    }

    public static function pullForm(): array
    {
        $form = $_SESSION['form'] ?? ['old' => [], 'errors' => []];
        unset($_SESSION['form']);

        return $form;
    }

    /**
     * @return array{lifetime: int, path: string, secure: bool, httponly: bool, samesite: string}
     */
    private static function cookieParams(int $expires): array
    {
        $cookiePath = BASE_URL === '' ? '/' : BASE_URL . '/';

        return [
            'lifetime' => $expires,
            'path' => $cookiePath,
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    /**
     * @return array{expires: int, path: string, secure: bool, httponly: bool, samesite: string}
     */
    private static function rememberCookieOptions(int $expires): array
    {
        $cookiePath = BASE_URL === '' ? '/' : BASE_URL . '/';

        return [
            'expires' => $expires,
            'path' => $cookiePath,
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }
}
