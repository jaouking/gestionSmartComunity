<?php
// Script para convertir backup de MySQL a SQLite temporalmente
echo "Convirtiendo backup de MySQL a SQLite...\n";

// Crear base de datos SQLite
$sqliteDb = new PDO('sqlite:database/database.sqlite');
$sqliteDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Leer el archivo de backup
$backupContent = file_get_contents('smartcom.sql');

// Remover comentarios y líneas vacías
$lines = explode("\n", $backupContent);
$cleanLines = [];

foreach ($lines as $line) {
    $line = trim($line);
    if (!empty($line) && !str_starts_with($line, '--') && !str_starts_with($line, '/*')) {
        $cleanLines[] = $line;
    }
}

$sqlContent = implode("\n", $cleanLines);

// Convertir sintaxis de MySQL a SQLite
$sqlContent = str_replace('AUTO_INCREMENT', '', $sqlContent);
$sqlContent = str_replace('ENGINE=InnoDB', '', $sqlContent);
$sqlContent = str_replace('DEFAULT CHARSET=utf8mb4', '', $sqlContent);
$sqlContent = str_replace('COLLATE=utf8mb4_unicode_ci', '', $sqlContent);
$sqlContent = preg_replace('/`([^`]+)`/', '"$1"', $sqlContent);
$sqlContent = str_replace('LONGTEXT', 'TEXT', $sqlContent);
$sqlContent = str_replace('DATETIME', 'TEXT', $sqlContent);
$sqlContent = str_replace('TIMESTAMP', 'TEXT', $sqlContent);

// Dividir en declaraciones individuales
$statements = explode(';', $sqlContent);

$successCount = 0;
$errorCount = 0;

foreach ($statements as $statement) {
    $statement = trim($statement);
    if (!empty($statement)) {
        try {
            $sqliteDb->exec($statement);
            $successCount++;
            echo "✓ Ejecutado: " . substr($statement, 0, 50) . "...\n";
        } catch (PDOException $e) {
            $errorCount++;
            echo "✗ Error: " . $e->getMessage() . "\n";
            echo "  SQL: " . substr($statement, 0, 100) . "...\n";
        }
    }
}

echo "\nConversión completada:\n";
echo "- Declaraciones exitosas: $successCount\n";
echo "- Errores: $errorCount\n";

// Verificar tablas creadas
$result = $sqliteDb->query("SELECT name FROM sqlite_master WHERE type='table'");
$tables = $result->fetchAll(PDO::FETCH_COLUMN);

echo "\nTablas creadas en SQLite:\n";
foreach ($tables as $table) {
    echo "- $table\n";
}

echo "\nBase de datos SQLite creada en: database/database.sqlite\n";
?>