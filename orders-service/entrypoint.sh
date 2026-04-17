#!/bin/bash
# ================================================================
#  ENTRYPOINT — se ejecuta cada vez que el contenedor arranca.
#  Las variables de Docker Compose ya están disponibles aquí.
# ================================================================
set -e

echo ">>> Limpiando caché de configuración anterior..."
php artisan config:clear
php artisan route:clear
php artisan view:clear

echo ">>> Generando caché con variables de entorno actuales..."
php artisan config:cache
php artisan route:cache

echo ">>> Generando documentación Swagger/OpenAPI..."
php artisan l5-swagger:generate

echo ">>> Iniciando servidor Laravel en 0.0.0.0:8000..."
exec php artisan serve --host=0.0.0.0 --port=8000
