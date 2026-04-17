# ============================================================
#  AUTH SERVICE — Dockerfile para .NET 8
#  ⚠️  Este archivo se completa en el Paso 2 cuando crees
#      el proyecto con: dotnet new webapi -n AuthService
# ============================================================

# Etapa 1: compilar el proyecto
FROM mcr.microsoft.com/dotnet/sdk:8.0 AS build
WORKDIR /src

# Copia el archivo de proyecto y restaura dependencias
COPY ["AuthService.csproj", "."]
RUN dotnet restore

# Copia el código fuente y compila
COPY . .
RUN dotnet publish -c Release -o /app/publish

# Etapa 2: imagen final (más liviana, solo runtime)
FROM mcr.microsoft.com/dotnet/aspnet:8.0 AS final
WORKDIR /app
COPY --from=build /app/publish .

EXPOSE 5000
ENTRYPOINT ["dotnet", "AuthService.dll"]
