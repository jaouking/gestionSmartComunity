CREATE TABLE `apartamentos` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `numero` varchar(255) NOT NULL,
  `piso` int(11) DEFAULT NULL,
  `torre` varchar(255) DEFAULT NULL,
  `propietario` varchar(255) NOT NULL,
  `telefono` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `area_m2` decimal(8,2) DEFAULT NULL,
  `tipo` enum('apartamento','local','parqueadero','deposito','estudio') DEFAULT 'apartamento',
  `estado` enum('ocupado','desocupado','en_arriendo') NOT NULL DEFAULT 'ocupado',
  `estatus_financiero` enum('solvente','deudor','moroso') DEFAULT 'solvente',
  `fecha_cambio_estatus` date DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;