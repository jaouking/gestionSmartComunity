<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar la aplicación Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\Acta;
use Illuminate\Support\Facades\DB;

try {
    echo "Estado de la base de datos 'smart_comunity':\n";
    echo "==========================================\n\n";
    
    // Verificar usuarios
    $usuarios = User::count();
    echo "Usuarios: " . $usuarios . "\n";
    
    // Verificar apartamentos
    $apartamentos = Apartamento::count();
    echo "Apartamentos: " . $apartamentos . "\n";
    
    // Verificar recibos
    $recibos = DB::table('recibo_gasto_comuns')->count();
    echo "Recibos: " . $recibos . "\n";
    
    // Verificar pagos
    $pagos = Pago::count();
    echo "Pagos: " . $pagos . "\n";
    
    // Verificar actas
    $actas = Acta::count();
    echo "Actas: " . $actas . "\n";
    
    echo "\n==========================================\n";
    
    // Mostrar algunos usuarios si existen
    if ($usuarios > 0) {
        echo "\nUsuarios encontrados:\n";
        $users = User::all();
        foreach ($users as $user) {
            echo "- ID: {$user->id}, Email: {$user->email}, Nombre: {$user->name}\n";
        }
    }
    
    // Verificar conexión a la base de datos
    $dbName = DB::connection()->getDatabaseName();
    echo "\nConectado a la base de datos: {$dbName}\n";
    
} catch (Exception $e) {
    echo "Error al verificar la base de datos: " . $e->getMessage() . "\n";
}