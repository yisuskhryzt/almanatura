#!/usr/bin/env powershell
# Script de instalación rápida para desarrollo local
# Uso: .\setup-local.ps1

Write-Host "==================================" -ForegroundColor Cyan
Write-Host "Agenda Cultural - Setup Local" -ForegroundColor Cyan
Write-Host "==================================" -ForegroundColor Cyan
Write-Host ""

# Verificar Docker
Write-Host "✓ Verificando Docker..." -ForegroundColor Yellow
try {
    docker --version | Out-Null
    Write-Host "✅ Docker instalado" -ForegroundColor Green
} catch {
    Write-Host "❌ Docker NO instalado. Descárgalo en: https://www.docker.com/products/docker-desktop" -ForegroundColor Red
    exit 1
}

# Verificar Node.js
Write-Host ""
Write-Host "✓ Verificando Node.js..." -ForegroundColor Yellow
try {
    $nodeVersion = node --version
    Write-Host "✅ Node.js $nodeVersion instalado" -ForegroundColor Green
} catch {
    Write-Host "❌ Node.js NO instalado" -ForegroundColor Red
    exit 1
}

# Iniciar contenedores
Write-Host ""
Write-Host "✓ Levantando contenedores Docker..." -ForegroundColor Yellow
docker-compose up -d
if ($LASTEXITCODE -eq 0) {
    Write-Host "✅ Contenedores iniciados" -ForegroundColor Green
} else {
    Write-Host "❌ Error al iniciar contenedores" -ForegroundColor Red
    exit 1
}

# Esperar a que MySQL esté listo
Write-Host ""
Write-Host "⏳ Esperando a que MySQL esté listo (máx 60s)..." -ForegroundColor Yellow
$maxWait = 60
$elapsed = 0
while ($elapsed -lt $maxWait) {
    try {
        $result = docker exec almatura-mysql mysqladmin ping -h localhost 2>&1
        if ($result -like "*mysqld is alive*") {
            Write-Host "✅ MySQL está listo" -ForegroundColor Green
            break
        }
    } catch { }
    
    Start-Sleep -Seconds 2
    $elapsed += 2
    Write-Host "." -NoNewline
}

if ($elapsed -ge $maxWait) {
    Write-Host ""
    Write-Host "⚠ Timeout esperando MySQL. Ejecuta: docker-compose logs mysql" -ForegroundColor Yellow
}

# Instalar dependencias frontend
Write-Host ""
Write-Host "✓ Instalando dependencias frontend..." -ForegroundColor Yellow
Set-Location frontend
npm install 2>&1 | Out-Null
if ($LASTEXITCODE -eq 0) {
    Write-Host "✅ Dependencias instaladas" -ForegroundColor Green
} else {
    Write-Host "⚠ npm install tuvo warnings (esto es normal)" -ForegroundColor Yellow
}

# Compilar frontend
Write-Host ""
Write-Host "✓ Compilando Astro..." -ForegroundColor Yellow
npm run build 2>&1 | Out-Null
if ($LASTEXITCODE -eq 0) {
    Write-Host "✅ Frontend compilado" -ForegroundColor Green
} else {
    Write-Host "❌ Error compilando frontend" -ForegroundColor Red
    exit 1
}

# Resumen
Write-Host ""
Write-Host "==================================" -ForegroundColor Green
Write-Host "✅ INSTALACIÓN COMPLETADA" -ForegroundColor Green
Write-Host "==================================" -ForegroundColor Green
Write-Host ""
Write-Host "🌐 Accede a: http://localhost:8080" -ForegroundColor Cyan
Write-Host "🔐 Admin: http://localhost:8080/admin/login.php" -ForegroundColor Cyan
Write-Host "📊 API: http://localhost:8080/api/eventos.php" -ForegroundColor Cyan
Write-Host ""
Write-Host "👤 Credenciales:" -ForegroundColor Yellow
Write-Host "   Email: admin@almadura.es" -ForegroundColor White
Write-Host "   Password: admin123" -ForegroundColor White
Write-Host ""
Write-Host "Para detener: docker-compose down" -ForegroundColor Gray
Write-Host ""
