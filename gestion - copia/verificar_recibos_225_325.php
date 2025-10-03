<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== VERIFICACIÓN: RECIBOS REC-0225 Y REC-0325 ===\n\n";

// Buscar apartamento 41
$apartamento = Apartamento::where('numero', 41)->first();

if (!$apartamento) {
    echo "❌ Apartamento 41 no encontrado\n";
    exit;
}

echo "✅ Apartamento 41 encontrado (ID: {$apartamento->id}) - {$apartamento->propietario}\n\n";

// Buscar los recibos REC-0225 y REC-0325
echo "=== BÚSQUEDA DE RECIBOS REC-0225 Y REC-0325 ===\n";

$recibo225 = ReciboGastoComun::where('numero_recibo', 'REC-0225')->first();
$recibo325 = ReciboGastoComun::where('numero_recibo', 'REC-0325')->first();

if ($recibo225) {
    echo "✅ REC-0225 encontrado (ID: {$recibo225->id})\n";
    echo "   📅 Fecha emisión: {$recibo225->fecha_emision}\n";
    echo "   📅 Fecha vencimiento: {$recibo225->fecha_vencimiento}\n";
    echo "   💰 Total: $" . number_format($recibo225->total_recibo, 2) . "\n";
    echo "   🔄 Estado: {$recibo225->estado}\n";
} else {
    echo "❌ REC-0225 no encontrado\n";
}

if ($recibo325) {
    echo "✅ REC-0325 encontrado (ID: {$recibo325->id})\n";
    echo "   📅 Fecha emisión: {$recibo325->fecha_emision}\n";
    echo "   📅 Fecha vencimiento: {$recibo325->fecha_vencimiento}\n";
    echo "   💰 Total: $" . number_format($recibo325->total_recibo, 2) . "\n";
    echo "   🔄 Estado: {$recibo325->estado}\n";
} else {
    echo "❌ REC-0325 no encontrado\n";
}

echo "\n=== VERIFICAR PAGOS DEL APARTAMENTO 41 PARA ESTOS RECIBOS ===\n";

// Verificar si el apartamento 41 tiene pagos para estos recibos
if ($recibo225) {
    $pagos225 = Pago::where('apartamento_id', $apartamento->id)
        ->where('recibo_gasto_comun_id', $recibo225->id)
        ->orderBy('created_at', 'desc')
        ->get();
    
    echo "\n📋 PAGOS PARA REC-0225:\n";
    echo "Total pagos: {$pagos225->count()}\n";
    
    foreach ($pagos225 as $pago) {
        echo "💰 Pago ID: {$pago->id}\n";
        echo "   💵 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n";
        echo "   🔄 Estado: {$pago->estado}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        echo "   📝 Observaciones: {$pago->observaciones}\n";
        echo "   📅 Creado: {$pago->created_at}\n";
        echo "   " . str_repeat("-", 50) . "\n";
    }
}

if ($recibo325) {
    $pagos325 = Pago::where('apartamento_id', $apartamento->id)
        ->where('recibo_gasto_comun_id', $recibo325->id)
        ->orderBy('created_at', 'desc')
        ->get();
    
    echo "\n📋 PAGOS PARA REC-0325:\n";
    echo "Total pagos: {$pagos325->count()}\n";
    
    foreach ($pagos325 as $pago) {
        echo "💰 Pago ID: {$pago->id}\n";
        echo "   💵 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n";
        echo "   🔄 Estado: {$pago->estado}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        echo "   📝 Observaciones: {$pago->observaciones}\n";
        echo "   📅 Creado: {$pago->created_at}\n";
        echo "   " . str_repeat("-", 50) . "\n";
    }
}

// Buscar pagos recientes del apartamento 41 con fecha de hoy
echo "\n=== PAGOS RECIENTES DEL APARTAMENTO 41 (HOY 11/09/2025) ===\n";

$pagosHoy = Pago::where('apartamento_id', $apartamento->id)
    ->where('fecha_pago', '2025-09-11')
    ->orderBy('created_at', 'desc')
    ->get();

echo "Pagos con fecha 11/09/2025: {$pagosHoy->count()}\n\n";

