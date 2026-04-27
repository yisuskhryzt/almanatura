#!/bin/bash
# Instalar dependencias de PHP (si es necesario)
# Nota: En cPanel, composer generalmente no es necesario
# Este archivo es por si necesitas instalar dependencias

if ! command -v composer &> /dev/null; then
    echo "Composer no está instalado"
    echo "En cPanel, generalmente no es necesario usar Composer"
    echo "Las clases están autoloaded en private/autoload.php"
else
    composer install
fi

echo "✓ Instalación completada"
