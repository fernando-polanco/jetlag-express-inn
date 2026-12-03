<?php

declare(strict_types=1);

/**
 * Guardia centralizada de autenticación y autorización por rol.
 */
final class AuthGuard
{
    /**
     * Obtiene el usuario autenticado verificando en BD que exista y siga activo.
     */
    public static function currentActiveUser(): ?array
    {
        $session = Security::currentUser();
        if ($session === null || !isset($session['id'])) {
            return Security::restoreFromRememberCookie();
        }

        $user = User::findById((int) $session['id']);
        if ($user === null || (int) $user['is_active'] !== 1) {
            Security::logout();
            return null;
        }

        return $user;
    }

    /**
     * Exige una sesión válida, usuario activo y rol específico.
     */
    public static function requireRole(
        string $role,
        bool $json = false,
        ?string $redirectTo = null
    ): array {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }

        $user = self::currentActiveUser();
        if ($user === null) {
            if ($json) {
                Security::json(['ok' => false, 'error' => 'No autorizado.'], 401);
            }
            $loginPath = $redirectTo ?? ($role === 'admin' ? '/admin/login.php' : self::guestLoginRedirect());
            Security::redirect($loginPath);
        }

        if ($user['role'] !== $role) {
            if ($json) {
                Security::json(['ok' => false, 'error' => 'Acceso denegado.'], 403);
            }
            if ($role === 'admin') {
                Security::logout();
                Security::redirect('/admin/login.php');
            }
            Security::redirect('/index.php');
        }

        return $user;
    }

    /**
     * Exige una sesión activa de huésped.
     */
    public static function requireGuest(bool $json = false, ?string $redirectTo = null): array
    {
        return self::requireRole('guest', $json, $redirectTo);
    }

    /**
     * Exige una sesión activa de administrador.
     */
    public static function requireAdmin(bool $json = false): array
    {
        return self::requireRole('admin', $json, '/admin/login.php');
    }

    /**
     * Redirige al huésped si ya cuenta con una sesión activa y válida.
     */
    public static function redirectIfGuestAuthenticated(
        ?string $target = null,
        string $default = '/index.php'
    ): void {
        $user = self::currentActiveUser();
        if ($user !== null && $user['role'] === 'guest') {
            $safeTarget = Security::safeGuestRedirect($target, $default);
            Security::redirect($safeTarget);
        }
    }

    /**
     * Construye la ruta de login de huéspedes preservando un destino interno seguro.
     */
    private static function guestLoginRedirect(): string
    {
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if ($requestUri !== '' && BASE_URL !== '' && str_starts_with($requestUri, BASE_URL . '/')) {
            $requestUri = substr($requestUri, strlen(BASE_URL));
        }

        $safe = Security::safeGuestRedirect($requestUri, '');
        if ($safe === '') {
            return '/login.php';
        }

        return '/login.php?redirect=' . rawurlencode($safe);
    }
}
