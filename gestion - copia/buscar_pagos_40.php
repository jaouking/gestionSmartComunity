<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Pago;
use App\Models\Apartamento;
use App\Models\ReciboGastoComun;

echo "=== BUSCAR PAGOS DE $40 EN EL SISTEMA ===\n\n";

// Buscar todos los pagos de $40
$pagosDe40 = Pago::where('monto_pagado', 40)
    ->orderBy('created_at', 'desc')
    ->get();

echo "Total pagos de $40 encontrados: {$pagosDe40->count()}\n\n";

if ($pagosDe40->count() > 0) {
    foreach ($pagosDe40 as $pago) {
        $apartamento = Apartamento::find($pago->apartamento_id);
        
        echo "💵 Pago ID: {$pago->id}\n";
        echo "   🏠 Apartamento: " . ($apartamento ? $apartamento->numero : 'N/A') . " (ID: {$pago->apartamento_id})\n";
        echo "   👤 Propietario: " . ($apartamento ? $apartamento->propietario : 'N/A') . "\n";
        echo "   💰 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n";
        echo "   🔄 Estado: {$pago->estado}\n";
        echo "   💳 Método: {$pago->metodo_pago}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        
        if ($pago->recibo_gasto_comun_id) {
            $recibo = ReciboGastoComun::find($pago->recibo_gasto_comun_id);
            if ($recibo) {
                echo "   📋 Recibo: {$recibo->numero_recibo} (Total: $" . number_format($recibo->total_recibo, 2) . ")\n";
            } else {
                echo "   📋 Recibo ID: {$pago->recibo_gasto_comun_id} (NO ENCONTRADO)\n";
            }
        } else {
            echo "   📋 PAGO GLOBAL (sin recibo específico)\n";
        }
        
        echo "   📝 Observaciones: {$pago->observaciones}\n";
        echo "   📅 Creado: {$pago->created_at}\n";
        echo "   📅 Actualizado: {$pago->updated_at}\n";
        echo "   " . str_repeat("-", 60) . "\n";
    }
} else {
    echo "❌ No se encontraron pagos de $40 en el sistema\n";
}

// Buscar pagos recientes (últimos 7 días) para ver actividad
echo "\n=== PAGOS RECIENTES (ÚLTIMOS 7 DÍAS) ===\n";
$pagosRecientes = Pago::where('created_at', '>=', now()->subDays(7))
    ->orderBy('created_at', 'desc')
    ->get();

echo "Total pagos recientes: {$pagosRecientes->count()}\n\n";

if ($pagosRecientes->count() > 0) {
    foreach ($pagosRecientes as $pago) {
        $apartamento = Apartamento::find($pago->apartamento_id);
        
        echo "📋 Pago ID: {$pago->id}\n";
        echo "   🏠 Apartamento: " . ($apartamento ? $apartamento->numero : 'N/A') . " (ID: {$pago->apartamento_id})\n";
        echo "   💰 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n";
        echo "   🔄 Estado: {$pago->estado}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        echo "   📝 Observaciones: " . substr($pago->observaciones, 0, 50) . "...\n";
        echo "   📅 Creado: {$pago->created_at}\n";
        echo "   " . str_repeat("-", 40) . "\n";
    }
}

echo "\n=== BÚSQUEDA COMPLETADA ===\n";
?>