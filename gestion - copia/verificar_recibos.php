<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar configuración de Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;

echo "=== VERIFICACIÓN DE RECIBOS POR APARTAMENTO ===\n\n";

$apartamentos = Apartamento::orderBy('numero')->get();

echo "Apartamentos con recibos activos/vencidos:\n";
echo "==========================================\n";

$contadores = [
    'con_recibos' => 0,
    'sin_recibos' => 0,
    'mas_de_3' => 0
];

foreach ($apartamentos as $apartamento) {
    $recibosActivosVencidos = ReciboGastoComun::whereIn('estado', ['activo', 'vencido'])
        ->whereHas('pagos', function($query) use ($apartamento) {
            $query->where('apartamento_id', $apartamento->id)
                  ->where('estado', '!=', 'rechazado');
        })->count();
    
    if ($recibosActivosVencidos > 0) {
        echo "Apartamento {$apartamento->numero}: {$recibosActivosVencidos} recibos - Estatus: {$apartamento->estatus_financiero}";
        
        if ($recibosActivosVencidos > 3) {
            echo " [DEBERÍA SER MOROSO]";
            $contadores['mas_de_3']++;
        }
        
        echo "\n";
        $contadores['con_recibos']++;
    } else {
        $contadores['sin_recibos']++;
    }
}

echo "\n=== RESUMEN ===\n";
echo "Apartamentos con recibos: {$contadores['con_recibos']}\n";
echo "Apartamentos sin recibos: {$contadores['sin_recibos']}\n";
echo "Apartamentos con más de 3 recibos: {$contadores['mas_de_3']}\n";

echo "\n=== DISTRIBUCIÓN ACTUAL DE ESTATUS ===\n";
$distribucion = Apartamento::selectRaw('estatus_financiero, COUNT(*) as total')
    ->groupBy('estatus_financiero')
    ->get();

foreach ($distribucion as $grupo) {
    echo "Estatus '{$grupo->estatus_financiero}': {$grupo->total} apartamentos\n";
}

echo "\n=== VERIFICACIÓN COMPLETADA ===\n";