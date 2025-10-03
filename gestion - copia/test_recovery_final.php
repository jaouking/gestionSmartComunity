<?php
require_once 'vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as Capsule;

// Configurar la conexión a la base de datos
$capsule = new Capsule;
$capsule->addConnection([
    'driver' => 'mysql',
    'host' => 'localhost',
    'database' => 'smart_comunity',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
]);

$capsule->setAsGlobal();
$capsule->bootEloquent();

echo "=== VERIFICACIÓN FINAL DE RECUPERACIÓN DE DATOS ===\n\n";

try {
    // Verificar usuarios
    $users = Capsule::table('users')->count();
    echo "✓ Usuarios: $users registros\n";
    
    // Verificar apartamentos
    $apartamentos = Capsule::table('apartamentos')->count();
    echo "✓ Apartamentos: $apartamentos registros\n";
    
    // Verificar pagos
    $pagos = Capsule::table('pagos')->count();
    echo "✓ Pagos: $pagos registros\n";
    
    // Verificar inventarios
    $inventarios = Capsule::table('inventarios')->count();
    echo "✓ Inventarios: $inventarios registros\n";
    
    // Verificar egresos
    $egresos = Capsule::table('egresos')->count();
    echo "✓ Egresos: $egresos registros\n";
    
    // Verificar inquilinos
    $inquilinos = Capsule::table('inquilinos')->count();
    echo "✓ Inquilinos: $inquilinos registros\n";
    
    // Verificar recibo_gasto_comuns
    $recibos = Capsule::table('recibo_gasto_comuns')->count();
    echo "✓ Recibo Gasto Comuns: $recibos registros\n";
    
    echo "\n=== PRUEBA DE CONSULTAS ESPECÍFICAS ===\n\n";
    
    // Mostrar algunos datos de ejemplo
    $user = Capsule::table('users')->first();
    if ($user) {
        echo "Usuario admin: {$user->name} ({$user->email})\n";
    }
    
    $apartamento = Capsule::table('apartamentos')->first();
    if ($apartamento) {
        echo "Primer apartamento: {$apartamento->numero} - Propietario: {$apartamento->propietario}\n";
    }
    
    $pago = Capsule::table('pagos')->first();
    if ($pago) {
        echo "Primer pago: Apartamento ID {$pago->apartamento_id} - Monto: {$pago->monto_pagado}\n";
    }
    
    echo "\n✅ RECUPERACIÓN COMPLETADA EXITOSAMENTE\n";
    echo "📊 Total de registros recuperados: " . ($users + $apartamentos + $pagos + $inventarios + $egresos + $inquilinos + $recibos) . "\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}