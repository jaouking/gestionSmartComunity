<?php

require_once __DIR__ . '/vendor/autoload.php';

// Configuración de la base de datos
$host = 'localhost';
$dbname = 'smart_comunity';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Conectado a la base de datos smart_comunity\n";
    
    // Leer el archivo smartcom.sql
    $sqlFile = __DIR__ . '/smartcom.sql';
    
    if (!file_exists($sqlFile)) {
        throw new Exception("El archivo smartcom.sql no existe en: $sqlFile");
    }
    
    $sqlContent = file_get_contents($sqlFile);
    $lines = explode("\n", $sqlContent);
    
    $insertStatements = [];
    $currentInsert = '';
    $inInsert = false;
    
    foreach ($lines as $line) {
        $line = trim($line);
        
        // Detectar inicio de INSERT
        if (preg_match('/^INSERT INTO/', $line)) {
            $inInsert = true;
            $currentInsert = $line;
        } elseif ($inInsert) {
            // Continuar construyendo el INSERT
            $currentInsert .= ' ' . $line;
            
            // Detectar final del INSERT (termina con ;)
            if (substr($line, -1) === ';') {
                $insertStatements[] = $currentInsert;
                $currentInsert = '';
                $inInsert = false;
            }
        }
    }
    
    echo "Se encontraron " . count($insertStatements) . " declaraciones INSERT\n";
    
    // Deshabilitar verificaciones de claves foráneas temporalmente
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    $pdo->beginTransaction();
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($insertStatements as $index => $statement) {
        try {
            // Limpiar el statement
            $statement = trim($statement);
            if (empty($statement)) continue;
            
            // Ejecutar el INSERT
            $pdo->exec($statement);
            $successCount++;
            
            // Mostrar progreso cada 10 inserts
            if (($index + 1) % 10 === 0) {
                echo "Procesados: " . ($index + 1) . " de " . count($insertStatements) . "\n";
            }
            
        } catch (PDOException $e) {
            $errorCount++;
            echo "Error en INSERT #" . ($index + 1) . ": " . $e->getMessage() . "\n";
            echo "Statement: " . substr($statement, 0, 100) . "...\n";
            
            // Si hay muchos errores, detener
            if ($errorCount > 50) {
                echo "Demasiados errores, deteniendo importación...\n";
                break;
            }
        }
    }
    
    // Reactivar verificaciones de claves foráneas
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    $pdo->commit();
    
    echo "\n=== RESUMEN DE IMPORTACIÓN ===\n";
    echo "Declaraciones procesadas exitosamente: $successCount\n";
    echo "Errores encontrados: $errorCount\n";
    
    // Verificar estado final de la base de datos
    $apartamentos = $pdo->query("SELECT COUNT(*) FROM apartamentos")->fetchColumn();
    $recibos = $pdo->query("SELECT COUNT(*) FROM recibo_gasto_comuns")->fetchColumn();
    $pagos = $pdo->query("SELECT COUNT(*) FROM pagos")->fetchColumn();
    $actas = $pdo->query("SELECT COUNT(*) FROM actas")->fetchColumn();
    $users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    
    echo "\n=== ESTADO FINAL DE LA BASE DE DATOS ===\n";
    echo "Apartamentos: $apartamentos\n";
    echo "Recibos: $recibos\n";
    echo "Pagos: $pagos\n";
    echo "Actas: $actas\n";
    echo "Usuarios: $users\n";
    
    echo "\n¡Importación completada!\n";
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollback();
    }
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>