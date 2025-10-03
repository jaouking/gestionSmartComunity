<?php

require_once __DIR__ . '/vendor/autoload.php';

// Configurar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== ANÁLISIS DE APARTAMENTOS SOLVENTES CON RECIBOS ===\n\n";

// Obtener apartamentos solventes
$apartamentosSolventes = Apartamento::where('estatus_financiero', 'solvente')->get();

echo "Total de apartamentos solventes: " . $apartamentosSolventes->count() . "\n\n";

$apartamentosConRecibos = 0;
$totalRecibosEnSolventes = 0;
$detalleProblemas = [];

foreach ($apartamentosSolventes as $apartamento) {
    // Contar recibos asignados (activos, vencidos, pagados)
    $recibosAsignados = Pago::where('apartamento_id', $apartamento->id)
        ->whereIn('estado', ['activo', 'vencido', 'pagado', 'rechazado'])
        ->count();
    
    if ($recibosAsignados > 0) {
        $apartamentosConRecibos++;
        $totalRecibosEnSolventes += $recibosAsignados;
        
        // Obtener detalles de los recibos
        $pagos = Pago::where('apartamento_id', $apartamento->id)
            ->whereIn('estado', ['activo', 'vencido', 'pagado', 'rechazado'])
            ->with('reciboGastoComun')
            ->get();
        
        $detalleProblemas[] = [
            'apartamento' => $apartamento->numero,
            'recibos_count' => $recibosAsignados,
            'pagos' => $pagos->map(function($pago) {
                return [
                    'recibo_id' => $pago->recibo_gasto_comun_id,
                    'estado' => $pago->estado,
                    'monto' => $pago->monto,
                    'fecha_vencimiento' => $pago->reciboGastoComun ? $pago->reciboGastoComun->fecha_vencimiento : 'N/A',
                    'observaciones' => $pago->observaciones
                ];
            })->toArray()
        ];
    }
}

echo "Apartamentos solventes con recibos asignados: $apartamentosConRecibos\n";
echo "Total de recibos en apartamentos solventes: $totalRecibosEnSolventes\n\n";

if ($apartamentosConRecibos > 0) {
    echo "=== DETALLE DE APARTAMENTOS SOLVENTES CON RECIBOS ===\n\n";
    
    foreach ($detalleProblemas as $detalle) {
        echo "Apartamento {$detalle['apartamento']}: {$detalle['recibos_count']} recibos\n";
        
        foreach ($detalle['pagos'] as $pago) {
            echo "  - Recibo ID: {$pago['recibo_id']}, Estado: {$pago['estado']}, Monto: {$pago['monto']}";
            if ($pago['observaciones']) {
                echo ", Obs: {$pago['observaciones']}";
            }
            echo "\n";
        }
        echo "\n";
    }
    
    echo "\n=== ANÁLISIS POR ESTADO DE PAGO ===\n\n";
    
    $estadosPagos = [];
    foreach ($detalleProblemas as $detalle) {
        foreach ($detalle['pagos'] as $pago) {
            $estado = $pago['estado'];
            if (!isset($estadosPagos[$estado])) {
                $estadosPagos[$estado] = 0;
            }
            $estadosPagos[$estado]++;
        }
    }
    
    foreach ($estadosPagos as $estado => $cantidad) {
        echo "Pagos en estado '$estado': $cantidad\n";
    }
    
    echo "\n=== RECOMENDACIONES ===\n\n";
    echo "1. Los apartamentos solventes NO deberían tener recibos asignados\n";
    echo "2. Opciones para corregir:\n";
    echo "   a) Eliminar todos los pagos de apartamentos solventes\n";
    echo "   b) Cambiar el estatus de apartamentos con recibos a 'deudor' o 'moroso'\n";
    echo "   c) Revisar la lógica de asignación de recibos\n\n";
    
} else {
    echo "✓ Todos los apartamentos solventes están correctamente sin recibos asignados.\n";
}

echo "=== FIN DEL ANÁLISIS ===\n";

?>