foreach ($pagosHoy as $pago) {
    $recibo = null;
    if ($pago->recibo_gasto_comun_id) {
        $recibo = ReciboGastoComun::find($pago->recibo_gasto_comun_id);
    }
    
    echo "💰 Pago ID: {$pago->id}\n";
    echo "   💵 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
    echo "   📅 Fecha: {$pago->fecha_pago}\n";
    echo "   🔄 Estado: {$pago->estado}\n";
    echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
    
    if ($recibo) {
        echo "   📋 Recibo: {$recibo->numero_recibo}\n";
    } else {
        echo "   📋 PAGO GLOBAL (sin recibo específico)\n";
    }
    
    echo "   📝 Observaciones: {$pago->observaciones}\n";
    echo "   📅 Creado: {$pago->created_at}\n";
    echo "   " . str_repeat("-", 50) . "\n";
}

// Buscar todos los pagos que sumen $40
echo "\n=== BÚSQUEDA DE PAGOS QUE SUMEN $40 ===\n";

$pagosDe40 = Pago::where('apartamento_id', $apartamento->id)
    ->where('monto_pagado', 40.00)
    ->orderBy('created_at', 'desc')
    ->get();

echo "Pagos de exactamente $40: {$pagosDe40->count()}\n\n";

foreach ($pagosDe40 as $pago) {
    $recibo = null;
    if ($pago->recibo_gasto_comun_id) {
        $recibo = ReciboGastoComun::find($pago->recibo_gasto_comun_id);
    }
    
    echo "💰 Pago ID: {$pago->id}\n";
    echo "   💵 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
    echo "   📅 Fecha: {$pago->fecha_pago}\n";
    echo "   🔄 Estado: {$pago->estado}\n";
    
    if ($recibo) {
        echo "   📋 Recibo: {$recibo->numero_recibo}\n";
    } else {
        echo "   📋 PAGO GLOBAL (sin recibo específico)\n";
    }
    
    echo "   📝 Observaciones: {$pago->observaciones}\n";
    echo "   📅 Creado: {$pago->created_at}\n";
    echo "   " . str_repeat("-", 50) . "\n";
}

// Buscar combinaciones de pagos que sumen $40
echo "\n=== BÚSQUEDA DE COMBINACIONES QUE SUMEN $40 ===\n";

$todosLosPagos = Pago::where('apartamento_id', $apartamento->id)
    ->where('created_at', '>=', '2025-09-11 00:00:00')
    ->orderBy('created_at', 'desc')
    ->get();

echo "Pagos desde el 11/09/2025: {$todosLosPagos->count()}\n\n";

$combinacionesEncontradas = [];

// Buscar combinaciones de 2 pagos que sumen $40
for ($i = 0; $i < $todosLosPagos->count(); $i++) {
    for ($j = $i + 1; $j < $todosLosPagos->count(); $j++) {
        $suma = $todosLosPagos[$i]->monto_pagado + $todosLosPagos[$j]->monto_pagado;
        if (abs($suma - 40.00) < 0.01) { // Tolerancia para decimales
            $combinacionesEncontradas[] = [
                'pago1' => $todosLosPagos[$i],
                'pago2' => $todosLosPagos[$j],
                'suma' => $suma
            ];
        }
    }
}

echo "Combinaciones de 2 pagos que suman $40: " . count($combinacionesEncontradas) . "\n\n";

foreach ($combinacionesEncontradas as $index => $combinacion) {
    echo "🔍 COMBINACIÓN #" . ($index + 1) . ":\n";
    
    $recibo1 = null;
    if ($combinacion['pago1']->recibo_gasto_comun_id) {
        $recibo1 = ReciboGastoComun::find($combinacion['pago1']->recibo_gasto_comun_id);
    }
    
    $recibo2 = null;
    if ($combinacion['pago2']->recibo_gasto_comun_id) {
        $recibo2 = ReciboGastoComun::find($combinacion['pago2']->recibo_gasto_comun_id);
    }
    
    echo "   💰 Pago 1: $" . number_format($combinacion['pago1']->monto_pagado, 2) . " → " . ($recibo1 ? $recibo1->numero_recibo : 'GLOBAL') . "\n";
    echo "   💰 Pago 2: $" . number_format($combinacion['pago2']->monto_pagado, 2) . " → " . ($recibo2 ? $recibo2->numero_recibo : 'GLOBAL') . "\n";
    echo "   💵 SUMA: $" . number_format($combinacion['suma'], 2) . "\n";
    echo "   📅 Fechas: {$combinacion['pago1']->fecha_pago} y {$combinacion['pago2']->fecha_pago}\n";
    echo "   " . str_repeat("-", 50) . "\n";
}

echo "\n=== VERIFICACIÓN COMPLETADA ===\n";

?>