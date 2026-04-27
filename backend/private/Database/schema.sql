/**
 * Esquema de Base de Datos - Agenda Cultural en Línea
 * 
 * Motor: MySQL 8.0+
 * Charset: utf8mb4 (Unicode completo)
 * Collation: utf8mb4_unicode_ci (Spanish-friendly)
 * Engine: InnoDB (ACID, Foreign Keys, Transacciones)
 */

-- ============================================================
-- 1. TABLA: usuarios (Administradores y Operadores)
-- ============================================================

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  hash_password VARCHAR(255) NOT NULL,
  rol ENUM('admin', 'operador') NOT NULL DEFAULT 'operador',
  estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
  fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ultimo_acceso DATETIME,
  
  INDEX idx_email (email),
  INDEX idx_rol (rol),
  INDEX idx_estado (estado),
  INDEX idx_fecha_creacion (fecha_creacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. TABLA: eventos (Agenda de Eventos Culturales)
-- ============================================================

CREATE TABLE IF NOT EXISTS eventos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(255) NOT NULL,
  descripcion TEXT,
  fecha_evento DATE NOT NULL,
  hora_inicio TIME,
  hora_fin TIME,
  lugar VARCHAR(255),
  capacidad INT,
  inscritos INT DEFAULT 0,
  estado ENUM('activo', 'inactivo', 'cancelado') NOT NULL DEFAULT 'activo',
  imagen_url VARCHAR(500),
  
  -- Auditoría
  creado_por INT,
  fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  actualizado_por INT,
  fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  -- Indices para búsqueda y ordenamiento
  INDEX idx_fecha_evento (fecha_evento),
  INDEX idx_estado (estado),
  INDEX idx_creado_por (creado_por),
  
  -- Claves foráneas
  CONSTRAINT fk_eventos_creado_por FOREIGN KEY (creado_por) 
    REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_eventos_actualizado_por FOREIGN KEY (actualizado_por) 
    REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. TABLA: inscripciones (Registros de Asistentes)
-- ============================================================

CREATE TABLE IF NOT EXISTS inscripciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  evento_id INT NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) NOT NULL,
  telefono VARCHAR(15) NOT NULL,
  
  -- RGPD: Consentimiento explícito registrado
  consentimiento_rgpd BOOLEAN NOT NULL DEFAULT FALSE,
  fecha_consentimiento TIMESTAMP,
  
  -- Estado de la inscripción
  estado ENUM('confirmada', 'cancelada', 'pendiente') NOT NULL DEFAULT 'confirmada',
  
  -- Auditoría
  fecha_inscripcion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  -- Sincronización con Google Sheets
  sincronizado_a_sheets BOOLEAN DEFAULT FALSE,
  fecha_sincronizacion DATETIME,
  
  -- Indices para búsqueda
  INDEX idx_evento_id (evento_id),
  INDEX idx_fecha_inscripcion (fecha_inscripcion),
  INDEX idx_estado (estado),
  INDEX idx_sincronizado (sincronizado_a_sheets),
  
  -- Clave foránea
  CONSTRAINT fk_inscripciones_evento FOREIGN KEY (evento_id) 
    REFERENCES eventos(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. TABLA: operador_eventos (Asignación de Operadores a Eventos)
-- ============================================================
-- 
-- Permite que un Operador vea solo inscripciones de sus eventos asignados
-- Relación N:N entre usuarios (operadores) y eventos

CREATE TABLE IF NOT EXISTS operador_eventos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  evento_id INT NOT NULL,
  fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  -- Constraint UNIQUE para evitar duplicados
  UNIQUE KEY unique_operador_evento (usuario_id, evento_id),
  
  -- Indices
  INDEX idx_usuario_id (usuario_id),
  INDEX idx_evento_id (evento_id),
  
  -- Claves foráneas
  CONSTRAINT fk_operador_eventos_usuario FOREIGN KEY (usuario_id) 
    REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_operador_eventos_evento FOREIGN KEY (evento_id) 
    REFERENCES eventos(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. TABLA: tokens_sesion (Gestión de Sesiones Seguras)
-- ============================================================

CREATE TABLE IF NOT EXISTS tokens_sesion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  token VARCHAR(255) NOT NULL UNIQUE,
  ip_address VARCHAR(45),
  user_agent VARCHAR(500),
  fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  fecha_expiracion DATETIME NOT NULL,
  fecha_ultimoUso DATETIME,
  activo BOOLEAN DEFAULT TRUE,
  
  -- Indices
  INDEX idx_usuario_id (usuario_id),
  INDEX idx_token (token),
  INDEX idx_fecha_expiracion (fecha_expiracion),
  
  -- Clave foránea
  CONSTRAINT fk_tokens_sesion_usuario FOREIGN KEY (usuario_id) 
    REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. TABLA: intentos_login (Rate Limiting - Seguridad)
-- ============================================================

CREATE TABLE IF NOT EXISTS intentos_login (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  exitoso BOOLEAN DEFAULT FALSE,
  fecha_intento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  -- Indices para búsqueda rápida
  INDEX idx_email_ip (email, ip_address),
  INDEX idx_fecha_intento (fecha_intento),
  
  -- Auto-cleanup: borrar intentos más antiguos de 24 horas (via cron)
  KEY idx_cleanup (fecha_intento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. TABLA: tokens_csrf (Protección CSRF)
-- ============================================================
-- 
-- Almacena tokens CSRF para validación en formularios
-- TTL: 1 hora (limpieza automática via cron)

CREATE TABLE IF NOT EXISTS tokens_csrf (
  id INT AUTO_INCREMENT PRIMARY KEY,
  token VARCHAR(255) NOT NULL UNIQUE,
  usuario_id INT,
  fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  fecha_expiracion DATETIME NOT NULL,
  utilizado BOOLEAN DEFAULT FALSE,
  
  -- Indices
  INDEX idx_token (token),
  INDEX idx_usuario_id (usuario_id),
  INDEX idx_fecha_expiracion (fecha_expiracion),
  
  -- Clave foránea (nullable para tokens públicos)
  CONSTRAINT fk_tokens_csrf_usuario FOREIGN KEY (usuario_id) 
    REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. TABLA: logs_auditoria (Auditoría y Compliance)
-- ============================================================
-- 
-- Registro de todas las acciones administrativas para cumplimiento RGPD
-- Retención: 1 año (configuración en config.php)

CREATE TABLE IF NOT EXISTS logs_auditoria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT,
  accion VARCHAR(100) NOT NULL,
  entidad_tipo VARCHAR(50), -- 'evento', 'inscripcion', 'usuario', etc
  entidad_id INT,
  cambios JSON,
  ip_address VARCHAR(45),
  user_agent VARCHAR(500),
  fecha_accion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  -- Indices para búsqueda
  INDEX idx_usuario_id (usuario_id),
  INDEX idx_accion (accion),
  INDEX idx_entidad (entidad_tipo, entidad_id),
  INDEX idx_fecha_accion (fecha_accion),
  
  -- Clave foránea (nullable para acciones públicas)
  CONSTRAINT fk_logs_auditoria_usuario FOREIGN KEY (usuario_id) 
    REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=COMPRESSED;

-- ============================================================
-- DATOS INICIALES (OPCIONAL)
-- ============================================================

-- Insertar usuario administrador por defecto (contraseña: admin123)
-- En producción: cambiar inmediatamente
-- Hash bcrypt generado con: password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12])
INSERT INTO usuarios (nombre, apellido, email, hash_password, rol)
VALUES (
  'Administrador',
  'AlmaNatura',
  'admin@almadura.es',
  '$2y$12$R9h7cIPz0gi.URNNGHQ3/.JQaheKhHYKSU5iMbNBkW1QJU3p2Jw.',
  'admin'
) ON DUPLICATE KEY UPDATE id=id;

-- Insertar usuario operador por defecto (contraseña: operador123)
INSERT INTO usuarios (nombre, apellido, email, hash_password, rol)
VALUES (
  'Operador',
  'AlmaNatura',
  'operador@almadura.es',
  '$2y$12$u18zFU556RjE2UnH1DMOju2F4jIGEMpz0gYL5GUJzP9CWZvLQzOFe',
  'operador'
) ON DUPLICATE KEY UPDATE id=id;

-- ============================================================
-- VISTAS (OPCIONAL - Para reportes)
-- ============================================================

-- Vista: Inscripciones con detalles del evento
CREATE OR REPLACE VIEW v_inscripciones_detalle AS
SELECT
  i.id,
  i.evento_id,
  e.titulo AS evento_titulo,
  e.fecha_evento,
  e.lugar,
  i.nombre,
  i.apellido,
  i.telefono,
  i.estado,
  i.fecha_inscripcion,
  i.consentimiento_rgpd,
  i.sincronizado_a_sheets
FROM inscripciones i
JOIN eventos e ON i.evento_id = e.id
WHERE e.estado IN ('activo', 'inactivo');

-- Vista: Eventos con conteo de inscritos
CREATE OR REPLACE VIEW v_eventos_conteo AS
SELECT
  e.id,
  e.titulo,
  e.fecha_evento,
  e.lugar,
  e.capacidad,
  COUNT(DISTINCT CASE WHEN i.estado = 'confirmada' THEN i.id END) AS inscritos,
  COUNT(DISTINCT CASE WHEN i.estado = 'cancelada' THEN i.id END) AS canceladas,
  e.estado,
  e.creado_por,
  e.fecha_creacion
FROM eventos e
LEFT JOIN inscripciones i ON e.id = i.evento_id
GROUP BY e.id
ORDER BY e.fecha_evento DESC;

-- ============================================================
-- PROCEDIMIENTOS ALMACENADOS (OPTIONAL - Para mantenimiento)
-- ============================================================

-- Procedimiento: Limpiar tokens expirados (para cron job)
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS sp_limpiar_tokens_expirados()
BEGIN
  DELETE FROM tokens_sesion WHERE fecha_expiracion < NOW();
  DELETE FROM tokens_csrf WHERE fecha_expiracion < NOW();
  DELETE FROM intentos_login WHERE DATE_SUB(NOW(), INTERVAL 24 HOUR) > fecha_intento;
  DELETE FROM logs_auditoria 
  WHERE DATE_SUB(NOW(), INTERVAL 365 DAY) > fecha_accion;
END//
DELIMITER ;

-- ============================================================
-- CHARACTER SET Y COLLATION (Validación Final)
-- ============================================================

-- Verificar que todas las tablas usan utf8mb4
-- SELECT TABLE_NAME, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES 
-- WHERE TABLE_SCHEMA = 'agenda_cultural';
