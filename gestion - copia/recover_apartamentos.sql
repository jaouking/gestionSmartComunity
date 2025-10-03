-- Eliminar tabla corrupta completamente
DROP TABLE IF EXISTS apartamentos;

-- Recrear tabla apartamentos con estructura completa (sin índices únicos inicialmente)
CREATE TABLE apartamentos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    numero VARCHAR(255) NOT NULL,
    piso INT DEFAULT NULL,
    torre VARCHAR(255) DEFAULT NULL,
    propietario VARCHAR(255) NOT NULL,
    telefono VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    area_m2 DECIMAL(8,2) DEFAULT NULL,
    tipo ENUM('apartamento','local','parqueadero','deposito','estudio') DEFAULT 'apartamento',
    estado ENUM('ocupado','desocupado','en_arriendo') NOT NULL DEFAULT 'ocupado',
    estatus_financiero ENUM('solvente','deudor','moroso') DEFAULT 'solvente',
    fecha_cambio_estatus DATE DEFAULT NULL,
    observaciones TEXT DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descartar el tablespace para preparar la importación
ALTER TABLE apartamentos DISCARD TABLESPACE;