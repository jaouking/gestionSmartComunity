CREATE TABLE `recibo_gasto_comuns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `numero_recibo` varchar(255) NOT NULL,
  `periodo` varchar(255) NOT NULL,
  `fecha_emision` date NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `valor_administracion` decimal(10,2) NOT NULL,
  `valor_aseo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_vigilancia` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_mantenimiento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `otros_conceptos` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_recibo` decimal(10,2) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('activo','vencido','anulado') NOT NULL DEFAULT 'activo',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `recibo_gasto_comuns`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `recibo_gasto_comuns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;