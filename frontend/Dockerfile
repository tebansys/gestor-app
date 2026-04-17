# ============================================================
#  FRONTEND — Dockerfile para Angular 17
#  ⚠️  Este archivo se completa en el Paso 4 cuando crees
#      el proyecto con: ng new gestor-app
# ============================================================

# Etapa 1: compilar Angular
FROM node:20-alpine AS build
WORKDIR /app

COPY package*.json ./
RUN npm ci

COPY . .
RUN npm run build -- --configuration production

# Etapa 2: servir con Nginx (mucho más liviano que Node)
FROM nginx:alpine AS final

# Copia el build de Angular al directorio de Nginx
COPY --from=build /app/dist/gestor-app/browser /usr/share/nginx/html

# Configuración de Nginx para Angular (maneja rutas SPA)
COPY nginx.conf /etc/nginx/conf.d/default.conf

EXPOSE 80
