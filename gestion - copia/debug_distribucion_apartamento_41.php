<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== DEBUG: DISTRIBUCIÓN APARTAMENTO 41 ===\n\n";

// Buscar apartamento 41
$apartamento = Apartamento::where('numero', 41)->first();

if (!$apartamento) {
    echo "❌ Apartamento 41 no encontrado\n";
    exit;
}

echo "✅ Apartamento 41 encontrado (ID: {$apartamento->id}) - {$apartamento->propietario}\n\n";

// === SIMULAR LA LÓGICA EXACTA DEL storeGlobal ===
echo "=== SIMULANDO LÓGICA storeGlobal ===\n";

// Paso 1: Obtener recibos asignados (misma lógica que PagoController línea 390-400)
$recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', '!=', 'rechazado');
    })
    ->with(['pagos' => function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', 'confirmado');
    }])
    ->orderBy('fecha_vencimiento', 'asc')  // AQUÍ ESTÁ EL PROBLEMA
    ->get();

echo "Recibos asignados (ordenados por fecha_vencimiento ASC): {$recibosAsignados->count()}\n\n";

foreach ($recibosAsignados as $index => $recibo) {
    echo "📋 #" . ($index + 1) . " - {$recibo->numero_recibo}\n";
    echo "   📅 Fecha vencimiento: {$recibo->fecha_vencimiento}\n";
    echo "   📅 Fecha emisión: {$recibo->fecha_emision}\n";
    echo "   🔄 Estado: {$recibo->estado}\n";
    echo "   💰 Total: $" . number_format($recibo->total_recibo, 2) . "\n";
    
    $totalPagado = $recibo->pagos->sum('monto_pagado');
    $saldoPendiente = $recibo->total_recibo - $totalPagado;
    
    echo "   💳 Pagado: $" . number_format($totalPagado, 2) . "\n";
    echo "   ⚖️  Saldo pendiente: $" . number_format($saldoPendiente, 2) . "\n";
    echo "   " . str_repeat("-", 60) . "\n";
}

// Paso 2: Filtrar recibos con saldo pendiente
$recibosConSaldo = collect();

foreach ($recibosAsignados as $recibo) {
    $totalPagado = $recibo->pagos->sum('monto_pagado');
    $saldoPendiente = $recibo->total_recibo - $totalPagado;
    
    if ($saldoPendiente > 0) {
        $recibo->saldo_pendiente_calculado = $saldoPendiente;
        $recibosConSaldo->push($recibo);
    }
}

echo "\n=== RECIBOS CON SALDO PENDIENTE (orden de procesamiento) ===\n";
echo "Total recibos con saldo: {$recibosConSaldo->count()}\n\n";

foreach ($recibosConSaldo as $index => $recibo) {
    echo "🎯 ORDEN #" . ($index + 1) . " - {$recibo->numero_recibo}\n";
    echo "   📅 Fecha vencimiento: {$recibo->fecha_vencimiento}\n";
    echo "   📅 Fecha emisión: {$recibo->fecha_emision}\n";
    echo "   🔄 Estado: {$recibo->estado}\n";
    echo "   ⚖️  Saldo pendiente: $" . number_format($recibo->saldo_pendiente_calculado, 2) . "\n";
    echo "   " . str_repeat("-", 60) . "\n";
}

// === SIMULAR DISTRIBUCIÓN DE $40 ===\necho "\n=== SIMULANDO DISTRIBUCIÓN DE $40 ===\n";

$montoRestante = 40.00;
$distribucionSimulada = [];

foreach ($recibosConSaldo as $recibo) {
    if ($montoRestante <= 0) break;
    
    $saldoPendiente = $recibo->saldo_pendiente_calculado;
    $montoPagar = min($montoRestante, $saldoPendiente);
    
    $distribucionSimulada[] = [
        'recibo' => $recibo->numero_recibo,
        'fecha_vencimiento' => $recibo->fecha_vencimiento,
        'fecha_emision' => $recibo->fecha_emision,
        'saldo_pendiente' => $saldoPendiente,
        'monto_a_pagar' => $montoPagar
    ];
    
    $montoRestante -= $montoPagar;
    
    echo "💰 {$recibo->numero_recibo}: $" . number_format($montoPagar, 2) . " de $" . number_format($saldoPendiente, 2) . " pendiente\n";
}

