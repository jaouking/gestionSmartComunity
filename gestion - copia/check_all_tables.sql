-- Verificar el estado de todas las tablas
SELECT 'Verificando tabla: actas' as mensaje;
SELECT COUNT(*) as total_actas FROM actas;

SELECT 'Verificando tabla: apartamentos' as mensaje;
SELECT COUNT(*) as total_apartamentos FROM apartamentos;

SELECT 'Verificando tabla: egresos' as mensaje;
SELECT COUNT(*) as total_egresos FROM egresos;

SELECT 'Verificando tabla: inquilinos' as mensaje;
SELECT COUNT(*) as total_inquilinos FROM inquilinos;

SELECT 'Verificando tabla: inventarios' as mensaje;
SELECT COUNT(*) as total_inventarios FROM inventarios;

SELECT 'Verificando tabla: pagos' as mensaje;
SELECT COUNT(*) as total_pagos FROM pagos;

SELECT 'Verificando tabla: recibo_gasto_comuns' as mensaje;
SELECT COUNT(*) as total_recibos FROM recibo_gasto_comuns;

SELECT 'Verificando tabla: users' as mensaje;
SELECT COUNT(*) as total_users FROM users;

SELECT 'Verificando tabla: migrations' as mensaje;
SELECT COUNT(*) as total_migrations FROM migrations;