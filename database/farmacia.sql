-- Inventario de farmacia: base de datos, tablas y datos de ejemplo (ficticios).
-- Si la base ya existe, el script se detiene en CREATE DATABASE y no borra nada.
SET NAMES utf8mb4;

CREATE DATABASE farmacia_inventario CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE farmacia_inventario;

CREATE TABLE usuarios (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario    VARCHAR(50)  NOT NULL UNIQUE,
    nombre     VARCHAR(100) NOT NULL,
    clave_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Sesiones de las apps de escritorio y móvil. Se guarda el hash del token, no el token.
CREATE TABLE tokens_api (
    token_hash CHAR(64)     PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    expira_en  DATETIME     NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categorias (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE medicamentos (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre            VARCHAR(120)  NOT NULL,
    categoria_id      INT UNSIGNED  NOT NULL,
    lote              VARCHAR(40)   NOT NULL,
    fecha_vencimiento DATE          NOT NULL,
    precio            DECIMAL(10,2) NOT NULL,
    stock             INT           NOT NULL DEFAULT 0,
    stock_minimo      INT           NOT NULL DEFAULT 0,
    activo            TINYINT(1)    NOT NULL DEFAULT 1, -- 0 = eliminado (se conserva su historial)
    INDEX (nombre),
    FOREIGN KEY (categoria_id) REFERENCES categorias (id),
    CONSTRAINT chk_precio CHECK (precio >= 0),
    CONSTRAINT chk_stock CHECK (stock >= 0),
    CONSTRAINT chk_stock_minimo CHECK (stock_minimo >= 0)
) ENGINE=InnoDB;

CREATE TABLE movimientos (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medicamento_id   INT UNSIGNED NOT NULL,
    usuario_id       INT UNSIGNED NOT NULL,
    tipo             ENUM('entrada', 'salida') NOT NULL,
    cantidad         INT          NOT NULL,
    stock_resultante INT          NOT NULL,
    motivo           VARCHAR(150) NOT NULL DEFAULT '',
    fecha            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medicamento_id) REFERENCES medicamentos (id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
    CONSTRAINT chk_cantidad CHECK (cantidad > 0)
) ENGINE=InnoDB;

-- ---------- Datos de ejemplo ----------

-- Usuario de demostración: admin / Farmacia2026
INSERT INTO usuarios (usuario, nombre, clave_hash) VALUES
('admin', 'Administrador', '$2y$10$cV.p3SoUrmLzZz9PqY51NuVgyUzcF40e18horWqGei..ccKEdP62G');

INSERT INTO categorias (nombre) VALUES
('Analgésicos'), ('Antibióticos'), ('Antialérgicos'), ('Gastrointestinales'), ('Vitaminas'), ('Cuidado personal');

-- Las fechas son relativas a hoy para que el panel siempre tenga alertas que mostrar.
INSERT INTO medicamentos (nombre, categoria_id, lote, fecha_vencimiento, precio, stock, stock_minimo) VALUES
('Acetaminofén 500 mg x 20',   1, 'ACE-101', CURDATE() + INTERVAL 14 MONTH,  4500, 120, 30),
('Ibuprofeno 400 mg x 10',     1, 'IBU-204', CURDATE() + INTERVAL 20 DAY,    6200,  45, 20),
('Naproxeno 250 mg x 10',      1, 'NAP-118', CURDATE() + INTERVAL 9 MONTH,   7800,   8, 15),
('Amoxicilina 500 mg x 15',    2, 'AMX-330', CURDATE() + INTERVAL 8 MONTH,  14900,  25, 10),
('Azitromicina 500 mg x 3',    2, 'AZI-072', CURDATE() + INTERVAL 11 MONTH, 18500,   5, 10),
('Loratadina 10 mg x 10',      3, 'LOR-415', CURDATE() + INTERVAL 16 MONTH,  5300,  60, 15),
('Cetirizina 10 mg x 10',      3, 'CET-090', CURDATE() - INTERVAL 5 DAY,     5900,  12, 10),
('Omeprazol 20 mg x 14',       4, 'OME-256', CURDATE() + INTERVAL 10 MONTH,  9700,  40, 15),
('Suero oral 400 ml',          4, 'SUE-611', CURDATE() + INTERVAL 12 DAY,    7200,  18, 20),
('Vitamina C 500 mg x 30',     5, 'VIT-503', CURDATE() + INTERVAL 18 MONTH, 16800,  35, 10),
('Alcohol antiséptico 350 ml', 6, 'ALC-820', CURDATE() + INTERVAL 24 MONTH,  6900,  50, 12);

INSERT INTO movimientos (medicamento_id, usuario_id, tipo, cantidad, stock_resultante, motivo)
SELECT id, 1, 'entrada', stock, stock, 'Stock inicial' FROM medicamentos ORDER BY id;
