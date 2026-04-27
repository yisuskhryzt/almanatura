# AlmaNatura - Versión cPanel

Este directorio contiene la estructura completa de AlmaNatura lista para desplegarse en **cPanel** con Apache y PHP.

## 📋 Estructura

```
cPanel_almanatura/
├── public_html/          ← Sube esto a public_html en cPanel
│   ├── index.php        (Router principal)
│   ├── index.html       (Página de inicio)
│   ├── admin/
│   │   └── login.html   (Panel de login)
│   ├── .htaccess        (Reescritura de URLs)
│   └── assets/          (CSS, JS, imágenes)
│
└── private/             ← Sube esto fuera de public_html
    ├── .env             (Credenciales)
    ├── config.php
    ├── autoload.php
    ├── Database/
    │   └── schema.sql   (Estructura BD)
    ├── Services/
    ├── Repository/
    ├── Middleware/
    └── Utils/
```

## 🚀 Instalación en cPanel

### Paso 1: Crear Base de Datos

1. Accede a **cPanel** → **MySQL Databases**
2. Crea una nueva base de datos:
   - **Nombre**: `almanatura_db`
3. En **MySQL Users**, crea un nuevo usuario:
   - **Usuario**: `almanatura_user`
   - **Contraseña**: `AlmaNatura2026!`
4. Asigna el usuario a la base de datos con todos los permisos

### Paso 2: Importar Esquema

1. Ve a **phpMyAdmin** en cPanel
2. Selecciona la BD `almanatura_db`
3. Ve a **Import**
4. Sube el archivo `private/Database/schema.sql`
5. Haz clic en **Import**

### Paso 3: Subir Archivos

#### Opción A: Usando File Manager (cPanel)
1. Ve a **File Manager**
2. Navega a `public_html`
3. Elimina el contenido existente (si lo hay)
4. Sube todo el contenido de `cPanel_almanatura/public_html/`

#### Opción B: Usando FTP/SFTP
1. Conecta con un cliente FTP (Filezilla)
2. Sube `cPanel_almanatura/public_html/*` a `/public_html/`

### Paso 4: Crear Carpeta Private (IMPORTANTE)

1. En **File Manager**, navega al nivel ARRIBA de `public_html`
2. Crea una carpeta llamada `private` (está afuera de `public_html`)
3. Sube todo el contenido de `cPanel_almanatura/private/` a esta carpeta

**Nota**: La carpeta `private` DEBE estar fuera de `public_html` para seguridad.

### Paso 5: Ajustar Rutas en index.php (Si es necesario)

En `public_html/index.php`, verifica la ruta hacia la carpeta private:

```php
require_once dirname(__DIR__) . '/private/config.php';
```

Si la estructura cambia, ajusta accordingly.

## 🔐 Credenciales

**Base de Datos:**
- Host: `localhost`
- Usuario: `almanatura_user`
- Contraseña: `AlmaNatura2026!`
- BD: `almanatura_db`

**Admin Panel:**
- Usuario: `admin`
- Contraseña: `admin123`

## 📡 API Endpoints

### Eventos
- `GET /api/eventos` - Lista todos los eventos
- `GET /api/eventos/{id}` - Obtiene un evento específico

### Inscripciones
- `POST /api/inscripciones` - Registra una inscripción
- `GET /api/inscripciones` - Lista todas (requiere autenticación)

### Admin
- `POST /api/admin/login` - Inicia sesión
- `GET /api/admin/logout` - Cierra sesión

## ✅ Verificación

1. Accede a `https://tunominio.com` - Deberías ver la página de inicio
2. Accede a `https://tunominio.com/admin/login` - Deberías ver el panel de login
3. Intenta loguear con admin/admin123

## ⚠️ Seguridad

- Cambiar credenciales predeterminadas
- Usar HTTPS (debería estar automático en cPanel)
- El archivo `.env` contiene credenciales sensibles
- Asegurar que la carpeta `private/` no sea accesible públicamente

## 🛠️ Troubleshooting

**Error: "Fatal error: require_once ... private/config.php"**
- Verificar que la carpeta `private` existe fuera de `public_html`
- Verificar permisos de carpeta (755 es lo normal)

**Error: "No se puede conectar a la BD"**
- Verificar credenciales en `.env`
- Verificar que MySQL está habilitado en cPanel

**Error 404 en rutas**
- Verificar que `.htaccess` está en `public_html/`
- Verificar que `mod_rewrite` está habilitado en Apache

## 📚 Recursos

- [cPanel Documentation](https://docs.cpanel.net/)
- [PHP en cPanel](https://documentation.cpanel.net/display/CKB/PHP)
