# ============================================================
#  ORDERS SERVICE — PHP 8.2 + Laravel + SQL Server
#  IMPORTANTE: usamos php:8.2-cli-bookworm (Debian 12 fijo)
#  porque el ODBC Driver de Microsoft solo existe para Debian 12.
#  php:8.2-cli sin tag usa Debian 13 (Trixie) donde no hay paquetes.
# ============================================================

FROM php:8.3-cli-bookworm

ENV DEBIAN_FRONTEND=noninteractive

# ── 1. Dependencias base ──────────────────────────────────
RUN apt-get update && apt-get install -y \
    apt-transport-https \
    ca-certificates \
    curl \
    unzip \
    gnupg2 \
    libxml2-dev \
    libonig-dev \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# ── 2. Microsoft ODBC Driver 18 para Debian 12 Bookworm ──
#    gpg --dearmor convierte la clave al formato binario que apt espera
#    signed-by apunta al archivo de clave → evita el error de sqv
RUN curl -fsSL https://packages.microsoft.com/keys/microsoft.asc \
        | gpg --dearmor \
        | tee /usr/share/keyrings/microsoft-prod.gpg > /dev/null \
    && echo "deb [arch=amd64 signed-by=/usr/share/keyrings/microsoft-prod.gpg] \
        https://packages.microsoft.com/debian/12/prod bookworm main" \
        > /etc/apt/sources.list.d/mssql-release.list \
    && apt-get update \
    && ACCEPT_EULA=Y apt-get install -y msodbcsql18 unixodbc-dev \
    && rm -rf /var/lib/apt/lists/*

# ── 3. Extensiones PHP para SQL Server ───────────────────
RUN pecl install sqlsrv pdo_sqlsrv \
    && docker-php-ext-enable sqlsrv pdo_sqlsrv \
    && docker-php-ext-install mbstring xml zip pdo

# ── 4. Composer ───────────────────────────────────────────
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# ── 5. Código de la app ───────────────────────────────────
WORKDIR /var/www

COPY . .

# composer update resuelve darkaonline/l5-swagger que se agregó después del lock file
RUN composer update --optimize-autoloader --no-interaction \
    && php artisan vendor:publish --provider="L5Swagger\L5SwaggerServiceProvider" --tag=l5-swagger-config --force

# Dar permisos de escritura a storage y cache (Laravel + l5-swagger los necesitan)
RUN mkdir -p storage/framework/{cache,sessions,views} storage/api-docs \
    && chmod -R 775 storage bootstrap/cache

# Copiar y preparar el entrypoint
COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 8000

# El entrypoint regenera el config cache con las vars de Docker Compose
# y luego arranca php artisan serve
ENTRYPOINT ["/entrypoint.sh"]
