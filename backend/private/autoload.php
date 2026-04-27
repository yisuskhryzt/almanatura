<?php
/**
 * Autoloader para AlmaNatura
 * 
 * Carga automáticamente las clases PHP del proyecto
 */

// Registrar el autoloader
spl_autoload_register(function ($class) {
    // Namespace prefix
    $prefix = 'AlmaNatura\\';
    
    // Check if the class uses the namespace
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    // Get the relative class name
    $relative_class = substr($class, $len);
    
    // Replace namespace separators with directory separators
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative_class) . '.php';
    
    // If the file exists, require it
    if (file_exists($file)) {
        require $file;
    }
});

// Alternativamente, si las clases no usan namespace, usar require directo
// o crear un mapa de clases

// Por ahora, retornar true para indicar que el autoloader está cargado
return true;
