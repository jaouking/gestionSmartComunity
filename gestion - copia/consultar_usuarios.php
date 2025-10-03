<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar la aplicación Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

try {
    echo "Usuarios en la base de datos:\n";
    echo "============================\n";
    
    $usuarios = User::all();
    
    if ($usuarios->count() > 0) {
        foreach ($usuarios as $usuario) {
            echo "ID: " . $usuario->id . "\n";
            echo "Nombre: " . $usuario->name . "\n";
            echo "Email: " . $usuario->email . "\n";
            echo "Creado: " . $usuario->created_at . "\n";
            echo "----------------------------\n";
        }
        echo "\nTotal de usuarios: " . $usuarios->count() . "\n";
    } else {
        echo "No hay usuarios en la base de datos.\n";
    }
    
} catch (Exception $e) {
    echo "Error al consultar usuarios: " . $e->getMessage() . "\n";
}