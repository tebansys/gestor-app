using System.ComponentModel.DataAnnotations;

namespace AuthService.DTOs;

/// <summary>
/// Datos que el frontend envía cuando un usuario hace login.
/// </summary>
public class LoginDto
{
    [Required(ErrorMessage = "El email es obligatorio")]
    [EmailAddress]
    public string Email { get; set; } = string.Empty;

    [Required(ErrorMessage = "La contraseña es obligatoria")]
    public string Password { get; set; } = string.Empty;
}
