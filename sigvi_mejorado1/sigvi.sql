-- 1. Creación de la base de datos y configuración de caracteres
CREATE DATABASE IF NOT EXISTS sigvi01 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sigvi01;

-- 2. Desactivar restricciones de llaves foráneas para permitir limpieza limpia
SET FOREIGN_KEY_CHECKS = 0;

-- 3. Eliminación de tablas si existen (para una instalación limpia)
DROP TABLE IF EXISTS garantias, anulaciones, detalle_ventas, ventas, detalle_compras, 
                     compras, productos, clientes, proveedores, marcas, categorias, 
                     series, empresa, users;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- ESTRUCTURA DE TABLAS
-- ============================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE empresa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ruc VARCHAR(11) UNIQUE NOT NULL,
    razon_social VARCHAR(150) NOT NULL,
    direccion VARCHAR(200) NOT NULL,
    distrito VARCHAR(100) NOT NULL,
    ciudad VARCHAR(100) DEFAULT 'Trujillo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE series (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_comprobante ENUM('Boleta','Factura') NOT NULL,
    serie VARCHAR(4) NOT NULL,
    ultimo_correlativo INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE marcas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_documento ENUM('DNI','RUC','VARIOS') DEFAULT 'VARIOS',
    numero_documento VARCHAR(15) UNIQUE,
    nombre_razon_social VARCHAR(150),
    direccion VARCHAR(200),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE proveedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ruc VARCHAR(11) UNIQUE NOT NULL,
    nombre_comercial VARCHAR(150) NOT NULL,
    contacto_nombre VARCHAR(100),
    telefono VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) UNIQUE NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    categoria_id INT NOT NULL,
    marca_id INT NOT NULL,
    precio_venta DECIMAL(10,2) UNSIGNED NOT NULL,
    stock INT UNSIGNED DEFAULT 0,
    meses_garantia INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    FOREIGN KEY (marca_id) REFERENCES marcas(id)
);

CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    user_id INT NOT NULL,
    tipo_comprobante ENUM('Boleta','Factura') NOT NULL,
    serie VARCHAR(4) NOT NULL,
    correlativo INT NOT NULL,
    subtotal DECIMAL(10,2) UNSIGNED NOT NULL,
    igv DECIMAL(10,2) UNSIGNED NOT NULL,
    total DECIMAL(10,2) UNSIGNED NOT NULL,
    total_letras VARCHAR(255),
    forma_pago VARCHAR(50),
    estado ENUM('Completada','Anulada') DEFAULT 'Completada',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE detalle_ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    precio_unitario DECIMAL(10,2) UNSIGNED NOT NULL,
    subtotal DECIMAL(10,2) UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venta_id) REFERENCES ventas(id),
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

CREATE TABLE compras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proveedor_id INT NOT NULL,
    comprobante_numero VARCHAR(50) NOT NULL,
    total DECIMAL(10,2) UNSIGNED NOT NULL,
    fecha_compra DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (proveedor_id) REFERENCES proveedores(id)
);

CREATE TABLE detalle_compras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    compra_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    precio_compra DECIMAL(10,2) UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (compra_id) REFERENCES compras(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

CREATE TABLE anulaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    user_id INT NOT NULL,
    motivo TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venta_id) REFERENCES ventas(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE garantias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    producto_id INT NOT NULL,
    fecha_limite DATE NOT NULL,
    estado VARCHAR(20) DEFAULT 'Vigente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venta_id) REFERENCES ventas(id),
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- ============================================
-- DATOS DE PRUEBA (INSTALL D - 15 PRODUCTOS)
-- ============================================

-- Usuarios (password: admin123)
INSERT INTO users (name, email, password) VALUES
('Administrador', 'admin@sigvi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Juan Vendedor', 'juan@sigvi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Empresa Install D
INSERT INTO empresa (ruc, razon_social, direccion, distrito, ciudad) VALUES
('20784512369', 'INSTALL D S.A.C.', 'Av. Mansiche 458', 'Trujillo', 'Trujillo');

-- Series para comprobantes
INSERT INTO series (tipo_comprobante, serie, ultimo_correlativo) VALUES
('Boleta', 'B001', 0),
('Factura', 'F001', 0);

-- Categorías Actualizadas
INSERT INTO categorias (id, nombre) VALUES
(1, 'Frenos'), (2, 'Suspensión'), (3, 'Eléctrico'), (4, 'Transmisión'), 
(5, 'Accesorios'), (6, 'Iluminación'), (7, 'Filtros'), (8, 'Neumáticos');

-- Marcas Reconocidas
INSERT INTO marcas (id, nombre) VALUES
(1, 'Toyota'), (2, 'Nissan'), (3, 'Hyundai'), (4, 'Kia'), (5, 'Chevrolet'), 
(6, 'Volkswagen'), (7, 'Mitsubishi'), (8, 'Ford'), (9, 'Bosch'), (10, 'Michelin');

-- Clientes
INSERT INTO clientes (tipo_documento, numero_documento, nombre_razon_social, direccion) VALUES
('DNI', '45678901', 'Carlos Mendoza López', 'Jr. Bolívar 456, Trujillo'),
('VARIOS', NULL, 'Cliente General', NULL);

-- Proveedores
INSERT INTO proveedores (ruc, nombre_comercial, contacto_nombre, telefono) VALUES
('20556677889', 'Importaciones Automotrices S.A.', 'Ricardo Pérez', '044-556677');

-- Inventario Seleccionado (15 Productos)
INSERT INTO productos (codigo, nombre, categoria_id, marca_id, precio_venta, stock, meses_garantia) VALUES
-- FRENOS
('FRE-001', 'Pastillas de Freno Cerámicas Delanteras', 1, 9, 125.00, 30, 6),
('FRE-002', 'Líquido de Frenos DOT 4 (500ml)', 1, 9, 35.00, 50, 0),
-- SUSPENSIÓN
('SUS-001', 'Amortiguador Delantero Reforzado', 2, 1, 285.00, 12, 12),
('SUS-002', 'Trapecio Inferior Derecho', 2, 4, 190.00, 8, 12),
-- ELÉCTRICO
('ELE-001', 'Batería de Alto Rendimiento 12V 13 Placas', 3, 3, 360.00, 15, 12),
('ELE-002', 'Bujía de Iridium G-Power', 3, 9, 42.00, 100, 6),
-- TRANSMISIÓN
('TRA-001', 'Kit de Embrague Completo (Disco y Plato)', 4, 3, 620.00, 5, 12),
('TRA-002', 'Aceite de Transmisión ATF 1L', 4, 1, 45.00, 40, 0),
-- ACCESORIOS
('ACC-001', 'Juego de Limpiaparabrisas Aerotwin', 5, 9, 75.00, 25, 0),
-- ILUMINACIÓN
('ILU-001', 'Foco H4 12V 60/55W VisionPlus', 6, 9, 22.00, 80, 3),
('ILU-002', 'Faro Posterior Derecho (Original)', 6, 2, 310.00, 4, 12),
-- FILTROS
('FIL-001', 'Filtro de Aceite Sellado Premium', 7, 2, 28.00, 60, 0),
('FIL-002', 'Filtro de Aire de Motor', 7, 1, 48.00, 35, 0),
-- NEUMÁTICOS
('NEU-001', 'Llanta Primacy 4 205/55R16', 8, 10, 480.00, 20, 24),
('NEU-002', 'Llanta Energy XM2 185/65R15', 8, 10, 395.00, 16, 24);