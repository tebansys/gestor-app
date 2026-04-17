namespace AuthService.DTOs;

/// <summary>
/// Lo que el backend devuelve después de un login exitoso.
/// El frontend guarda el Token en localStorage y lo manda en cada request.
/// </summary>
public class AuthResponseDto
{
    public string   Token     { get; set; } = string.Empty;  // el JWT
    public string   Name      { get; set; } = string.Empty;
    public string   Email     { get; set; } = string.Empty;
    public DateTime ExpiresAt { get; set; }                  // cuándo vence el token
}
