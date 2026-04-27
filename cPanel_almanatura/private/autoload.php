<?php
/**
 * Autoloader para AlmaNatura
 * Carga automáticamente las clases PHP del proyecto
 */

spl_autoload_register(function ($class) {
    $prefix = 'AlmaNatura\\';
    $len = strlen($prefix);
    
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});
