<?php
/**
 * Middleware para proteger rutas
 */

namespace AlmaNatura\Middleware;

class ProtegerRuta
{
    public static function requiereAutenticacion($callback = null)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'No autorizado. Inicia sesión.'
            ]);
            exit;
        }

        if ($callback) {
            return $callback();
        }
    }

    public static function validarToken($token)
    {
        // Implementar validación de tokens JWT si es necesario
        return !empty($token);
    }
}
