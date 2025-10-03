<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "=== CREACIÓN DE USUARIO ADMIN ===\n\n";

try {
    // Verificar si ya existe el usuario admin@sc.com
    $existingAdmin = User::where('email', 'admin@sc.com')->first();
    
    if ($existingAdmin) {
        echo "El usuario admin@sc.com ya existe.\n";
        echo "ID: {$existingAdmin->id}\n";
        echo "Nombre: {$existingAdmin->name}\n";
        echo "Email: {$existingAdmin->email}\n";
        echo "Role: {$existingAdmin->role}\n";
    } else {
        // Crear el usuario admin@sc.com
        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'admin@sc.com',
            'password' => Hash::make('admin123'), // Contraseña: admin123
            'role' => 'admin',
            'status' => true,
        ]);
        
        echo "✓ Usuario admin@sc.com creado exitosamente!\n";
        echo "ID: {$admin->id}\n";
        echo "Nombre: {$admin->name}\n";
        echo "Email: {$admin->email}\n";
        echo "Role: {$admin->role}\n";
        echo "Contraseña: admin123\n";
    }
    
    echo "\n=== VERIFICACIÓN DE CREDENCIALES ===\n";
    
    // Verificar que las credenciales funcionen
    $user = User::where('email', 'admin@sc.com')->first();
    if ($user && Hash::check('admin123', $user->password)) {
        echo "✓ Las credenciales admin@sc.com / admin123 son correctas\n";
    } else {
        echo "✗ Error en las credenciales\n";
    }
    
    echo "\n=== TODOS LOS USUARIOS ===\n";
    $allUsers = User::all();
    foreach ($allUsers as $user) {
        echo "- {$user->email} ({$user->role})\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . "\n";
    echo "Línea: " . $e->getLine() . "\n";
}

echo "\n=== FIN ===\n";
?>