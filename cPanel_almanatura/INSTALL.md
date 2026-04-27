# 📋 INSTRUCCIONES DE DESPLIEGUE EN cPANEL

## Resumen Ejecutivo

Esta es la versión de **AlmaNatura adaptada para cPanel** con Apache y PHP.

### Credenciales Pre-Configuradas

```
Base de Datos: almanatura_db
Usuario BD: almanatura_user
Contraseña BD: AlmaNatura2026!

Admin Username: admin
Admin Password: admin123
```

## Paso a Paso

### 1️⃣ Preparar cPanel

- [ ] Acceder a cPanel con usuario y contraseña
- [ ] Navegar a **Databases > MySQL Databases**
- [ ] Crear BD: `almanatura_db`
- [ ] Crear usuario: `almanatura_user` con contraseña `AlmaNatura2026!`
- [ ] Asignar usuario a BD con todos los permisos

### 2️⃣ Crear Estructura de Carpetas

**En el nivel RAÍZ de tu cuenta (fuera de public_html):**

```
Tu cuenta en cPanel
├── public_html/          (aquí va el contenido de public_html/)
├── private/              (CREAR ESTA CARPETA)
└── other_folders/
```

### 3️⃣ Subir Archivos

**Opción 1: File Manager (Recomendado)**

1. Ve a cPanel → **File Manager**
2. Navega a `public_html`
3. Sube TODOS los archivos de `cPanel_almanatura/public_html/` aquí
4. Regresa al nivel anterior (raíz de la cuenta)
5. Crea carpeta `private` (si no existe)
6. Sube TODOS los archivos de `cPanel_almanatura/private/` aquí

**Opción 2: FTP/SFTP (Filezilla)**

```
Conexión FTP:
Host: tu_dominio.com (o servidor FTP de cPanel)
Usuario: tu_usuario_cpanel
Contraseña: tu_contraseña_cpanel
Puerto: 21 (o 22 para SFTP)

Estructura:
/public_html/    ← Sube carpeta public_html aquí
/private/        ← Crea carpeta private aquí
```

### 4️⃣ Importar Base de Datos

1. En cPanel → **phpMyAdmin**
2. Selecciona la BD `almanatura_db`
3. Tab **Import**
4. Selecciona archivo `private/Database/schema.sql`
5. Click **Go/Import**

### 5️⃣ Verificar Instalación

Abre en tu navegador:
- `https://tu_dominio.com` → Debería mostrar página de inicio
- `https://tu_dominio.com/admin/login` → Panel de login

## 🔧 Configuración Adicional

### Si cambian las rutas...

En `public_html/index.php`, línea 13:

```php
require_once dirname(__DIR__) . '/private/config.php';
```

Asegúrate que coincida con tu estructura de carpetas.

### Modificar Credenciales de BD

Edita `private/.env`:

```env
DB_HOST=localhost
DB_USER=tu_usuario
DB_PASS=tu_contraseña
DB_NAME=tu_base_datos
```

## 🔐 Cambiar Contraseña Admin

En `private/Services/AuthenticationService.php`:

```php
$validUsers = [
    'admin' => password_hash('tu_nueva_contraseña', PASSWORD_BCRYPT)
];
```

Reemplaza `'tu_nueva_contraseña'` con tu contraseña.

## ✅ Checklist Final

- [ ] Base de datos creada en cPanel
- [ ] Usuario MySQL creado y asignado
- [ ] Archivos de `public_html/` subidos
- [ ] Carpeta `private/` creada fuera de `public_html/`
- [ ] Archivo schema.sql importado
- [ ] `.env` contiene credenciales correctas
- [ ] `https://tu_dominio.com` funciona
- [ ] `https://tu_dominio.com/admin/login` funciona
- [ ] Credenciales admin cambiadas (IMPORTANTE en producción)

## 🆘 Problemas Comunes

| Problema | Solución |
|----------|----------|
| Error 500 en `/api/` | Verificar que carpeta `private/` existe y rutas son correctas |
| "Cannot connect to database" | Verificar credenciales en `.env` y que MySQL está habilitado |
| Error 404 en rutas limpias | Verificar que `.htaccess` está en `public_html/` |
| Permisos denegados | Cambiar permisos de carpeta a 755 |

## 📞 Soporte

Si necesitas ayuda:
1. Verifica los logs de error en cPanel
2. Revisa la consola del navegador (F12)
3. Consulta la documentación de cPanel

---

**¡Listo! Tu aplicación AlmaNatura está en cPanel.**
