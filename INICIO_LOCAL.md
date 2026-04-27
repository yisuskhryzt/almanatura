# 🚀 Guía de Instalación Local - Agenda Cultural AlmaNatura

## ⚡ Inicio Rápido (5 minutos)

### Requisitos
- ✅ Docker Desktop (descarga: https://www.docker.com/products/docker-desktop)
- ✅ Node.js v18+ (ya tienes v24.14.1 ✓)
- ✅ npm 11+ (ya tienes 11.11.0 ✓)

### 1️⃣ Instalar Docker (Si no lo tienes)

```bash
# Windows: Descarga e instala
https://www.docker.com/products/docker-desktop

# Después de instalar:
# - Reinicia Windows
# - Abre PowerShell y verifica:
docker --version
docker-compose --version
```

### 2️⃣ Levantar Servicios (BD + API)

```bash
# En la carpeta raíz del proyecto:
cd "c:\Instituto San Sebastián\3er Año\1er Trimestre\Taller de Integración Profesional\AlmaNatura\Proyecto 2"

# Iniciar contenedores (MySQL + PHP Apache)
docker-compose up -d

# Verificar que está corriendo:
docker-compose ps

# Ver logs:
docker-compose logs -f
```

**Espera 30 segundos a que MySQL se inicialice completamente**

### 3️⃣ Instalar Dependencias del Frontend

```bash
cd frontend
npm install

# Si hay warnings, está bien (npm audit fix puede esperar)
```

### 4️⃣ Compilar Frontend (Astro)

```bash
npm run build

# Output se genera en: ../backend/public/
```

### 5️⃣ Acceder al Proyecto

| Servicio | URL | Descripción |
|----------|-----|------------|
| **Sitio Web** | http://localhost:8080 | Frontend público |
| **Admin Login** | http://localhost:8080/admin/login.php | Panel administrativo |
| **API** | http://localhost:8080/api | Endpoints REST |
| **MySQL** | localhost:3306 | Base de datos |

### 6️⃣ Credenciales de Prueba

```
Email: admin@almadura.es
Contraseña: admin123

(O operador@almadura.es / operador123)
```

---

## 📊 Arquitectura Local

```
Tu PC Windows
├── Node.js (npm) → Compila Astro
│   └── frontend/ (HTML estático)
│
└── Docker
    ├── MySQL 8.0 (Puerto 3306)
    │   └── Base de datos: agenda_cultural
    │
    └── PHP 8.0 + Apache (Puerto 8080)
        ├── API REST
        └── Panel Admin
```

---

## 🔍 Verificar que Todo Funciona

### 1. Verificar MySQL

```bash
# Conectar a la BD desde tu PC
mysql -h 127.0.0.1 -u almadura -p almadura123 -D agenda_cultural

# Ver tablas:
SHOW TABLES;

# Verificar usuarios iniciales:
SELECT id, nombre, email, rol FROM usuarios;

# Salir:
exit;
```

### 2. Verificar API

```bash
# En PowerShell:
Invoke-WebRequest -Uri "http://localhost:8080/api/eventos.php"
```

Debe responder con JSON:
```json
{
  "success": true,
  "data": [],
  "total": 0
}
```

### 3. Verificar Frontend

Abre en navegador:
```
http://localhost:8080
```

Debe cargar la página de inicio en **menos de 1 segundo** ⚡

---

## 🛑 Detener Servicios

```bash
# Parar contenedores (sin eliminar datos)
docker-compose down

# Parar y eliminar todo (incluyendo BD)
docker-compose down -v
```

---

## 🐛 Troubleshooting

### Error: "Docker no instalado"
→ Descarga desde https://www.docker.com/products/docker-desktop

### Error: "Puerto 3306 ya en uso"
→ Algo está usando MySQL. Opción: cambiar puerto en docker-compose.yml (línea 22)

### Error: "MySQL no inicializa"
→ Espera 60 segundos y ejecuta:
```bash
docker-compose logs mysql
```

### Error: "Archivo schema.sql no encontrado"
→ Verifica que exista:
```
backend/private/Database/schema.sql
```

### Frontend no carga
→ Regenera archivos estáticos:
```bash
cd frontend
npm run build
```

---

## 📝 Desarrollo Iterativo

**Durante desarrollo, abre 2 terminales:**

**Terminal 1: Monitorear cambios en Astro**
```bash
cd frontend
npm run dev
```
→ Recarga automática en http://localhost:3000

**Terminal 2: Ver logs del backend**
```bash
docker-compose logs -f php
```

---

## 🚀 Una Vez que Funciona Localmente

1. ✅ Prueba el sitio completo
2. ✅ Prueba inscripción a eventos
3. ✅ Prueba login en admin
4. ✅ Verifica que MySQL guarda datos
5. ✅ **ENTONCES** subes todo a cPanel

---

## 📋 Checklist Final

- [ ] Docker instalado y corriendo (`docker --version`)
- [ ] Node.js instalado (`node -v`)
- [ ] `docker-compose up -d` ejecutado
- [ ] `npm install` en frontend completado
- [ ] `npm run build` generó archivos estáticos
- [ ] http://localhost:8080 carga correctamente
- [ ] Puedo acceder a /admin/login.php
- [ ] API responde en http://localhost:8080/api/eventos.php
- [ ] Puedo conectar a MySQL y ver tablas

---

**¡Listo! Ahora tienes el proyecto funcionando localmente.** 🎉

Cualquier problema, avísame en el chat. 👋
