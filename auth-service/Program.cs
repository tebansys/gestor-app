using System.Text;
using AuthService.Data;
using AuthService.Services;
using Microsoft.AspNetCore.Authentication.JwtBearer;
using Microsoft.EntityFrameworkCore;
using Microsoft.IdentityModel.Tokens;
using Microsoft.OpenApi.Models;

// ════════════════════════════════════════════════════════════════
//  GESTOR — Auth Service  (.NET 8)
//  Program.cs = el punto de entrada y configuración de toda la app
// ════════════════════════════════════════════════════════════════

var builder = WebApplication.CreateBuilder(args);

// ── 1. Controladores ──────────────────────────────────────────────
builder.Services.AddControllers();

// ── 2. Entity Framework → SQL Server ─────────────────────────────
//    La cadena de conexión viene de appsettings.json o variables de entorno Docker
builder.Services.AddDbContext<AppDbContext>(options =>
    options.UseSqlServer(
        builder.Configuration.GetConnectionString("DefaultConnection"),
        sql => sql.EnableRetryOnFailure(3)  // reintenta si SQL Server aún no arrancó
    )
);

// ── 3. JWT Authentication ────────────────────────────────────────
var jwtKey      = builder.Configuration["Jwt:Key"]!;
var jwtIssuer   = builder.Configuration["Jwt:Issuer"]!;
var jwtAudience = builder.Configuration["Jwt:Audience"]!;

builder.Services.AddAuthentication(JwtBearerDefaults.AuthenticationScheme)
    .AddJwtBearer(options =>
    {
        options.TokenValidationParameters = new TokenValidationParameters
        {
            ValidateIssuerSigningKey = true,
            IssuerSigningKey         = new SymmetricSecurityKey(Encoding.UTF8.GetBytes(jwtKey)),
            ValidateIssuer           = true,
            ValidIssuer              = jwtIssuer,
            ValidateAudience         = true,
            ValidAudience            = jwtAudience,
            ValidateLifetime         = true,
            ClockSkew                = TimeSpan.Zero  // sin margen extra de expiración
        };
    });

builder.Services.AddAuthorization();

// ── 4. Servicios propios ──────────────────────────────────────────
builder.Services.AddScoped<TokenService>();

// ── 5. CORS — permite que Angular (localhost:4200) consuma la API ─
builder.Services.AddCors(options =>
{
    options.AddPolicy("AllowAngular", policy =>
        policy
            .WithOrigins("http://localhost:4200")
            .AllowAnyHeader()
            .AllowAnyMethod()
    );
});

// ── 6. Swagger con botón "Authorize" para probar endpoints JWT ────
builder.Services.AddEndpointsApiExplorer();
builder.Services.AddSwaggerGen(c =>
{
    c.SwaggerDoc("v1", new OpenApiInfo
    {
        Title       = "Gestor — Auth API",
        Version     = "v1",
        Description = "Microservicio de autenticación: registro, login y validación JWT"
    });

    // Agrega el campo "Bearer token" en Swagger UI
    var securityScheme = new OpenApiSecurityScheme
    {
        Name         = "Authorization",
        Type         = SecuritySchemeType.Http,
        Scheme       = "bearer",
        BearerFormat = "JWT",
        In           = ParameterLocation.Header,
        Description  = "Pega aquí tu JWT token (sin escribir 'Bearer', se agrega solo)"
    };
    c.AddSecurityDefinition("Bearer", securityScheme);
    c.AddSecurityRequirement(new OpenApiSecurityRequirement
    {
        {
            new OpenApiSecurityScheme
            {
                Reference = new OpenApiReference { Type = ReferenceType.SecurityScheme, Id = "Bearer" }
            },
            Array.Empty<string>()
        }
    });
});

// ════════════════════════════════════════════════════════════════
var app = builder.Build();

// ── 7. Sincronizar BD al iniciar ─────────────────────────────────
//    Si la tabla 'users' ya fue creada por init.sql (Docker), registramos
//    la migración como aplicada sin volver a ejecutarla.
using (var scope = app.Services.CreateScope())
{
    var logger = scope.ServiceProvider.GetRequiredService<ILogger<Program>>();
    try
    {
        var db = scope.ServiceProvider.GetRequiredService<AppDbContext>();

        using var conn = db.Database.GetDbConnection();
        conn.Open();
        using var cmd = conn.CreateCommand();

        // 1. ¿Ya existe la tabla 'users'? (creada por init.sql)
        cmd.CommandText = "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = 'users'";
        var tableExists = Convert.ToInt32(cmd.ExecuteScalar()) > 0;

        if (tableExists)
        {
            // 2. Asegurar que existe la tabla de historial de migraciones EF Core
            cmd.CommandText = """
                IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = '__EFMigrationsHistory')
                CREATE TABLE [__EFMigrationsHistory] (
                    [MigrationId]    nvarchar(150) NOT NULL,
                    [ProductVersion] nvarchar(32)  NOT NULL,
                    CONSTRAINT [PK___EFMigrationsHistory] PRIMARY KEY ([MigrationId])
                );
                """;
            cmd.ExecuteNonQuery();

            // 3. Registrar la migración inicial como ya aplicada (la tabla existe por init.sql)
            cmd.CommandText = """
                IF NOT EXISTS (SELECT 1 FROM [__EFMigrationsHistory] WHERE [MigrationId] = '20260416060414_Initial')
                INSERT INTO [__EFMigrationsHistory] ([MigrationId], [ProductVersion])
                VALUES ('20260416060414_Initial', '8.0.0');
                """;
            cmd.ExecuteNonQuery();

            logger.LogInformation("Tabla 'users' existente detectada — migración marcada como aplicada.");

            // 4. Aplicar cualquier migración futura que aún no esté en el historial
            db.Database.Migrate();
            logger.LogInformation("Migraciones pendientes aplicadas correctamente.");
        }
        else
        {
            // Primera vez: no hay tablas, EF Core las crea desde cero
            db.Database.Migrate();
            logger.LogInformation("Base de datos migrada desde cero correctamente.");
        }
    }
    catch (Exception ex)
    {
        logger.LogError(ex, "Error al sincronizar la base de datos al iniciar.");
        // No detenemos la app — puede funcionar si la BD ya está lista
    }
}

// ── 8. Middleware pipeline (el orden importa) ─────────────────────
app.UseSwagger();
app.UseSwaggerUI(c =>
{
    c.SwaggerEndpoint("/swagger/v1/swagger.json", "Auth API v1");
    c.RoutePrefix = string.Empty;  // Swagger abre directo en http://localhost:5000
});

app.UseCors("AllowAngular");

app.UseAuthentication();  // primero verifica el token
app.UseAuthorization();   // después verifica permisos

app.MapControllers();

app.Run();
