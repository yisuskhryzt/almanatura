<?php
/**
 * Middleware: ProtegerRuta.php
 * 
 * Verifica autenticación y autorización (rol)
 * Debe colocarse al inicio de endpoints que requieren autenticación
 * 
 * Uso:
 * require_once 'private/Middleware/ProtegerRuta.php';
 * protegerRuta('admin'); // solo admin
 * protegerRuta('operador'); // admin u operador
 */

declare(strict_types=1);

function protegerRuta(?string $rolRequerido = null): void
{
    // Iniciar sesión si no está iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Verificar autenticación
    if (empty($_SESSION['usuario_id'])) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => 'No autenticado. Por favor, inicia sesión',
        ]);
        exit;
    }
    
    // Verificar rol si se especifica
    if ($rolRequerido) {
        $rolUsuario = $_SESSION['rol'] ?? null;
        
        // Admin tiene acceso a todo
        if ($rolUsuario === 'admin') {
            return;
        }
        
        // Verificar rol específico
        if ($rolUsuario !== $rolRequerido) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error' => 'Permiso denegado. Rol requerido: ' . $rolRequerido,
            ]);
            exit;
        }
    }
}

/**
 * Obtener ID del usuario autenticado
 */
function obtenerIdUsuarioActual(): ?int
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return $_SESSION['usuario_id'] ?? null;
}

/**
 * Obtener rol del usuario autenticado
 */
function obtenerRolActual(): ?string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return $_SESSION['rol'] ?? null;
}
