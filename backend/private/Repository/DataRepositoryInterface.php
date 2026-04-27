<?php
/**
 * DataRepositoryInterface
 * 
 * Define el contrato que deben cumplir todos los repositorios de datos
 * Permite intercambiabilidad entre MySQL, Google Sheets, o cualquier otro backend
 * 
 * Patrón: Repository Pattern + Dependency Inversion Principle
 */

declare(strict_types=1);

namespace AlmaNatura\AgendaCultural\Repository;

interface DataRepositoryInterface
{
    /**
     * === EVENTOS ===
     */
    
    /**
     * Obtener todos los eventos activos ordenados por fecha
     * @return array<array{id: int, titulo: string, descripcion: string, fecha_evento: string, hora_inicio: string|null, lugar: string, capacidad: int, inscritos: int, imagen_url: string|null}>
     */
    public function obtenerEventosActivos(): array;
    
    /**
     * Obtener todos los eventos históricos (pasados)
     * @return array
     */
    public function obtenerEventosHistoricos(int $limite = 50): array;
    
    /**
     * Obtener un evento por ID
     * @param int $eventoId
     * @return array|null
     */
    public function obtenerEvento(int $eventoId): ?array;
    
    /**
     * Crear un nuevo evento
     * @param array $datos {titulo, descripcion, fecha_evento, hora_inicio, hora_fin, lugar, capacidad, creado_por}
     * @return int|false ID del evento creado o false si hay error
     */
    public function crearEvento(array $datos): int|false;
    
    /**
     * Actualizar un evento existente
     * @param int $eventoId
     * @param array $datos {titulo, descripcion, fecha_evento, hora_inicio, lugar, capacidad, estado, actualizado_por}
     * @return bool
     */
    public function actualizarEvento(int $eventoId, array $datos): bool;
    
    /**
     * Desactivar un evento (cambiar estado a 'inactivo')
     * @param int $eventoId
     * @return bool
     */
    public function desactivarEvento(int $eventoId): bool;
    
    /**
     * Obtener conteo de inscritos de un evento
     * @param int $eventoId
     * @return int
     */
    public function contarInscritos(int $eventoId): int;
    
    /**
     * === INSCRIPCIONES ===
     */
    
    /**
     * Crear una inscripción (inscribir a un asistente)
     * @param array $datos {evento_id, nombre, apellido, telefono, consentimiento_rgpd}
     * @return int|false ID de la inscripción o false si hay error
     */
    public function crearInscripcion(array $datos): int|false;
    
    /**
     * Obtener todas las inscripciones de un evento
     * @param int $eventoId
     * @return array
     */
    public function obtenerInscripcionesPorEvento(int $eventoId): array;
    
    /**
     * Obtener una inscripción por ID
     * @param int $inscripcionId
     * @return array|null
     */
    public function obtenerInscripcion(int $inscripcionId): ?array;
    
    /**
     * Cancelar una inscripción
     * @param int $inscripcionId
     * @return bool
     */
    public function cancelarInscripcion(int $inscripcionId): bool;
    
    /**
     * Obtener inscripciones no sincronizadas a Google Sheets
     * (Para el cron job de exportación)
     * @return array
     */
    public function obtenerInscripcionesNoSincronizadas(): array;
    
    /**
     * Marcar una inscripción como sincronizada a Google Sheets
     * @param int $inscripcionId
     * @return bool
     */
    public function marcarComoSincronizada(int $inscripcionId): bool;
    
    /**
     * === USUARIOS (Administración) ===
     */
    
    /**
     * Obtener un usuario por email
     * @param string $email
     * @return array|null {id, nombre, apellido, email, hash_password, rol, estado}
     */
    public function obtenerUsuarioPorEmail(string $email): ?array;
    
    /**
     * Obtener un usuario por ID
     * @param int $usuarioId
     * @return array|null
     */
    public function obtenerUsuario(int $usuarioId): ?array;
    
    /**
     * Crear un nuevo usuario (admin/operador)
     * @param array $datos {nombre, apellido, email, hash_password, rol}
     * @return int|false ID del usuario o false si hay error
     */
    public function crearUsuario(array $datos): int|false;
    
    /**
     * Listar todos los usuarios
     * @return array
     */
    public function listarUsuarios(): array;
    
    /**
     * Actualizar estado de usuario
     * @param int $usuarioId
     * @param string $estado 'activo' o 'inactivo'
     * @return bool
     */
    public function actualizarEstadoUsuario(int $usuarioId, string $estado): bool;
    
    /**
     * Registrar último acceso de usuario
     * @param int $usuarioId
     * @return bool
     */
    public function registrarUltimoAcceso(int $usuarioId): bool;
    
    /**
     * === ASIGNACIONES (Operador -> Eventos) ===
     */
    
    /**
     * Obtener eventos asignados a un operador
     * @param int $usuarioId
     * @return array
     */
    public function obtenerEventosDelOperador(int $usuarioId): array;
    
    /**
     * Asignar un evento a un operador
     * @param int $usuarioId
     * @param int $eventoId
     * @return bool
     */
    public function asignarEventoAlOperador(int $usuarioId, int $eventoId): bool;
    
    /**
     * === SEGURIDAD: CSRF ===
     */
    
    /**
     * Crear un token CSRF
     * @param int|null $usuarioId
     * @return string Token generado
     */
    public function crearTokenCsrf(?int $usuarioId = null): string;
    
    /**
     * Validar un token CSRF
     * @param string $token
     * @return bool
     */
    public function validarTokenCsrf(string $token): bool;
    
    /**
     * === SEGURIDAD: RATE LIMITING ===
     */
    
    /**
     * Registrar un intento de login
     * @param string $email
     * @param string $ipAddress
     * @param bool $exitoso
     * @return bool
     */
    public function registrarIntentoLogin(string $email, string $ipAddress, bool $exitoso): bool;
    
    /**
     * Obtener intentos fallidos recientes
     * @param string $email
     * @param string $ipAddress
     * @param int $ventanaMinutos
     * @return int
     */
    public function obtenerIntentosFallidos(string $email, string $ipAddress, int $ventanaMinutos = 15): int;
    
    /**
     * === AUDITORÍA RGPD ===
     */
    
    /**
     * Registrar una acción en el log de auditoría
     * @param int|null $usuarioId
     * @param string $accion
     * @param string|null $entidadTipo
     * @param int|null $entidadId
     * @param array|null $cambios
     * @param string|null $ipAddress
     * @return bool
     */
    public function registrarAuditoria(
        ?int $usuarioId,
        string $accion,
        ?string $entidadTipo = null,
        ?int $entidadId = null,
        ?array $cambios = null,
        ?string $ipAddress = null
    ): bool;
    
    /**
     * Obtener logs de auditoría de una entidad
     * @param string $entidadTipo
     * @param int $entidadId
     * @return array
     */
    public function obtenerAuditoriaPorEntidad(string $entidadTipo, int $entidadId): array;
    
    /**
     * === UTILIDADES ===
     */
    
    /**
     * Ejecutar una transacción
     * @param callable $callback
     * @return bool
     */
    public function transaccion(callable $callback): bool;
    
    /**
     * Verificar conexión a la fuente de datos
     * @return bool
     */
    public function verificarConexion(): bool;
}
