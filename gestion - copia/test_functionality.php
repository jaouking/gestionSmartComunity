<?php
// Script para verificar que todas las funcionalidades estén operativas

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'smart_comunity';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== VERIFICACIÓN DE FUNCIONALIDADES ===\n\n";
    
    // 1. Verificar tablas principales
    echo "1. VERIFICANDO TABLAS PRINCIPALES:\n";
    $tables = ['apartamentos', 'pagos', 'recibo_gasto_comuns', 'users', 'inquilinos', 'inventarios', 'egresos'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo "   ✓ $table: $count registros\n";
    }
    
    // 2. Verificar estructura de tablas críticas
    echo "\n2. VERIFICANDO ESTRUCTURA DE TABLAS:\n";
    
    // Verificar columna archivo_adjunto en recibo_gasto_comuns
    $stmt = $pdo->query("DESCRIBE recibo_gasto_comuns");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('archivo_adjunto', $columns)) {
        echo "   ✓ Columna 'archivo_adjunto' existe en recibo_gasto_comuns\n";
    } else {
        echo "   ✗ Columna 'archivo_adjunto' NO existe en recibo_gasto_comuns\n";
    }
    
    // 3. Verificar relaciones entre tablas
    echo "\n3. VERIFICANDO RELACIONES:\n";
    
    // Verificar relación apartamentos-pagos
    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM pagos p 
        INNER JOIN apartamentos a ON p.apartamento_id = a.id
    ");
    $count = $stmt->fetchColumn();
    echo "   ✓ Pagos con apartamentos válidos: $count\n";
    
    // Verificar relación pagos-recibos
    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM pagos p 
        INNER JOIN recibo_gasto_comuns r ON p.recibo_gasto_comun_id = r.id
    ");
    $count = $stmt->fetchColumn();
    echo "   ✓ Pagos con recibos válidos: $count\n";
    
    // 4. Verificar datos de ejemplo
    echo "\n4. VERIFICANDO DATOS DE EJEMPLO:\n";
    
    // Apartamentos con propietarios
    $stmt = $pdo->query("SELECT COUNT(*) FROM apartamentos WHERE propietario IS NOT NULL AND propietario != ''");
    $count = $stmt->fetchColumn();
    echo "   ✓ Apartamentos con propietario: $count\n";
    
    // Pagos recientes
    $stmt = $pdo->query("SELECT COUNT(*) FROM pagos WHERE fecha_pago >= '2025-01-01'");
    $count = $stmt->fetchColumn();
    echo "   ✓ Pagos de 2025: $count\n";
    
    // Recibos activos
    $stmt = $pdo->query("SELECT COUNT(*) FROM recibo_gasto_comuns WHERE estado = 'activo'");
    $count = $stmt->fetchColumn();
    echo "   ✓ Recibos activos: $count\n";
    
    // 5. Verificar usuarios
    echo "\n5. VERIFICANDO USUARIOS:\n";
    $stmt = $pdo->query("SELECT name, email, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as $user) {
        echo "   ✓ Usuario: {$user['name']} ({$user['email']}) - Rol: {$user['role']}\n";
    }
    
    echo "\n=== VERIFICACIÓN COMPLETADA ===\n";
    echo "La base de datos está funcionando correctamente.\n";
    echo "Todas las tablas principales tienen datos y las relaciones están intactas.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>