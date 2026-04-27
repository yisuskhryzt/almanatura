# Agenda Cultural en Línea - Documentación Completa

![Status](https://img.shields.io/badge/Status-Sprint%201%20Completado-%2310b981)
![PHP](https://img.shields.io/badge/PHP-8.0+-4F5B93)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-00758F)
![Astro](https://img.shields.io/badge/Astro-5.0+-FF5D01)
![WCAG](https://img.shields.io/badge/Accesibilidad-WCAG%202.1%20AA-%23005A9C)

## 📋 Descripción del Proyecto

**Agenda Cultural en Línea** es una plataforma web completa para la inscripción a eventos culturales con:

- ✅ **Frontend responsive** (99% móvil, optimizado para tercera edad)
- ✅ **Backend API REST** en PHP con patrón Repository
- ✅ **Base de datos MySQL** con sincronización bidireccional a Google Sheets
- ✅ **Panel administrativo** con control de eventos e inscripciones
- ✅ **Cumplimiento WCAG 2.1 AA** (accesibilidad total)
- ✅ **Cumplimiento RGPD** (protección de datos)
- ✅ **Seguridad avanzada** (CSRF, XSS, rate limiting, bcrypt)

## 🏗️ Arquitectura

```
┌─────────────────────────────────────────┐
│ FRONTEND (Astro 5 + Tailwind CSS)       │
│ - HTML estático generado en build time  │
│ - Zero JavaScript por defecto           │
│ - Tipografía 18px + iconos grandes      │
└────────────────┬────────────────────────┘
                 │ JSON REST API
                 ▼
┌─────────────────────────────────────────┐
│ API REST (PHP 8.x)                      │
│ - Endpoints seguros                     │
│ - Validación y sanitización             │
│ - Autenticación con bcrypt              │
└────────────────┬────────────────────────┘
                 │
         ┌───────┴──────────┐
         ▼                  ▼
    ┌─────────────┐   ┌──────────────┐
    │ MySQL       │   │ Google Sheets│
    │ (Primario)  │   │ (Sync)       │
    └─────────────┘   └──────────────┘
```

### Patrón Repository

La arquitectura utiliza el **patrón Repository** para total desacoplamiento:

- **DataRepositoryInterface**: Define contrato
- **MySQLRepository**: Implementación con PDO + prepared statements
- **SheetsRepository**: Implementación alternativa con Google Sheets API

**Ventaja**: Cambiar de backend sin reescribir endpoints.

## 📁 Estructura de Carpetas

```
Proyecto 2/
├── frontend/                      # Frontend Astro
│   ├── src/
│   │   ├── pages/                # Páginas Astro
│   │   │   ├── index.astro       # Inicio
│   │   │   ├── historial.astro   # Eventos pasados
│   │   │   └── evento/
│   │   │       └── [id].astro    # Detalle evento
│   │   ├── components/            # Componentes reutilizables
│   │   │   ├── EventCard.astro
│   │   │   ├── FormularioInscripcion.astro
│   │   │   └── ...
│   │   ├── layouts/               # Layouts
│   │   │   └── BaseLayout.astro   # Layout principal
│   │   ├── styles/                # CSS personalizado
│   │   └── assets/                # Imágenes, fonts
│   ├── package.json               # Dependencias npm
│   ├── astro.config.mjs           # Configuración Astro
│   └── tailwind.config.js         # Configuración Tailwind
│
├── backend/                       # Backend PHP
│   ├── private/                   # Código privado
│   │   ├── config.php             # Configuración global
│   │   ├── Repository/            # Patrón Repository
│   │   │   ├── DataRepositoryInterface.php
│   │   │   ├── MySQLRepository.php
│   │   │   └── SheetsRepository.php
│   │   ├── Database/              # Configuración BD
│   │   │   └── schema.sql         # Esquema MySQL
│   │   ├── Services/              # Servicios
│   │   │   └── AuthenticationService.php
│   │   ├── Middleware/            # Middleware
│   │   │   └── ProtegerRuta.php
│   │   └── Utils/                 # Utilidades
│   │       └── ApiResponse.php
│   ├── public/                    # Código público
│   │   ├── api/                   # Endpoints API
│   │   │   ├── eventos.php
│   │   │   ├── evento.php
│   │   │   ├── inscripcion.php
│   │   │   └── auth/
│   │   │       ├── login.php
│   │   │       └── logout.php
│   │   ├── admin/                 # Panel administrativo
│   │   │   ├── login.php          # Página de login
│   │   │   └── dashboard.php      # Dashboard
│   │   └── index.php              # Router principal
│   └── composer.json              # Dependencias PHP
│
└── docs/                          # Documentación
    ├── API.md                     # Documentación API
    ├── INSTALACION.md             # Guía de instalación
    └── WCAG.md                    # Guía WCAG 2.1 AA
```

## 🚀 Instalación y Setup

### Requisitos Previos

- **PHP 8.0+** (incluido en cPanel)
- **MySQL 8.0+** (incluido en cPanel)
- **Composer** (para dependencias PHP)
- **npm** (para Astro y Tailwind)
- **Node.js 16+** (para npm)

### Paso 1: Clonar o descargar proyecto

```bash
git clone <repositorio>
cd Proyecto\ 2
```

### Paso 2: Instalar dependencias

```bash
# Frontend
cd frontend
npm install

# Backend
cd ../backend
composer install
```

### Paso 3: Configurar base de datos

1. Acceder a **cPanel → MySQL Databases**
2. Crear base de datos: `agenda_cultural`
3. Crear usuario con permisos totales
4. Importar esquema:

```bash
mysql -u usuario -p agenda_cultural < backend/private/Database/schema.sql
```

### Paso 4: Configurar variables de entorno

```bash
# backend/private/.env
APP_ENV=production
DB_HOST=localhost
DB_USER=usuario_mysql
DB_PASS=contraseña_mysql
DB_NAME=agenda_cultural
API_BASE_URL=https://tudominio.com/api
```

### Paso 5: Compilar frontend

```bash
cd frontend
npm run build
# Output genera en: backend/public/
```

### Paso 6: Deploy a cPanel

```bash
# Subir carpeta backend/ a public_html/
# Los archivos estáticos del frontend ya están en public_html/
```

## 📊 Endpoints de API

### Eventos (Públicos)

```http
GET /api/eventos.php
GET /api/evento.php?id=1
```

### Inscripciones (Públicas)

```http
POST /api/inscripcion.php
Content-Type: application/json

{
  "evento_id": 1,
  "nombre": "Juan",
  "apellido": "Pérez",
  "telefono": "+34 600 123 456",
  "consentimiento_rgpd": true
}
```

### Autenticación (Privada)

```http
POST /api/auth/login.php
POST /api/auth/logout.php
```

## 🔐 Seguridad

### Implementado

- ✅ **Prepared Statements**: Prevención de inyección SQL
- ✅ **Escapado de datos**: Prevención de XSS
- ✅ **Tokens CSRF**: Protección en formularios
- ✅ **bcrypt**: Hash seguro de contraseñas (cost: 12)
- ✅ **Rate Limiting**: 5 intentos fallidos en 15 minutos
- ✅ **Headers de seguridad**: HSTS, CSP, X-Frame-Options, etc
- ✅ **Sessions seguras**: httpOnly, secure, SameSite=Strict

### Cumplimiento WCAG 2.1 AA

- ✅ **Tipografía**: 18px base (vs 16px estándar)
- ✅ **Contraste**: 4.5:1 en todo texto
- ✅ **Targets de toque**: 48x48px (vs 44px mínimo)
- ✅ **Navegación por teclado**: Tab, Shift+Tab, Enter
- ✅ **Focus visible**: Outline claro en todos los elementos
- ✅ **HTML semántico**: nav, main, article, section
- ✅ **ARIA complementario**: Cuando HTML no alcanza
- ✅ **Alternativas textuales**: Alt en imágenes

### Cumplimiento RGPD

- ✅ **Consentimiento explícito**: Registrado en BD
- ✅ **Minimización de datos**: Solo nombre, apellido, teléfono
- ✅ **Protección técnica**: HTTPS, bcrypt, control de acceso
- ✅ **Derechos ARCO**: Implementados en contacto
- ✅ **Auditoría**: Log completo de acciones
- ✅ **Aviso legal**: Publicado
- ✅ **Política de privacidad**: Publicada

## 📈 Estadísticas de Desarrollo

| Métrica | Valor |
|---------|-------|
| Líneas de código | ~2,500 |
| Funciones PHP | 80+ |
| Componentes Astro | 6 |
| Endpoints API | 7 |
| Tablas MySQL | 8 |
| Horas estimadas (Sprint 1) | 108 h |

## 📝 Credenciales de Prueba

### Admin

- **Email**: `admin@almadura.es`
- **Contraseña**: `admin123`

### Operador

- **Email**: `operador@almadura.es`
- **Contraseña**: `operador123`

## 🧪 Testing

### Testing Manual

```bash
# 1. Prueba de inscripción (flujo E2E)
- Ir a /
- Ver evento
- Inscribirse
- Verificar en MySQL y Google Sheets

# 2. Prueba de login
- Ir a /admin/login.php
- Ingresar credenciales admin
- Dashboard debe cargar

# 3. Prueba de accesibilidad
- Navegar con teclado (Tab, Shift+Tab, Enter)
- Validar contraste con color picker
- Probar con VoiceOver/NVDA
```

### Testing de Seguridad

```bash
# CSRF
- Verificar que POST requiere token

# XSS
- Intentar scripts en formularios (deben escaparse)

# SQL Injection
- Intentar SQL en campos de búsqueda

# Rate Limiting
- 5 intentos fallidos de login deben bloquear
```

## 🌐 Sincronización MySQL ↔ Google Sheets

### Configuración

1. Crear Google Cloud Project
2. Habilitar Sheets API
3. Crear cuenta de servicio
4. Obtener credenciales JSON
5. Compartir Sheets con email de servicio
6. Configurar en `/backend/private/config.php`

### Cron Job

```bash
# Agregar a cPanel cron
*/15 * * * * /usr/bin/php /home/usuario/public_html/api/sync-sheets.php
```

## 📚 Documentación Adicional

- [API.md](./docs/API.md) - Referencia completa de endpoints
- [INSTALACION.md](./docs/INSTALACION.md) - Guía paso a paso
- [WCAG.md](./docs/WCAG.md) - Detalles de accesibilidad
- [RGPD.md](./docs/RGPD.md) - Conformidad jurídica

## 🎓 Aprendizajes Clave

1. **Patrón Repository**: Separación perfecta entre lógica y persistencia
2. **Accesibilidad desde el diseño**: Más barato que corregir después
3. **Cumplimiento legal = funcionalidad**: RGPD no es "extra"
4. **Mobile-first**: 99% del uso es móvil
5. **Astro es perfecto para cPanel**: Zero JS, HTML estático

## 📞 Soporte

Para problemas o preguntas:

- 📧 Email: info@almadura.es
- 📱 Teléfono: +34 XXX XXX XXX
- 🐛 Issues: [GitHub Issues](https://github.com/almadura/agenda-cultural/issues)

## 📄 Licencia

© 2024 AlmaNatura. Todos los derechos reservados.

---

**Última actualización**: 19 de Abril de 2024
**Version**: 1.0.0
**Status**: Sprint 1 Completado ✅
