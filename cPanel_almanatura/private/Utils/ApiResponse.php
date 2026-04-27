<?php
/**
 * Respuesta API estandarizada
 */

namespace AlmaNatura\Utils;

class ApiResponse
{
    public static function success($data = null, $message = 'Éxito', $code = 200)
    {
        http_response_code($code);
        return [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    public static function error($message = 'Error', $code = 400, $errors = null)
    {
        http_response_code($code);
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
}
