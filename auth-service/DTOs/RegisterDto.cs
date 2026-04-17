using System.ComponentModel.DataAnnotations;

namespace AuthService.DTOs;

/// <summary>
/// Datos que el frontend envía cuando un usuario se quiere registrar.
/// DTO = Data Transfer Object → solo transporta datos, no tiene lógica.
/// </summary>
public class RegisterDto
{
    [Required(ErrorMessage = "El nombre es obligatorio")]
    [MaxLength(100)]
    public string Name { get; set; } = string.Empty;

    [Required(ErrorMessage = "El email es obligatorio")]
    [EmailAddress(ErrorMessage = "Formato de email inválido")]
    public string Email { get; set; } = string.Empty;

    [Required(ErrorMessage = "La contraseña es obligatoria")]
    [MinLength(8, ErrorMessage = "La contraseña debe tener mínimo 8 caracteres")]
    public string Password { get; set; } = string.Empty;
}
