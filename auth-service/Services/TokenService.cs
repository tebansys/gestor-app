using System.IdentityModel.Tokens.Jwt;
using System.Security.Claims;
using System.Text;
using Microsoft.IdentityModel.Tokens;
using AuthService.Models;

namespace AuthService.Services;

/// <summary>
/// TokenService = la "fábrica de llaves" JWT.
/// Recibe un usuario y devuelve un token firmado que dura N horas.
///
/// ¿Cómo funciona un JWT?
///   Header.Payload.Firma
///   - Header:  algoritmo usado (HS256)
///   - Payload: datos del usuario (id, email, nombre) → se pueden leer sin clave
///   - Firma:   hash del header+payload con el JWT_SECRET → garantiza que nadie lo modificó
/// </summary>
public class TokenService
{
    private readonly IConfiguration _config;

    public TokenService(IConfiguration config)
    {
        _config = config;
    }

    public string GenerateToken(User user)
    {
        // La clave secreta con la que firmamos el token
        var key   = new SymmetricSecurityKey(Encoding.UTF8.GetBytes(_config["Jwt:Key"]!));
        var creds = new SigningCredentials(key, SecurityAlgorithms.HmacSha256);

        // Claims = datos que van dentro del token (el "payload")
        var claims = new[]
        {
            new Claim(JwtRegisteredClaimNames.Sub,   user.Id.ToString()),
            new Claim(JwtRegisteredClaimNames.Email, user.Email),
            new Claim(JwtRegisteredClaimNames.Name,  user.Name),
            new Claim(JwtRegisteredClaimNames.Jti,   Guid.NewGuid().ToString()), // id único del token
        };

        var expiresInHours = int.Parse(_config["Jwt:ExpiresInHours"] ?? "8");

        var token = new JwtSecurityToken(
            issuer:             _config["Jwt:Issuer"],
            audience:           _config["Jwt:Audience"],
            claims:             claims,
            expires:            DateTime.UtcNow.AddHours(expiresInHours),
            signingCredentials: creds
        );

        return new JwtSecurityTokenHandler().WriteToken(token);
    }
}
