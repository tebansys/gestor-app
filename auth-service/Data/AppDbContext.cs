using Microsoft.EntityFrameworkCore;
using AuthService.Models;

namespace AuthService.Data;

/// <summary>
/// AppDbContext es el "puente" entre .NET y SQL Server.
/// Entity Framework lo usa para traducir objetos C# a consultas SQL automáticamente.
/// </summary>
public class AppDbContext : DbContext
{
    public AppDbContext(DbContextOptions<AppDbContext> options) : base(options) { }

    // Esta propiedad representa la tabla 'users' en la base de datos
    public DbSet<User> Users { get; set; }

    protected override void OnModelCreating(ModelBuilder modelBuilder)
    {
        modelBuilder.Entity<User>(entity =>
        {
            entity.ToTable("users");
            entity.HasKey(u => u.Id);

            // ── Mapeo explícito PascalCase (C#) → snake_case (SQL Server) ──
            // Sin esto EF busca columnas "Id", "PasswordHash", "IsActive", etc.
            // pero en la tabla existen como "id", "password_hash", "is_active"
            entity.Property(u => u.Id)
                  .HasColumnName("id")
                  .UseIdentityColumn();

            entity.Property(u => u.Name)
                  .HasColumnName("name")
                  .HasMaxLength(100)
                  .IsRequired();

            entity.Property(u => u.Email)
                  .HasColumnName("email")
                  .HasMaxLength(150)
                  .IsRequired();

            entity.HasIndex(u => u.Email).IsUnique();

            entity.Property(u => u.PasswordHash)
                  .HasColumnName("password_hash")
                  .HasMaxLength(255)
                  .IsRequired();

            entity.Property(u => u.IsActive)
                  .HasColumnName("is_active")
                  .HasDefaultValue(true);

            entity.Property(u => u.CreatedAt)
                  .HasColumnName("created_at")
                  .HasDefaultValueSql("GETDATE()");

            entity.Property(u => u.UpdatedAt)
                  .HasColumnName("updated_at")
                  .HasDefaultValueSql("GETDATE()");
        });
    }
}
