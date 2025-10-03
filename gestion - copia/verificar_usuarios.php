<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "=== VERIFICACIÓN DE USUARIOS ===\n\n";

try {
    // Obtener todos los usuarios
    $users = User::all();
    
    echo "Total de usuarios en la base de datos: " . $users->count() . "\n\n";
    
    if ($users->count() > 0) {
        echo "Usuarios encontrados:\n";
        foreach ($users as $user) {
            echo "ID: {$user->id}\n";
            echo "Nombre: {$user->name}\n";
            echo "Email: {$user->email}\n";
            echo "Role: {$user->role}\n";
            echo "Status: " . ($user->status ? 'Activo' : 'Inactivo') . "\n";
            echo "Password hash: " . substr($user->password, 0, 30) . "...\n";
            echo "Created: {$user->created_at}\n";
            echo "---\n";
        }
        
        // Verificar específicamente el usuario admin@sc.com
        echo "\n=== VERIFICACIÓN ESPECÍFICA admin@sc.com ===\n";
        $adminUser = User::where('email', 'admin@sc.com')->first();
        
        if ($adminUser) {
            echo "✓ Usuario admin@sc.com encontrado\n";
            echo "Password hash: {$adminUser->password}\n";
            
            // Probar diferentes contraseñas comunes
            $passwords = ['admin', 'password', '123456', 'admin123', 'sc123'];
            
            echo "\nProbando contraseñas comunes:\n";
            foreach ($passwords as $pwd) {
                $check = Hash::check($pwd, $adminUser->password);
                echo "Password '{$pwd}': " . ($check ? '✓ CORRECTO' : '✗ Incorrecto') . "\n";
            }
        } else {
            echo "✗ Usuario admin@sc.com NO encontrado\n";
        }
        
    } else {
        echo "No hay usuarios en la base de datos.\n";
        echo "Ejecuta: php artisan migrate:fresh --seed\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . "\n";
    echo "Línea: " . $e->getLine() . "\n";
}

echo "\n=== FIN VERIFICACIÓN ===\n";
?>