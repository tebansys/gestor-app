namespace AuthService.Models;

/// <summary>
/// Representa un usuario registrado en el sistema.
/// Esta clase es el "molde" de la tabla 'users' en SQL Server.
/// </summary>
public class User
{
    public int      Id           { get; set; }
    public string   Name         { get; set; } = string.Empty;
    public string   Email        { get; set; } = string.Empty;
    public string   PasswordHash { get; set; } = string.Empty;  // NUNCA guardamos la password en texto plano
    public bool     IsActive     { get; set; } = true;
    public DateTime CreatedAt    { get; set; } = DateTime.UtcNow;
    public DateTime UpdatedAt    { get; set; } = DateTime.UtcNow;
}
