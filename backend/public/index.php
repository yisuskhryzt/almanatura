<?php
/**
 * Router de la aplicación AlmaNatura
 * 
 * Maneja solicitudes a:
 * 1. API (endpoints PHP en /api/)
 * 2. Archivos estáticos (HTML, CSS, JS, imágenes)
 * 3. Páginas dinámicas del frontend (Astro)
 */

// Cambiar a la raíz del proyecto (backend)
chdir(dirname(__DIR__));

// Cargar autoloader de Composer
// Nota: dentro de Docker, __DIR__ es /var/www/html que mapea a backend/public
// Así que ../private es la ruta correcta
require_once dirname(__DIR__) . '/private/autoload.php';

// Obtener la URI solicitada
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$method = $_SERVER['REQUEST_METHOD'];

// Log de solicitud
error_log("[{$method}] {$uri}");

/**
 * MANEJO DE SOLICITUDES A /API/
 * 
 * Todas las solicitudes que comienzan con /api/ son procesadas por PHP
 */
if (strpos($uri, '/api/') === 0 || strpos($uri, '/api') === 0) {
    // Router de API REST
    $path = str_replace('/api/', '', $uri);
    $path = str_replace('/api', '', $path);
    $path = '/' . trim($path, '/');

    // Procesar según el endpoint
    // Nota: implementar rutas específicas según necesidad
    
    // Ejemplo de estructura básica:
    // /api/eventos → GET lista de eventos
    // /api/eventos/1 → GET evento específico
    // /api/admin/login → POST login
    // etc.

    header('Content-Type: application/json');
    
    if (empty($path) || $path === '/') {
        http_response_code(404);
        echo json_encode(['error' => 'API endpoint no encontrado']);
        exit;
    }

    // Aquí irían las rutas de API reales
    // Por ahora, retornar 404 para endpoints no implementados
    http_response_code(404);
    echo json_encode([
        'error' => 'Endpoint no implementado',
        'path' => $path,
        'method' => $method
    ]);
    exit;
}

/**
 * ARCHIVOS ESTÁTICOS Y PÁGINAS DEL FRONTEND
 * 
 * Si el archivo/directorio existe, servir si es un archivo o directorio del frontend
 */
$publicPath = __DIR__;
$requestedFile = $publicPath . $uri;

// Verificar si es un archivo real (CSS, JS, imágenes, etc.)
if (is_file($requestedFile)) {
    // Permitir que el servidor web sirva archivos estáticos
    // En modo CLI con el servidor integrado de PHP, esto no sucede
    // Por lo que lo manejamos aquí
    
    // Obtener tipo MIME
    $mimeTypes = [
        'js' => 'application/javascript',
        'css' => 'text/css',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
        'ico' => 'image/x-icon',
    ];
    
    $ext = pathinfo($requestedFile, PATHINFO_EXTENSION);
    $mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';
    
    if ($ext === 'html') {
        $mimeType = 'text/html; charset=utf-8';
    }
    
    header("Content-Type: {$mimeType}");
    readfile($requestedFile);
    exit;
}

// Verificar si es un directorio con index.html
if (is_dir($requestedFile)) {
    $indexFile = $requestedFile . '/index.html';
    if (is_file($indexFile)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($indexFile);
        exit;
    }
}

/**
 * PÁGINAS DEL FRONTEND (Astro SSG)
 * 
 * Si no es un archivo/directorio real, asumir que es una página del frontend
 * e intentar servir /index.html (para manejo de rutas del cliente)
 */
$indexFile = $publicPath . '/index.html';
if (is_file($indexFile)) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($indexFile);
    exit;
}

// Si todo falla, retornar 404
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - No Encontrado</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #f0fdf4 0%, #fef3c7 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            padding: 40px 20px;
            max-width: 600px;
            text-align: center;
        }
        h1 {
            font-size: 48px;
            color: #15803d;
            margin: 0 0 10px;
        }
        p {
            color: #666;
            line-height: 1.6;
        }
        a {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 24px;
            background: #22c55e;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }
        a:hover {
            background: #16a34a;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>404</h1>
        <p>Página no encontrada</p>
        <p style="color: #999; font-size: 14px;">URI: <?php echo htmlspecialchars($uri); ?></p>
        <a href="/">Volver al Inicio</a>
    </div>
</body>
</html>
<?php
/**
 * Router Principal - Redirige a Astro o API
 * 
 * Lógica:
 * - Si pide /api/* → Pasa a endpoint específico
 * - Si pide /admin/* → Pasa a archivo admin específico
 * - Si no → Sirve archivo estático compilado por Astro
 */

$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestUri = str_replace('/admin-panel', '', $requestUri); // Remove base path if needed

// === API REQUESTS ===
if (strpos($requestUri, '/api/') === 0) {
    // Extrae el path del API
    $apiPath = substr($requestUri, 5); // Remove '/api/'
    $apiFile = __DIR__ . '/api/' . $apiPath . '.php';
    
    // Intenta encontrar el archivo
    if (file_exists($apiFile)) {
        include $apiFile;
        exit;
    }
    
    // Si no existe, retorna 404
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Endpoint no encontrado']);
    exit;
}

// === ADMIN REQUESTS ===
if (strpos($requestUri, '/admin') === 0) {
    // Extrae el archivo admin solicitado
    $adminFile = __DIR__ . '/admin' . $requestUri . '.php';
    
    // Manejo especial para /admin y /admin/
    if ($requestUri === '/admin' || $requestUri === '/admin/') {
        $adminFile = __DIR__ . '/admin/dashboard.php';
    }
    
    if (file_exists($adminFile)) {
        include $adminFile;
        exit;
    }
    
    // Si no existe, intenta sin .php
    $adminFile = str_replace('.php.php', '.php', $adminFile);
    if (file_exists($adminFile)) {
        include $adminFile;
        exit;
    }
    
    http_response_code(404);
    echo "404 - Página no encontrada";
    exit;
}

// === STATIC FILES ===
// Intenta servir archivo estático (CSS, JS, PNG, etc)
if (file_exists(__DIR__ . $requestUri) && is_file(__DIR__ . $requestUri)) {
    // Establecer content-type correcto
    $ext = pathinfo($requestUri, PATHINFO_EXTENSION);
    $mimeTypes = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
    ];
    
    if (isset($mimeTypes[$ext])) {
        header('Content-Type: ' . $mimeTypes[$ext]);
    }
    
    readfile(__DIR__ . $requestUri);
    exit;
}

// === FALLBACK: INDEX.HTML (Astro) ===
// Si no es API ni admin ni archivo estático, sirve index.html (SPA Astro)
$indexFile = __DIR__ . '/index.html';
if (file_exists($indexFile)) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($indexFile);
    exit;
}

// Si tampoco existe index.html, retorna 404
http_response_code(404);
header('Content-Type: text/html');
echo '<h1>404 - No encontrado</h1><p>El archivo solicitado no existe.</p>';
