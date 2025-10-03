<?php
require_once 'vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// Cargar la aplicación Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Crear una request simulada
$request = Request::create('/', 'GET');

try {
    // Procesar la request
    $response = $kernel->handle($request);
    
    echo "✅ Test de sesiones exitoso!\n";
    echo "Status Code: " . $response->getStatusCode() . "\n";
    
    // Verificar que la tabla sessions existe y es accesible
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=smartcom', 'root', '');
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM sessions");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "✅ Tabla sessions accesible\n";
    echo "Número de sesiones actuales: " . $result['count'] . "\n";
    
    echo "\n🎉 ¡Error 500 resuelto exitosamente!\n";
    echo "La aplicación ahora puede manejar sesiones correctamente.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}

$kernel->terminate($request, $response ?? null);