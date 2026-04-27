<?php
/**
 * Utilidades: ApiResponse.php
 * 
 * Clase helper para estandarizar responses de API
 * Facilita la devolución de errores y datos de forma consistente
 */

declare(strict_types=1);

namespace AlmaNatura\AgendaCultural\Utils;

class ApiResponse
{
    /**
     * Retornar respuesta exitosa
     * 
     * @param array $data Datos a retornar
     * @param string $mensaje Mensaje opcional
     * @param int $statusCode Código HTTP (default: 200)
     */
    public static function success(
        array $data,
        string $mensaje = '',
        int $statusCode = 200
    ): void {
        http_response_code($statusCode);
        $response = [
            'success' => true,
            'data' => $data,
        ];
        
        if (!empty($mensaje)) {
            $response['mensaje'] = $mensaje;
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Retornar respuesta de error
     * 
     * @param string $error Mensaje de error
     * @param int $statusCode Código HTTP (default: 400)
     * @param array $errores Errores adicionales (opcional)
     */
    public static function error(
        string $error,
        int $statusCode = 400,
        array $errores = []
    ): void {
        http_response_code($statusCode);
        $response = [
            'success' => false,
            'error' => $error,
        ];
        
        if (!empty($errores)) {
            $response['errores'] = $errores;
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Validar método HTTP
     * 
     * @param string|array $metodos Métodos permitidos
     * @return bool
     */
    public static function validarMetodo($metodos): bool
    {
        $metodos = (array) $metodos;
        $metodoActual = $_SERVER['REQUEST_METHOD'];
        
        if (!in_array($metodoActual, $metodos, true)) {
            self::error(
                "Método {$metodoActual} no permitido. Permitidos: " . implode(', ', $metodos),
                statusCode: 405
            );
        }
        
        return true;
    }
    
    /**
     * Obtener datos del request (JSON o form-data)
     * 
     * @return array
     */
    public static function obtenerDatos(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        
        if (strpos($contentType, 'application/json') !== false) {
            $datos = json_decode(file_get_contents('php://input'), true);
            return $datos ?? [];
        }
        
        return $_POST; // form-data
    }
    
    /**
     * Validar que un campo existe y no es vacío
     * 
     * @param array $datos
     * @param string|array $campos
     * @return array Errores encontrados (vacío si todo OK)
     */
    public static function validarCamposRequeridos(array $datos, $campos): array
    {
        $campos = (array) $campos;
        $errores = [];
        
        foreach ($campos as $campo) {
            if (empty($datos[$campo])) {
                $errores[] = "El campo '{$campo}' es requerido";
            }
        }
        
        return $errores;
    }
}
