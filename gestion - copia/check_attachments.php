<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ReciboGastoComun;

echo "Verificando recibos con archivos adjuntos...\n\n";

$recibos = ReciboGastoComun::whereNotNull('archivo_adjunto')->get(['id', 'numero_recibo', 'archivo_adjunto']);

if ($recibos->count() === 0) {
    echo "No se encontraron recibos con archivos adjuntos.\n";
} else {
    echo "Recibos con archivos adjuntos encontrados: " . $recibos->count() . "\n\n";
    
    foreach ($recibos as $recibo) {
        echo "ID: {$recibo->id}\n";
        echo "Número de Recibo: {$recibo->numero_recibo}\n";
        echo "Archivo: {$recibo->archivo_adjunto}\n";
        
        $rutaCompleta = storage_path('app/public/' . $recibo->archivo_adjunto);
        echo "Ruta completa: {$rutaCompleta}\n";
        echo "Archivo existe: " . (file_exists($rutaCompleta) ? 'SÍ' : 'NO') . "\n";
        echo "---\n";
    }
}

echo "\nVerificación completada.\n";