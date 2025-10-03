<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== BUSCAR APARTAMENTO NÚMERO 41 ===\n\n";

// Buscar apartamento con número 41
$apartamento = Apartamento::where('numero', 41)->first();

if ($apartamento) {
    echo "✅ Apartamento número 41 encontrado:\n";
    echo "   ID: {$apartamento->id}\n";
    echo "   Número: {$apartamento->numero}\n";
    echo "   Propietario: {$apartamento->propietario}\n";
    echo "   Email: {$apartamento->email}\n";
    echo "   Teléfono: {$apartamento->telefono}\n\n";
    
    // Buscar todos los pagos de este apartamento
    $pagos = Pago::where('apartamento_id', $apartamento->id)
        ->orderBy('created_at', 'desc')
        ->get();
    
    echo "=== PAGOS DEL APARTAMENTO NÚMERO 41 ===\n";
    echo "Total pagos: {$pagos->count()}\n\n";
    
    if ($pagos->count() > 0) {
        foreach ($pagos as $pago) {
            echo "📋 Pago ID: {$pago->id}\n";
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
                echo "   📋 PAGO GLOBAL\n";
            }
            
            echo "   📝 Observaciones: {$pago->observaciones}\n";
            echo "   📅 Creado: {$pago->created_at}\n";
            echo "   " . str_repeat("-", 50) . "\n";
        }
        
        // Buscar específicamente pagos de $40
        $pagosDe40 = $pagos->where('monto_pagado', 40);
        
        if ($pagosDe40->count() > 0) {
            echo "\n💵 PAGOS DE $40 ENCONTRADOS: {$pagosDe40->count()}\n";
            foreach ($pagosDe40 as $pago) {
                echo "   Pago ID: {$pago->id} - Fecha: {$pago->fecha_pago} - Estado: {$pago->estado}\n";
                echo "   Observaciones: {$pago->observaciones}\n";
            }
        } else {
            echo "\n❌ No se encontraron pagos de $40 para este apartamento\n";
        }
        
        // Buscar pagos globales
        $pagosGlobales = $pagos->whereNull('recibo_gasto_comun_id');
        
        if ($pagosGlobales->count() > 0) {
            echo "\n🌐 PAGOS GLOBALES ENCONTRADOS: {$pagosGlobales->count()}\n";
            foreach ($pagosGlobales as $pago) {
                echo "   Pago ID: {$pago->id} - Monto: $" . number_format($pago->monto_pagado, 2) . " - Estado: {$pago->estado}\n";
                echo "   Observaciones: {$pago->observaciones}\n";
            }
        } else {
            echo "\n❌ No se encontraron pagos globales para este apartamento\n";
        }
        
    } else {
        echo "❌ No hay pagos registrados para el apartamento número 41\n";
    }
    
} else {
    echo "❌ No se encontró apartamento con número 41\n";
    
    // Mostrar todos los apartamentos para referencia
    echo "\n=== APARTAMENTOS DISPONIBLES ===\n";
    $apartamentos = Apartamento::orderBy('numero')->get();
    
    foreach ($apartamentos as $apt) {
        echo "ID: {$apt->id} | Número: {$apt->numero} | Propietario: {$apt->propietario}\n";
    }
}

echo "\n=== BÚSQUEDA COMPLETADA ===\n";
?>