echo "\n💸 Monto restante: $" . number_format($montoRestante, 2) . "\n";

// === ANÁLISIS DEL PROBLEMA ===\necho "\n=== ANÁLISIS DEL PROBLEMA ===\n";

echo "🔍 PROBLEMA IDENTIFICADO:\n";
echo "   La lógica actual ordena por 'fecha_vencimiento ASC'\n";
echo "   Esto significa que procesa primero los recibos con fecha de vencimiento más antigua\n";
echo "   PERO el usuario espera que se procesen los recibos MÁS ANTIGUOS (por fecha de emisión)\n\n";

echo "📊 DISTRIBUCIÓN ACTUAL (por fecha_vencimiento ASC):\n";
foreach ($distribucionSimulada as $index => $item) {
    echo "   #" . ($index + 1) . ". {$item['recibo']} (Venc: {$item['fecha_vencimiento']}, Emis: {$item['fecha_emision']}) = $" . number_format($item['monto_a_pagar'], 2) . "\n";
}

// === PROPUESTA DE CORRECCIÓN ===\necho "\n=== PROPUESTA DE CORRECCIÓN ===\n";
echo "🔧 CAMBIO REQUERIDO:\n";
echo "   Línea 400 del PagoController.php:\n";
echo "   ACTUAL:   ->orderBy('fecha_vencimiento', 'asc')\n";
echo "   CORREGIR: ->orderBy('fecha_emision', 'asc')\n\n";

// Simular la distribución corregida
$recibosCorregidos = $recibosAsignados->sortBy('fecha_emision');
$recibosConSaldoCorregidos = collect();

foreach ($recibosCorregidos as $recibo) {
    $totalPagado = $recibo->pagos->sum('monto_pagado');
    $saldoPendiente = $recibo->total_recibo - $totalPagado;
    
    if ($saldoPendiente > 0) {
        $recibo->saldo_pendiente_calculado = $saldoPendiente;
        $recibosConSaldoCorregidos->push($recibo);
    }
}

echo "📊 DISTRIBUCIÓN CORREGIDA (por fecha_emision ASC):\n";
$montoRestanteCorregido = 40.00;
$distribucionCorregida = [];

foreach ($recibosConSaldoCorregidos as $recibo) {
    if ($montoRestanteCorregido <= 0) break;
    
    $saldoPendiente = $recibo->saldo_pendiente_calculado;
    $montoPagar = min($montoRestanteCorregido, $saldoPendiente);
    
    $distribucionCorregida[] = [
        'recibo' => $recibo->numero_recibo,
        'fecha_vencimiento' => $recibo->fecha_vencimiento,
        'fecha_emision' => $recibo->fecha_emision,
        'monto_a_pagar' => $montoPagar
    ];
    
    $montoRestanteCorregido -= $montoPagar;
}

foreach ($distribucionCorregida as $index => $item) {
    echo "   #" . ($index + 1) . ". {$item['recibo']} (Emis: {$item['fecha_emision']}, Venc: {$item['fecha_vencimiento']}) = $" . number_format($item['monto_a_pagar'], 2) . "\n";
}

echo "\n=== RESUMEN ===\n";
echo "❌ DISTRIBUCIÓN ACTUAL (incorrecta): ";
foreach ($distribucionSimulada as $item) {
    echo "{$item['recibo']} ";
}
echo "\n";

echo "✅ DISTRIBUCIÓN CORREGIDA (correcta): ";
foreach ($distribucionCorregida as $item) {
    echo "{$item['recibo']} ";
}
echo "\n";

echo "\n💡 ACCIÓN REQUERIDA:\n";
echo "   1. Modificar PagoController.php línea 400\n";
echo "   2. Cambiar orderBy('fecha_vencimiento', 'asc') por orderBy('fecha_emision', 'asc')\n";
echo "   3. Esto asegurará que los pagos globales se distribuyan desde el recibo más antiguo\n";

?>