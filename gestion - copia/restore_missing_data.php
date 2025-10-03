<?php
// Script para restaurar datos faltantes desde smartcom.sql

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'smart_comunity';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Conectado a la base de datos.\n";
    
    // Leer el archivo smartcom.sql
    $sqlContent = file_get_contents('smartcom.sql');
    
    if ($sqlContent === false) {
        throw new Exception("No se pudo leer el archivo smartcom.sql");
    }
    
    // Extraer solo las declaraciones INSERT
    $insertStatements = [];
    $lines = explode("\n", $sqlContent);
    $currentInsert = '';
    $inInsert = false;
    
    foreach ($lines as $line) {
        $line = trim($line);
        
        // Detectar inicio de INSERT
        if (preg_match('/^INSERT INTO `(pagos|users|inquilinos)`/', $line)) {
            $inInsert = true;
            $currentInsert = $line;
        } elseif ($inInsert) {
            $currentInsert .= ' ' . $line;
            
            // Detectar final de INSERT (termina con ;)
            if (substr($line, -1) === ';') {
                $insertStatements[] = $currentInsert;
                $currentInsert = '';
                $inInsert = false;
            }
        }
    }
    
    echo "Encontradas " . count($insertStatements) . " declaraciones INSERT.\n";
    
    // Ejecutar las declaraciones INSERT
    $pdo->beginTransaction();
    
    foreach ($insertStatements as $statement) {
        try {
            // Reemplazar INSERT con INSERT IGNORE para evitar duplicados
            $statement = str_replace('INSERT INTO', 'INSERT IGNORE INTO', $statement);
            $pdo->exec($statement);
            echo "Ejecutado: " . substr($statement, 0, 50) . "...\n";
        } catch (PDOException $e) {
            echo "Error en declaración: " . $e->getMessage() . "\n";
            echo "Declaración: " . substr($statement, 0, 100) . "...\n";
        }
    }
    
    $pdo->commit();
    echo "Datos restaurados exitosamente.\n";
    
    // Verificar resultados
    $tables = ['apartamentos', 'pagos', 'recibo_gasto_comuns', 'users', 'inquilinos'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo "$table: $count registros\n";
    }
    
} catch (Exception $e) {
    if (isset($pdo)) {
        $pdo->rollback();
    }
    echo "Error: " . $e->getMessage() . "\n";
}
?>