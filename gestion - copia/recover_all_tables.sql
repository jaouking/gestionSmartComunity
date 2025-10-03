-- Script para recuperar todas las tablas restantes

-- 1. Tabla egresos
DROP TABLE IF EXISTS egresos;
CREATE TABLE egresos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nro_factura VARCHAR(255) NOT NULL,
    fecha DATE NOT NULL,
    comprobante VARCHAR(255) DEFAULT NULL,
    monto DECIMAL(10,2) NOT NULL,
    descripcion TEXT DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla inquilinos
DROP TABLE IF EXISTS inquilinos;
CREATE TABLE inquilinos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre_inquilino VARCHAR(255) NOT NULL,
    nro_apartamento VARCHAR(255) NOT NULL,
    monto_deuda DECIMAL(10,2) NOT NULL,
    fecha_deuda DATE NOT NULL,
    monto_ultimo_pago DECIMAL(10,2) DEFAULT NULL,
    fecha_ultimo_pago DATE DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabla inventarios
DROP TABLE IF EXISTS inventarios;
CREATE TABLE inventarios (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    descripcion TEXT DEFAULT NULL,
    cantidad INT NOT NULL DEFAULT 0,
    precio_unitario DECIMAL(10,2) DEFAULT NULL,
    categoria VARCHAR(255) DEFAULT NULL,
    ubicacion VARCHAR(255) DEFAULT NULL,
    estado ENUM('disponible','en_uso','danado','perdido') DEFAULT 'disponible',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabla pagos
DROP TABLE IF EXISTS pagos;
CREATE TABLE pagos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    apartamento_id BIGINT UNSIGNED NOT NULL,
    recibo_gasto_comun_id BIGINT UNSIGNED DEFAULT NULL,
    monto_pagado DECIMAL(10,2) NOT NULL,
    fecha_pago DATE DEFAULT NULL,
    metodo_pago VARCHAR(255) DEFAULT NULL,
    numero_comprobante VARCHAR(255) DEFAULT NULL,
    observaciones TEXT DEFAULT NULL,
    estado ENUM('confirmado','pendiente_confirmacion','rechazado') DEFAULT 'confirmado',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabla recibo_gasto_comuns
DROP TABLE IF EXISTS recibo_gasto_comuns;
CREATE TABLE recibo_gasto_comuns (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    numero_recibo VARCHAR(255) NOT NULL,
    apartamento_id BIGINT UNSIGNED NOT NULL,
    periodo_mes INT NOT NULL,
    periodo_ano INT NOT NULL,
    monto_total DECIMAL(10,2) NOT NULL,
    fecha_emision DATE NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    estado ENUM('pendiente','pagado','vencido') DEFAULT 'pendiente',
    observaciones TEXT DEFAULT NULL,
    archivo_adjunto VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;