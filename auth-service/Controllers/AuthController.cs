using System.Security.Claims;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using AuthService.Data;
using AuthService.DTOs;
using AuthService.Models;
using AuthService.Services;

namespace AuthService.Controllers;

/// <summary>
/// AuthController expone 3 endpoints:
///   POST /api/auth/register  → crear cuenta nueva
///   POST /api/auth/login     → obtener token JWT
///   GET  /api/auth/me        → datos del usuario actual (requiere token)
/// </summary>
[ApiController]
[Route("api/auth")]
public class AuthController : ControllerBase
{
    private readonly AppDbContext _db;
    private readonly TokenService _tokenService;
    private readonly ILogger<AuthController> _logger;

    public AuthController(AppDbContext db, TokenService tokenService, ILogger<AuthController> logger)
    {
        _db           = db;
        _tokenService = tokenService;
        _logger       = logger;
    }

    // ── POST /api/auth/register ───────────────────────────────────────
    /// <summary>Registra un nuevo usuario en el sistema.</summary>
    [HttpPost("register")]
    public async Task<IActionResult> Register([FromBody] RegisterDto dto)
    {
        // Verificar si el email ya existe
        var exists = await _db.Users.AnyAsync(u => u.Email == dto.Email.ToLower());
        if (exists)
            return BadRequest(new { message = "Ya existe una cuenta con ese email." });

        // Crear el usuario con la contraseña hasheada (nunca en texto plano)
        var user = new User
        {
            Name         = dto.Name.Trim(),
            Email        = dto.Email.ToLower().Trim(),
            PasswordHash = BCrypt.Net.BCrypt.HashPassword(dto.Password)
        };

        _db.Users.Add(user);
        await _db.SaveChangesAsync();

        _logger.LogInformation("Nuevo usuario registrado: {Email}", user.Email);

        return CreatedAtAction(nameof(Me), new { message = "Usuario registrado exitosamente." });
    }

    // ── POST /api/auth/login ──────────────────────────────────────────
    /// <summary>Autentica un usuario y devuelve un token JWT.</summary>
    [HttpPost("login")]
    public async Task<IActionResult> Login([FromBody] LoginDto dto)
    {
        // Buscar el usuario por email
        var user = await _db.Users
            .FirstOrDefaultAsync(u => u.Email == dto.Email.ToLower());

        // Verificar que existe Y que la contraseña es correcta
        // (ambas verificaciones juntas evitan timing attacks)
        if (user == null || !BCrypt.Net.BCrypt.Verify(dto.Password, user.PasswordHash))
            return Unauthorized(new { message = "Email o contraseña incorrectos." });

        if (!user.IsActive)
            return Unauthorized(new { message = "Tu cuenta está desactivada." });

        // Generar y devolver el token JWT
        var token     = _tokenService.GenerateToken(user);
        var expiresAt = DateTime.UtcNow.AddHours(8);

        _logger.LogInformation("Login exitoso: {Email}", user.Email);

        return Ok(new AuthResponseDto
        {
            Token     = token,
            Name      = user.Name,
            Email     = user.Email,
            ExpiresAt = expiresAt
        });
    }

    // ── GET /api/auth/me ──────────────────────────────────────────────
    /// <summary>
    /// Devuelve los datos del usuario autenticado.
    /// [Authorize] significa que REQUIERE token JWT válido en el header:
    ///   Authorization: Bearer {token}
    /// </summary>
    [HttpGet("me")]
    [Authorize]
    public async Task<IActionResult> Me()
    {
        // Extraer el ID del usuario desde el token (ya validado por el middleware)
        var userIdStr = User.FindFirstValue(ClaimTypes.NameIdentifier)
                     ?? User.FindFirstValue("sub");

        if (!int.TryParse(userIdStr, out var userId))
            return Unauthorized();

        var user = await _db.Users.FindAsync(userId);
        if (user == null) return NotFound();

        return Ok(new
        {
            user.Id,
            user.Name,
            user.Email,
            user.IsActive,
            user.CreatedAt
        });
    }
}
