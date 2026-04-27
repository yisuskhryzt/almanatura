<?php
/**
 * Servicio: AuthenticationService.php
 * 
 * Gestiona autenticación de usuarios (admin/operador)
 * - Login: validar credenciales
 * - Logout: destruir sesión
 * - Verificar permiso: validar rol
 * - Rate limiting: prevenir fuerza bruta
 * 
 * Seguridad:
 * - bcrypt para hash de contraseñas (cost: 12)
 * - Rate limiting: 5 intentos fallidos en 15 minutos
 * - Sessions seguras: httpOnly, secure, SameSite=Strict
 */

declare(strict_types=1);

namespace AlmaNatura\AgendaCultural\Services;

use AlmaNatura\AgendaCultural\Repository\DataRepositoryInterface;

class AuthenticationService
{
    private DataRepositoryInterface $repository;
    private const RATE_LIMIT_WINDOW = 15 * 60; // 15 minutos
    private const RATE_LIMIT_MAX_ATTEMPTS = 5;
    
    public function __construct(DataRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }
    
    /**
     * Iniciar sesión (login)
     * 
     * @param string $email Email del usuario
     * @param string $password Contraseña en texto plano
     * @return array|false Array con datos del usuario o false si falla
     */
    public function login(string $email, string $password): array|false
    {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // Validar formato de email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->repository->registrarIntentoLogin($email, $ipAddress, false);
            return false;
        }
        
        // Validar rate limiting (prevenir fuerza bruta)
        $intentosFallidos = $this->repository->obtenerIntentosFallidos(
            $email,
            $ipAddress,
            (int) (self::RATE_LIMIT_WINDOW / 60)
        );
        
        if ($intentosFallidos >= self::RATE_LIMIT_MAX_ATTEMPTS) {
            // Usuario bloqueado por demasiados intentos
            error_log("[Auth] Rate limit exceeded for $email from $ipAddress");
            return false;
        }
        
        // Obtener usuario
        $usuario = $this->repository->obtenerUsuarioPorEmail($email);
        
        if (!$usuario) {
            $this->repository->registrarIntentoLogin($email, $ipAddress, false);
            return false;
        }
        
        // Validar contraseña con bcrypt
        if (!password_verify($password, $usuario['hash_password'])) {
            $this->repository->registrarIntentoLogin($email, $ipAddress, false);
            return false;
        }
        
        // Validar que usuario está activo
        if ($usuario['estado'] !== 'activo') {
            $this->repository->registrarIntentoLogin($email, $ipAddress, false);
            return false;
        }
        
        // Login exitoso
        $this->repository->registrarIntentoLogin($email, $ipAddress, true);
        $this->repository->registrarUltimoAcceso((int) $usuario['id']);
        
        // Crear sesión segura
        $this->iniciarSesion($usuario);
        
        // Registrar auditoría
        $this->repository->registrarAuditoria(
            usuarioId: (int) $usuario['id'],
            accion: 'LOGIN',
            ipAddress: $ipAddress
        );
        
        return $usuario;
    }
    
    /**
     * Cerrar sesión (logout)
     */
    public function logout(): void
    {
        // Registrar auditoría
        $usuarioId = $_SESSION['usuario_id'] ?? null;
        if ($usuarioId) {
            $this->repository->registrarAuditoria(
                usuarioId: $usuarioId,
                accion: 'LOGOUT',
                ipAddress: $_SERVER['REMOTE_ADDR'] ?? null
            );
        }
        
        // Destruir sesión
        session_destroy();
        
        // Eliminar cookie de sesión
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
    }
    
    /**
     * Verificar que usuario tiene rol específico
     * 
     * @param string $rolRequerido 'admin' | 'operador'
     * @return bool
     */
    public function verificarRol(string $rolRequerido): bool
    {
        if (!$this->estaAutenticado()) {
            return false;
        }
        
        $rolUsuario = $_SESSION['rol'] ?? null;
        
        // Admin tiene acceso a todo
        if ($rolUsuario === 'admin') {
            return true;
        }
        
        // Operador solo puede acceder a operador
        return $rolUsuario === $rolRequerido;
    }
    
    /**
     * Verificar que usuario está autenticado
     * 
     * @return bool
     */
    public function estaAutenticado(): bool
    {
        return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
    }
    
    /**
     * Obtener ID del usuario autenticado
     * 
     * @return int|null
     */
    public function obtenerIdUsuario(): ?int
    {
        return $_SESSION['usuario_id'] ?? null;
    }
    
    /**
     * Obtener rol del usuario autenticado
     * 
     * @return string|null 'admin' | 'operador' | null
     */
    public function obtenerRol(): ?string
    {
        return $_SESSION['rol'] ?? null;
    }
    
    /**
     * Iniciar sesión segura (privado)
     */
    private function iniciarSesion(array $usuario): void
    {
        // Configurar opciones de sesión
        $options = [
            'lifetime' => SESSION_TIMEOUT,
            'path' => '/',
            'domain' => $_SERVER['HTTP_HOST'] ?? '',
            'secure' => SESSION_COOKIE_SECURE,
            'httponly' => SESSION_COOKIE_HTTPONLY,
            'samesite' => SESSION_COOKIE_SAMESITE,
        ];
        
        session_set_cookie_params($options);
        
        // Iniciar sesión si no está iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Regenerar ID de sesión (seguridad)
        session_regenerate_id(true);
        
        // Almacenar datos del usuario en sesión
        $_SESSION['usuario_id'] = (int) $usuario['id'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['apellido'] = $usuario['apellido'];
        $_SESSION['email'] = $usuario['email'];
        $_SESSION['rol'] = $usuario['rol'];
        $_SESSION['login_time'] = time();
    }
    
    /**
     * Generar hash de contraseña con bcrypt
     * 
     * @param string $password Contraseña en texto plano
     * @return string Hash seguro
     */
    public static function generarHash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}
