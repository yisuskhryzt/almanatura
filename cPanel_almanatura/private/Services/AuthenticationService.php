<?php
/**
 * Servicio de Autenticación
 */

namespace AlmaNatura\Services;

class AuthenticationService
{
    public static function login($username, $password)
    {
        // Usuarios hardcodeados (en producción usar BD)
        $validUsers = [
            'admin' => password_hash('admin123', PASSWORD_BCRYPT)
        ];

        if (!isset($validUsers[$username])) {
            return false;
        }

        if (!password_verify($password, $validUsers[$username])) {
            return false;
        }

        $_SESSION['authenticated'] = true;
        $_SESSION['username'] = $username;
        $_SESSION['login_time'] = time();

        return true;
    }

    public static function logout()
    {
        session_destroy();
        return true;
    }

    public static function isAuthenticated()
    {
        return isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
    }

    public static function getUsername()
    {
        return $_SESSION['username'] ?? null;
    }
}
