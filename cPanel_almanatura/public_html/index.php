<?php
/**
 * Punto de Entrada - index.php
 * AlmaNatura en cPanel
 * 
 * Este archivo es el router principal que:
 * 1. Procesa solicitudes a /api/
 * 2. Sirve archivos estáticos
 * 3. Renderiza páginas HTML
 */

// Cargar configuración
require_once dirname(__DIR__) . '/private/config.php';
require_once dirname(__DIR__) . '/private/autoload.php';

header('Content-Type: application/json; charset=utf-8');

// Obtener URI solicitada
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Remover el prefijo de la URL si existe
$uri = preg_replace('#^/[^/]*#', '', $uri);
if (empty($uri)) $uri = '/';

// Log en desarrollo
if (DEBUG_MODE) {
    error_log("[{$method}] {$uri}");
}

try {
    // === RUTAS API ===
    if (strpos($uri, '/api/') === 0) {
        handleApiRequest($uri, $method);
    }
    // === ARCHIVOS ESTÁTICOS ===
    else if (preg_match('#\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2)$#', $uri)) {
        serveStatic($uri);
    }
    // === PÁGINAS HTML ===
    else {
        servePage($uri);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor',
        'error' => DEBUG_MODE ? $e->getMessage() : null
    ]);
}

// === FUNCIONES ===

function handleApiRequest($uri, $method)
{
    // Procesar ruta API
    $path = str_replace('/api', '', $uri);
    $path = '/' . trim($path, '/');
    
    $parts = explode('/', trim($path, '/'));
    $endpoint = $parts[0] ?? '';
    $action = $parts[1] ?? 'list';
    $id = $parts[2] ?? null;

    // Router de endpoints
    switch ($endpoint) {
        case 'eventos':
            handleEventos($action, $method, $id);
            break;

        case 'inscripciones':
            handleInscripciones($action, $method, $id);
            break;

        case 'admin':
            handleAdmin($action, $method);
            break;

        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Endpoint no encontrado'
            ]);
    }
}

function handleEventos($action, $method, $id)
{
    $repo = new \AlmaNatura\Repository\MySQLRepository();
    $repo->connect();

    if ($method === 'GET') {
        if ($id) {
            $evento = $repo->getEventoById($id);
            echo json_encode(\AlmaNatura\Utils\ApiResponse::success($evento));
        } else {
            $eventos = $repo->getEventos();
            echo json_encode(\AlmaNatura\Utils\ApiResponse::success($eventos));
        }
    }
}

function handleInscripciones($action, $method, $id)
{
    $repo = new \AlmaNatura\Repository\MySQLRepository();
    $repo->connect();

    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $success = $repo->saveInscripcion($data);
        
        if ($success) {
            echo json_encode(\AlmaNatura\Utils\ApiResponse::success(
                null, 
                'Inscripción registrada correctamente'
            ));
        } else {
            echo json_encode(\AlmaNatura\Utils\ApiResponse::error(
                'Error al guardar la inscripción',
                400
            ));
        }
    } else if ($method === 'GET') {
        $inscripciones = $repo->getInscripciones();
        echo json_encode(\AlmaNatura\Utils\ApiResponse::success($inscripciones));
    }
}

function handleAdmin($action, $method)
{
    switch ($action) {
        case 'login':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $username = $data['username'] ?? '';
                $password = $data['password'] ?? '';

                if (\AlmaNatura\Services\AuthenticationService::login($username, $password)) {
                    echo json_encode(\AlmaNatura\Utils\ApiResponse::success(
                        ['username' => $username],
                        'Login exitoso'
                    ));
                } else {
                    echo json_encode(\AlmaNatura\Utils\ApiResponse::error(
                        'Credenciales inválidas',
                        401
                    ));
                }
            }
            break;

        case 'logout':
            \AlmaNatura\Services\AuthenticationService::logout();
            echo json_encode(\AlmaNatura\Utils\ApiResponse::success(
                null,
                'Sesión cerrada'
            ));
            break;

        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Acción no encontrada']);
    }
}

function serveStatic($path)
{
    $file = __DIR__ . $path;
    
    if (!file_exists($file) || !is_file($file)) {
        http_response_code(404);
        die('No encontrado');
    }

    // Determinar tipo MIME
    $mimeTypes = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2'
    ];

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';

    header('Content-Type: ' . $mimeType);
    header('Cache-Control: public, max-age=31536000');
    
    readfile($file);
    exit;
}

function servePage($path)
{
    // Cambiar header a HTML
    header('Content-Type: text/html; charset=utf-8');
    
    $pages = [
        '/' => 'index.html',
        '/evento' => 'evento.html',
        '/historial' => 'historial.html',
        '/admin' => 'admin/login.html',
        '/admin/login' => 'admin/login.html'
    ];

    // Buscar página
    $page = $pages[$path] ?? null;

    if ($page && file_exists(__DIR__ . '/' . $page)) {
        readfile(__DIR__ . '/' . $page);
    } else {
        // Mostrar página de inicio por defecto
        if (file_exists(__DIR__ . '/index.html')) {
            readfile(__DIR__ . '/index.html');
        } else {
            echo defaultPage();
        }
    }
    exit;
}

function defaultPage()
{
    return <<<'HTML'
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>AlmaNatura</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
            .container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); text-align: center; }
            h1 { color: #333; margin-bottom: 20px; }
            p { color: #666; margin-bottom: 10px; }
            .status { padding: 20px; background: #f0f0f0; border-radius: 5px; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>🌿 AlmaNatura</h1>
            <p>Bienvenido a la plataforma de eventos culturales</p>
            <div class="status">
                <p><strong>✓ Servidor funcionando correctamente</strong></p>
                <p>Base de datos: almanatura_db</p>
                <p>Entorno: production</p>
            </div>
        </div>
    </body>
    </html>
    HTML;
}
