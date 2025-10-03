<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== CONSULTA APARTAMENTO 41 ===\n\n";

// Buscar apartamento 41
$apartamento = Apartamento::find(41);
if (!$apartamento) {
    echo "❌ Apartamento 41 no encontrado\n";
    exit;
}

echo "✅ Apartamento: {$apartamento->numero} - {$apartamento->propietario}\n";
echo "Email: {$apartamento->email}\n";
echo "Teléfono: {$apartamento->telefono}\n\n";

// Buscar todos los pagos del apartamento 41
$pagos = Pago::where('apartamento_id', 41)
    ->orderBy('created_at', 'desc')
    ->get();

echo "=== PAGOS DEL APARTAMENTO 41 ===\n";
echo "Total de pagos: {$pagos->count()}\n\n";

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
} else {
    echo "❌ No hay pagos registrados para el apartamento 41\n";
}

// Buscar pagos globales específicamente
echo "\n=== PAGOS GLOBALES (sin recibo específico) ===\n";
$pagosGlobales = Pago::where('apartamento_id', 41)
    ->whereNull('recibo_gasto_comun_id')
    ->orderBy('created_at', 'desc')
    ->get();

echo "Total pagos globales: {$pagosGlobales->count()}\n\n";

if ($pagosGlobales->count() > 0) {
    foreach ($pagosGlobales as $pago) {
        echo "🌐 Pago Global ID: {$pago->id}\n";
        echo "   💰 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n";
        echo "   🔄 Estado: {$pago->estado}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        echo "   📝 Observaciones: {$pago->observaciones}\n";
        echo "   📅 Creado: {$pago->created_at}\n";
        echo "   " . str_repeat("-", 50) . "\n";
    }
}

// Buscar pagos de $40 específicamente
echo "\n=== PAGOS DE $40 ===\n";
$pagosDe40 = Pago::where('apartamento_id', 41)
    ->where('monto_pagado', 40)
    ->orderBy('created_at', 'desc')
    ->get();

echo "Total pagos de $40: {$pagosDe40->count()}\n\n";

if ($pagosDe40->count() > 0) {
    foreach ($pagosDe40 as $pago) {
        echo "💵 Pago de $40 - ID: {$pago->id}\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n";
        echo "   🔄 Estado: {$pago->estado}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        
        if ($pago->recibo_gasto_comun_id) {
            $recibo = ReciboGastoComun::find($pago->recibo_gasto_comun_id);
            if ($recibo) {
                echo "   📋 Asignado a recibo: {$recibo->numero_recibo}\n";
            }
        } else {
            echo "   📋 PAGO GLOBAL (no asignado a recibo específico)\n";
        }
        
        echo "   📝 Observaciones: {$pago->observaciones}\n";
        echo "   " . str_repeat("-", 50) . "\n";
    }
}

echo "\n=== CONSULTA COMPLETADA ===\n";
?>