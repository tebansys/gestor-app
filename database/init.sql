-- ============================================================
--  GESTOR APP — Script de inicialización de base de datos
--  Ejecuta esto en SSMS después de levantar el contenedor
--  SQL Server: localhost,1433  |  User: sa  |  Pass: GestorPass2024!
-- ============================================================

-- ── 1. Crear la base de datos ──────────────────────────────
IF NOT EXISTS (SELECT name FROM sys.databases WHERE name = 'GestorDB')
BEGIN
    CREATE DATABASE GestorDB;
    PRINT 'Base de datos GestorDB creada OK';
END
GO

USE GestorDB;
GO

-- ── 2. Tabla USERS (la usa el microservicio .NET de Auth) ──
IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'users')
BEGIN
    CREATE TABLE users (
        id           INT IDENTITY(1,1) PRIMARY KEY,
        name         NVARCHAR(100)  NOT NULL,
        email        NVARCHAR(150)  NOT NULL UNIQUE,
        password_hash NVARCHAR(255) NOT NULL,       -- bcrypt hash, nunca texto plano
        is_active    BIT            NOT NULL DEFAULT 1,
        created_at   DATETIME2      NOT NULL DEFAULT GETDATE(),
        updated_at   DATETIME2      NOT NULL DEFAULT GETDATE()
    );
    PRINT 'Tabla users creada OK';
END
GO

-- ── 3. Tabla CLIENTS (la usa el microservicio PHP de Laravel) ──
IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'clients')
BEGIN
    CREATE TABLE clients (
        id         INT IDENTITY(1,1) PRIMARY KEY,
        name       NVARCHAR(100)  NOT NULL,
        email      NVARCHAR(150)  NOT NULL UNIQUE,
        phone      NVARCHAR(20)   NULL,
        address    NVARCHAR(255)  NULL,
        is_active  BIT            NOT NULL DEFAULT 1,    -- 1=activo, 0=inactivo
        created_at DATETIME2      NOT NULL DEFAULT GETDATE(),
        updated_at DATETIME2      NOT NULL DEFAULT GETDATE()
    );
    PRINT 'Tabla clients creada OK';
END
GO

-- ── 4. Tabla ORDERS (pedidos asociados a clientes) ──────────
IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'orders')
BEGIN
    CREATE TABLE orders (
        id          INT IDENTITY(1,1) PRIMARY KEY,
        client_id   INT            NOT NULL,           -- FK → clients.id
        title       NVARCHAR(150)  NOT NULL,           -- nombre del pedido
        description NVARCHAR(500)  NULL,
        status      NVARCHAR(20)   NOT NULL DEFAULT 'pending',
        -- status puede ser: 'pending' | 'completed' | 'cancelled'
        total       DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
        order_date  DATETIME2      NOT NULL DEFAULT GETDATE(),
        created_at  DATETIME2      NOT NULL DEFAULT GETDATE(),
        updated_at  DATETIME2      NOT NULL DEFAULT GETDATE(),

        CONSTRAINT FK_orders_clients
            FOREIGN KEY (client_id) REFERENCES clients(id)
            ON DELETE CASCADE,   -- si eliminas un cliente, se van sus pedidos

        CONSTRAINT CHK_orders_status
            CHECK (status IN ('pending', 'completed', 'cancelled'))
    );
    PRINT 'Tabla orders creada OK';
END
GO

-- ── 5. Índices para mejorar performance en búsquedas ────────
IF NOT EXISTS (SELECT * FROM sys.indexes WHERE name = 'IX_orders_client_id')
    CREATE INDEX IX_orders_client_id ON orders(client_id);

IF NOT EXISTS (SELECT * FROM sys.indexes WHERE name = 'IX_orders_status')
    CREATE INDEX IX_orders_status ON orders(status);

IF NOT EXISTS (SELECT * FROM sys.indexes WHERE name = 'IX_orders_order_date')
    CREATE INDEX IX_orders_order_date ON orders(order_date);
GO

-- ── 6. Datos de prueba (seed) ────────────────────────────────
-- Usuario admin (password: Admin1234! → hash bcrypt)
IF NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@gestor.com')
BEGIN
    INSERT INTO users (name, email, password_hash)
    VALUES (
        'Admin Gestor',
        'admin@gestor.com',
        '$2a$11$rBnTBbMBXE5A2VGp.Z0D7OgMLdaHsJoUkDTbQ1LNcVZiKuEt.hWHO'
        -- contraseña en texto plano: Admin1234!
        -- el microservicio .NET generará este hash al registrar usuarios reales
    );
    PRINT 'Usuario admin de prueba insertado OK';
END
GO

-- Clientes de prueba
IF NOT EXISTS (SELECT 1 FROM clients WHERE email = 'juan@ejemplo.com')
BEGIN
    INSERT INTO clients (name, email, phone, address) VALUES
        ('Juan Pérez',    'juan@ejemplo.com',   '0991234567', 'Guayaquil, Ecuador'),
        ('María López',   'maria@ejemplo.com',  '0987654321', 'Quito, Ecuador'),
        ('Carlos Ruiz',   'carlos@ejemplo.com', '0976543210', 'Cuenca, Ecuador');
    PRINT 'Clientes de prueba insertados OK';
END
GO

-- Pedidos de prueba
IF NOT EXISTS (SELECT 1 FROM orders WHERE title = 'Pedido inicial de prueba')
BEGIN
    INSERT INTO orders (client_id, title, description, status, total) VALUES
        (1, 'Pedido inicial de prueba',   'Descripción del primer pedido',  'pending',   150.00),
        (1, 'Segunda compra Juan',        'Pedido completado de ejemplo',   'completed', 320.50),
        (2, 'Pedido de María',            'En proceso de entrega',          'pending',    89.99),
        (3, 'Pedido cancelado Carlos',    'El cliente canceló',             'cancelled',  45.00);
    PRINT 'Pedidos de prueba insertados OK';
END
GO

-- ── 7. Vista útil para el Dashboard ─────────────────────────
IF NOT EXISTS (SELECT * FROM sys.views WHERE name = 'vw_dashboard_stats')
BEGIN
    EXEC('
    CREATE VIEW vw_dashboard_stats AS
    SELECT
        (SELECT COUNT(*) FROM orders)                              AS total_orders,
        (SELECT COUNT(*) FROM orders WHERE status = ''completed'') AS completed_orders,
        (SELECT COUNT(*) FROM orders WHERE status = ''pending'')   AS pending_orders,
        (SELECT COUNT(*) FROM orders WHERE status = ''cancelled'') AS cancelled_orders,
        (SELECT COUNT(*) FROM clients WHERE is_active = 1)        AS active_clients
    ');
    PRINT 'Vista vw_dashboard_stats creada OK';
END
GO

PRINT '============================================';
PRINT 'GestorDB inicializada correctamente!';
PRINT '============================================';
