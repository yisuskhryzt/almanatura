<?php
/**
 * MySQLRepository
 * 
 * Implementación del patrón Repository usando MySQL como backend
 * Utiliza PDO con prepared statements para prevenir inyección SQL
 * 
 * Engine: InnoDB (ACID, transacciones, foreign keys)
 * Charset: utf8mb4 (soporte Unicode completo)
 */

declare(strict_types=1);

namespace AlmaNatura\AgendaCultural\Repository;

use PDO;
use PDOException;
use Exception;

class MySQLRepository implements DataRepositoryInterface
{
    private PDO $pdo;
    private bool $transactionActive = false;
    
    /**
     * Constructor: Inicializar conexión PDO
     * 
     * @param string $host
     * @param string $user
     * @param string $pass
     * @param string $dbname
     * @throws PDOException
     */
    public function __construct(
        string $host,
        string $user,
        string $pass,
        string $dbname
    ) {
        $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
        
        try {
            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false, // Usar prepared statements reales
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
            ]);
        } catch (PDOException $e) {
            throw new PDOException("Error de conexión MySQL: " . $e->getMessage());
        }
    }
    
    // =========================================================
    // EVENTOS
    // =========================================================
    
    public function obtenerEventosActivos(): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, titulo, descripcion, fecha_evento, hora_inicio, 
                       lugar, capacidad, inscritos, imagen_url
                FROM eventos
                WHERE estado = 'activo' AND fecha_evento >= CURDATE()
                ORDER BY fecha_evento ASC, hora_inicio ASC
            ");
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerEventosActivos - " . $e->getMessage());
            return [];
        }
    }
    
    public function obtenerEventosHistoricos(int $limite = 50): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, titulo, descripcion, fecha_evento, lugar, 
                       capacidad, inscritos, imagen_url
                FROM eventos
                WHERE estado IN ('activo', 'inactivo') AND fecha_evento < CURDATE()
                ORDER BY fecha_evento DESC
                LIMIT :limite
            ");
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerEventosHistoricos - " . $e->getMessage());
            return [];
        }
    }
    
    public function obtenerEvento(int $eventoId): ?array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM eventos WHERE id = :id
            ");
            $stmt->bindValue(':id', $eventoId, PDO::PARAM_INT);
            $stmt->execute();
            $resultado = $stmt->fetch();
            return $resultado ?: null;
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerEvento - " . $e->getMessage());
            return null;
        }
    }
    
    public function crearEvento(array $datos): int|false
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO eventos 
                (titulo, descripcion, fecha_evento, hora_inicio, hora_fin, lugar, capacidad, creado_por)
                VALUES (:titulo, :descripcion, :fecha, :hora_inicio, :hora_fin, :lugar, :capacidad, :creado_por)
            ");
            
            $stmt->execute([
                ':titulo' => $datos['titulo'] ?? null,
                ':descripcion' => $datos['descripcion'] ?? null,
                ':fecha' => $datos['fecha_evento'] ?? null,
                ':hora_inicio' => $datos['hora_inicio'] ?? null,
                ':hora_fin' => $datos['hora_fin'] ?? null,
                ':lugar' => $datos['lugar'] ?? null,
                ':capacidad' => $datos['capacidad'] ?? null,
                ':creado_por' => $datos['creado_por'] ?? null,
            ]);
            
            return (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("MySQLRepository::crearEvento - " . $e->getMessage());
            return false;
        }
    }
    
    public function actualizarEvento(int $eventoId, array $datos): bool
    {
        try {
            $campos = [];
            $params = [':id' => $eventoId];
            
            $mapeo = [
                'titulo' => ':titulo',
                'descripcion' => ':descripcion',
                'fecha_evento' => ':fecha',
                'hora_inicio' => ':hora_inicio',
                'lugar' => ':lugar',
                'capacidad' => ':capacidad',
                'estado' => ':estado',
                'actualizado_por' => ':actualizado_por',
            ];
            
            foreach ($mapeo as $campo => $placeholder) {
                if (isset($datos[$campo])) {
                    $campos[] = "$campo = $placeholder";
                    $params[$placeholder] = $datos[$campo];
                }
            }
            
            if (empty($campos)) {
                return false;
            }
            
            $campos[] = "fecha_actualizacion = NOW()";
            $sql = "UPDATE eventos SET " . implode(", ", $campos) . " WHERE id = :id";
            
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("MySQLRepository::actualizarEvento - " . $e->getMessage());
            return false;
        }
    }
    
    public function desactivarEvento(int $eventoId): bool
    {
        return $this->actualizarEvento($eventoId, ['estado' => 'inactivo']);
    }
    
    public function contarInscritos(int $eventoId): int
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as total FROM inscripciones 
                WHERE evento_id = :evento_id AND estado = 'confirmada'
            ");
            $stmt->bindValue(':evento_id', $eventoId, PDO::PARAM_INT);
            $stmt->execute();
            $resultado = $stmt->fetch();
            return (int) ($resultado['total'] ?? 0);
        } catch (PDOException $e) {
            error_log("MySQLRepository::contarInscritos - " . $e->getMessage());
            return 0;
        }
    }
    
    // =========================================================
    // INSCRIPCIONES
    // =========================================================
    
    public function crearInscripcion(array $datos): int|false
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO inscripciones 
                (evento_id, nombre, apellido, telefono, consentimiento_rgpd, fecha_consentimiento)
                VALUES (:evento_id, :nombre, :apellido, :telefono, :consentimiento, :fecha_consentimiento)
            ");
            
            $stmt->execute([
                ':evento_id' => $datos['evento_id'] ?? null,
                ':nombre' => $datos['nombre'] ?? null,
                ':apellido' => $datos['apellido'] ?? null,
                ':telefono' => $datos['telefono'] ?? null,
                ':consentimiento' => $datos['consentimiento_rgpd'] ? 1 : 0,
                ':fecha_consentimiento' => $datos['consentimiento_rgpd'] ? date('Y-m-d H:i:s') : null,
            ]);
            
            return (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("MySQLRepository::crearInscripcion - " . $e->getMessage());
            return false;
        }
    }
    
    public function obtenerInscripcionesPorEvento(int $eventoId): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, evento_id, nombre, apellido, telefono, 
                       estado, fecha_inscripcion, consentimiento_rgpd
                FROM inscripciones
                WHERE evento_id = :evento_id
                ORDER BY fecha_inscripcion DESC
            ");
            $stmt->bindValue(':evento_id', $eventoId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerInscripcionesPorEvento - " . $e->getMessage());
            return [];
        }
    }
    
    public function obtenerInscripcion(int $inscripcionId): ?array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM inscripciones WHERE id = :id
            ");
            $stmt->bindValue(':id', $inscripcionId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerInscripcion - " . $e->getMessage());
            return null;
        }
    }
    
    public function cancelarInscripcion(int $inscripcionId): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE inscripciones SET estado = 'cancelada' 
                WHERE id = :id
            ");
            return $stmt->execute([':id' => $inscripcionId]);
        } catch (PDOException $e) {
            error_log("MySQLRepository::cancelarInscripcion - " . $e->getMessage());
            return false;
        }
    }
    
    public function obtenerInscripcionesNoSincronizadas(): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, evento_id, nombre, apellido, telefono, 
                       estado, fecha_inscripcion
                FROM inscripciones
                WHERE sincronizado_a_sheets = FALSE AND estado = 'confirmada'
                ORDER BY fecha_inscripcion ASC
                LIMIT 100
            ");
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerInscripcionesNoSincronizadas - " . $e->getMessage());
            return [];
        }
    }
    
    public function marcarComoSincronizada(int $inscripcionId): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE inscripciones 
                SET sincronizado_a_sheets = TRUE, fecha_sincronizacion = NOW()
                WHERE id = :id
            ");
            return $stmt->execute([':id' => $inscripcionId]);
        } catch (PDOException $e) {
            error_log("MySQLRepository::marcarComoSincronizada - " . $e->getMessage());
            return false;
        }
    }
    
    // =========================================================
    // USUARIOS
    // =========================================================
    
    public function obtenerUsuarioPorEmail(string $email): ?array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, nombre, apellido, email, hash_password, rol, estado
                FROM usuarios WHERE email = :email
            ");
            $stmt->bindValue(':email', $email);
            $stmt->execute();
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerUsuarioPorEmail - " . $e->getMessage());
            return null;
        }
    }
    
    public function obtenerUsuario(int $usuarioId): ?array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM usuarios WHERE id = :id
            ");
            $stmt->bindValue(':id', $usuarioId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerUsuario - " . $e->getMessage());
            return null;
        }
    }
    
    public function crearUsuario(array $datos): int|false
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO usuarios (nombre, apellido, email, hash_password, rol)
                VALUES (:nombre, :apellido, :email, :hash, :rol)
            ");
            
            $stmt->execute([
                ':nombre' => $datos['nombre'] ?? null,
                ':apellido' => $datos['apellido'] ?? null,
                ':email' => $datos['email'] ?? null,
                ':hash' => $datos['hash_password'] ?? null,
                ':rol' => $datos['rol'] ?? 'operador',
            ]);
            
            return (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("MySQLRepository::crearUsuario - " . $e->getMessage());
            return false;
        }
    }
    
    public function listarUsuarios(): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, nombre, apellido, email, rol, estado, fecha_creacion, ultimo_acceso
                FROM usuarios
                ORDER BY fecha_creacion DESC
            ");
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log("MySQLRepository::listarUsuarios - " . $e->getMessage());
            return [];
        }
    }
    
    public function actualizarEstadoUsuario(int $usuarioId, string $estado): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE usuarios SET estado = :estado WHERE id = :id
            ");
            return $stmt->execute([
                ':estado' => $estado,
                ':id' => $usuarioId,
            ]);
        } catch (PDOException $e) {
            error_log("MySQLRepository::actualizarEstadoUsuario - " . $e->getMessage());
            return false;
        }
    }
    
    public function registrarUltimoAcceso(int $usuarioId): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id
            ");
            return $stmt->execute([':id' => $usuarioId]);
        } catch (PDOException $e) {
            error_log("MySQLRepository::registrarUltimoAcceso - " . $e->getMessage());
            return false;
        }
    }
    
    // =========================================================
    // ASIGNACIONES (Operador -> Eventos)
    // =========================================================
    
    public function obtenerEventosDelOperador(int $usuarioId): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT e.id, e.titulo, e.fecha_evento, e.lugar, 
                       COUNT(DISTINCT i.id) as inscritos
                FROM eventos e
                JOIN operador_eventos oe ON e.id = oe.evento_id
                LEFT JOIN inscripciones i ON e.id = i.evento_id AND i.estado = 'confirmada'
                WHERE oe.usuario_id = :usuario_id AND e.estado IN ('activo', 'inactivo')
                GROUP BY e.id
                ORDER BY e.fecha_evento DESC
            ");
            $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerEventosDelOperador - " . $e->getMessage());
            return [];
        }
    }
    
    public function asignarEventoAlOperador(int $usuarioId, int $eventoId): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT IGNORE INTO operador_eventos (usuario_id, evento_id)
                VALUES (:usuario_id, :evento_id)
            ");
            return $stmt->execute([
                ':usuario_id' => $usuarioId,
                ':evento_id' => $eventoId,
            ]);
        } catch (PDOException $e) {
            error_log("MySQLRepository::asignarEventoAlOperador - " . $e->getMessage());
            return false;
        }
    }
    
    // =========================================================
    // SEGURIDAD: CSRF
    // =========================================================
    
    public function crearTokenCsrf(?int $usuarioId = null): string
    {
        try {
            $token = bin2hex(random_bytes(32));
            $expiracion = date('Y-m-d H:i:s', time() + 3600); // 1 hora
            
            $stmt = $this->pdo->prepare("
                INSERT INTO tokens_csrf (token, usuario_id, fecha_expiracion)
                VALUES (:token, :usuario_id, :expiracion)
            ");
            
            $stmt->execute([
                ':token' => $token,
                ':usuario_id' => $usuarioId,
                ':expiracion' => $expiracion,
            ]);
            
            return $token;
        } catch (PDOException $e) {
            error_log("MySQLRepository::crearTokenCsrf - " . $e->getMessage());
            return '';
        }
    }
    
    public function validarTokenCsrf(string $token): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE tokens_csrf 
                SET utilizado = TRUE
                WHERE token = :token AND fecha_expiracion > NOW() AND utilizado = FALSE
            ");
            
            $stmt->execute([':token' => $token]);
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("MySQLRepository::validarTokenCsrf - " . $e->getMessage());
            return false;
        }
    }
    
    // =========================================================
    // SEGURIDAD: RATE LIMITING
    // =========================================================
    
    public function registrarIntentoLogin(string $email, string $ipAddress, bool $exitoso): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO intentos_login (email, ip_address, exitoso)
                VALUES (:email, :ip, :exitoso)
            ");
            
            return $stmt->execute([
                ':email' => $email,
                ':ip' => $ipAddress,
                ':exitoso' => $exitoso ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            error_log("MySQLRepository::registrarIntentoLogin - " . $e->getMessage());
            return false;
        }
    }
    
    public function obtenerIntentosFallidos(string $email, string $ipAddress, int $ventanaMinutos = 15): int
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as total FROM intentos_login
                WHERE email = :email AND ip_address = :ip
                AND exitoso = FALSE
                AND fecha_intento > DATE_SUB(NOW(), INTERVAL :ventana MINUTE)
            ");
            
            $stmt->bindValue(':email', $email);
            $stmt->bindValue(':ip', $ipAddress);
            $stmt->bindValue(':ventana', $ventanaMinutos, PDO::PARAM_INT);
            $stmt->execute();
            
            $resultado = $stmt->fetch();
            return (int) ($resultado['total'] ?? 0);
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerIntentosFallidos - " . $e->getMessage());
            return 0;
        }
    }
    
    // =========================================================
    // AUDITORÍA RGPD
    // =========================================================
    
    public function registrarAuditoria(
        ?int $usuarioId,
        string $accion,
        ?string $entidadTipo = null,
        ?int $entidadId = null,
        ?array $cambios = null,
        ?string $ipAddress = null
    ): bool {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO logs_auditoria 
                (usuario_id, accion, entidad_tipo, entidad_id, cambios, ip_address)
                VALUES (:usuario_id, :accion, :entidad_tipo, :entidad_id, :cambios, :ip)
            ");
            
            return $stmt->execute([
                ':usuario_id' => $usuarioId,
                ':accion' => $accion,
                ':entidad_tipo' => $entidadTipo,
                ':entidad_id' => $entidadId,
                ':cambios' => $cambios ? json_encode($cambios) : null,
                ':ip' => $ipAddress,
            ]);
        } catch (PDOException $e) {
            error_log("MySQLRepository::registrarAuditoria - " . $e->getMessage());
            return false;
        }
    }
    
    public function obtenerAuditoriaPorEntidad(string $entidadTipo, int $entidadId): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM logs_auditoria
                WHERE entidad_tipo = :entidad_tipo AND entidad_id = :entidad_id
                ORDER BY fecha_accion DESC
                LIMIT 100
            ");
            
            $stmt->execute([
                ':entidad_tipo' => $entidadTipo,
                ':entidad_id' => $entidadId,
            ]);
            
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log("MySQLRepository::obtenerAuditoriaPorEntidad - " . $e->getMessage());
            return [];
        }
    }
    
    // =========================================================
    // TRANSACCIONES
    // =========================================================
    
    public function transaccion(callable $callback): bool
    {
        try {
            $this->pdo->beginTransaction();
            $this->transactionActive = true;
            
            $resultado = $callback($this);
            
            if ($resultado === false) {
                $this->pdo->rollBack();
                $this->transactionActive = false;
                return false;
            }
            
            $this->pdo->commit();
            $this->transactionActive = false;
            return true;
        } catch (Exception $e) {
            if ($this->transactionActive) {
                $this->pdo->rollBack();
                $this->transactionActive = false;
            }
            error_log("MySQLRepository::transaccion - " . $e->getMessage());
            return false;
        }
    }
    
    // =========================================================
    // UTILIDADES
    // =========================================================
    
    public function verificarConexion(): bool
    {
        try {
            $this->pdo->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            error_log("MySQLRepository::verificarConexion - " . $e->getMessage());
            return false;
        }
    }
}
