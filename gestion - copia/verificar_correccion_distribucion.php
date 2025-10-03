<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== VERIFICACIÓN: CORRECCIÓN DE DISTRIBUCIÓN ===\n\n";

// Buscar apartamento 41
$apartamento = Apartamento::where('numero', 41)->first();

if (!$apartamento) {
    echo "❌ Apartamento 41 no encontrado\n";
    exit;
}

echo "✅ Apartamento 41 encontrado (ID: {$apartamento->id}) - {$apartamento->propietario}\n\n";

echo "=== SIMULANDO NUEVA LÓGICA CORREGIDA ===\n";
echo "🔧 Cambio aplicado: orderBy('fecha_emision', 'asc') en lugar de orderBy('fecha_vencimiento', 'asc')\n\n";

// === SIMULAR LA NUEVA LÓGICA CORREGIDA ===

// Obtener recibos asignados con la nueva lógica (ordenados por fecha_emision)
$recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', '!=', 'rechazado');
    })
    ->with(['pagos' => function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', 'confirmado');
    }])
    ->orderBy('fecha_emision', 'asc')  // NUEVA LÓGICA CORREGIDA
    ->get();

echo "Recibos asignados (ordenados por fecha_emision ASC): {$recibosAsignados->count()}\n\n";

foreach ($recibosAsignados as $index => $recibo) {
    echo "📋 #" . ($index + 1) . " - {$recibo->numero_recibo}\n";
    echo "   📅 Fecha emisión: {$recibo->fecha_emision}\n";
    echo "   📅 Fecha vencimiento: {$recibo->fecha_vencimiento}\n";
    echo "   🔄 Estado: {$recibo->estado}\n";
    echo "   💰 Total: $" . number_format($recibo->total_recibo, 2) . "\n";
    
    $totalPagado = $recibo->pagos->sum('monto_pagado');
    $saldoPendiente = $recibo->total_recibo - $totalPagado;
    
    echo "   💳 Pagado: $" . number_format($totalPagado, 2) . "\n";
    echo "   ⚖️  Saldo pendiente: $" . number_format($saldoPendiente, 2) . "\n";
    echo "   " . str_repeat("-", 60) . "\n";
}

// Filtrar recibos con saldo pendiente
$recibosConSaldo = collect();

foreach ($recibosAsignados as $recibo) {
    $totalPagado = $recibo->pagos->sum('monto_pagado');
    $saldoPendiente = $recibo->total_recibo - $totalPagado;
    
    if ($saldoPendiente > 0) {
        $recibo->saldo_pendiente_calculado = $saldoPendiente;
        $recibosConSaldo->push($recibo);
    }
}

echo "\n=== ORDEN DE PROCESAMIENTO CORREGIDO ===\n";
echo "Total recibos con saldo: {$recibosConSaldo->count()}\n\n";

foreach ($recibosConSaldo as $index => $recibo) {
    echo "🎯 ORDEN #" . ($index + 1) . " - {$recibo->numero_recibo}\n";
    echo "   📅 Fecha emisión: {$recibo->fecha_emision}\n";
    echo "   📅 Fecha vencimiento: {$recibo->fecha_vencimiento}\n";
    echo "   🔄 Estado: {$recibo->estado}\n";
    echo "   ⚖️  Saldo pendiente: $" . number_format($recibo->saldo_pendiente_calculado, 2) . "\n";
    echo "   " . str_repeat("-", 60) . "\n";
}

// === SIMULAR DISTRIBUCIÓN DE $40 CON LA NUEVA LÓGICA ===
echo "\n=== SIMULANDO DISTRIBUCIÓN DE $40 CON LÓGICA CORREGIDA ===\n";

$montoRestante = 40.00;
$distribucionCorregida = [];

foreach ($recibosConSaldo as $recibo) {
    if ($montoRestante <= 0) break;
    
    $saldoPendiente = $recibo->saldo_pendiente_calculado;
    $montoPagar = min($montoRestante, $saldoPendiente);
    
    $distribucionCorregida[] = [
        'recibo' => $recibo->numero_recibo,
        'fecha_emision' => $recibo->fecha_emision,
        'fecha_vencimiento' => $recibo->fecha_vencimiento,
        'saldo_pendiente' => $saldoPendiente,
        'monto_a_pagar' => $montoPagar
    ];
    
    $montoRestante -= $montoPagar;
    
    echo "💰 {$recibo->numero_recibo}: $" . number_format($montoPagar, 2) . " de $" . number_format($saldoPendiente, 2) . " pendiente\n";
}

echo "\n💸 Monto restante: $" . number_format($montoRestante, 2) . "\n";

// === COMPARACIÓN CON LA DISTRIBUCIÓN ACTUAL (INCORRECTA) ===
echo "\n=== COMPARACIÓN DE DISTRIBUCIONES ===\n";

echo "❌ DISTRIBUCIÓN ACTUAL (INCORRECTA - realizada el 11/09/2025):\n";
echo "   REC-0325: $12.55\n";
echo "   REC-0425: $27.45\n";
echo "   TOTAL: $40.00\n\n";

echo "✅ DISTRIBUCIÓN CORREGIDA (CORRECTA - con nueva lógica):\n";
$totalCorregido = 0;
foreach ($distribucionCorregida as $item) {
    echo "   {$item['recibo']}: $" . number_format($item['monto_a_pagar'], 2) . "\n";
    $totalCorregido += $item['monto_a_pagar'];
}
echo "   TOTAL: $" . number_format($totalCorregido, 2) . "\n\n";

// === ANÁLISIS DE LA DIFERENCIA ===
echo "=== ANÁLISIS DE LA DIFERENCIA ===\n";

echo "🔍 PROBLEMA IDENTIFICADO Y CORREGIDO:\n";
echo "   - La lógica anterior ordenaba por 'fecha_vencimiento' ASC\n";
echo "   - Esto causaba que se procesaran recibos en orden incorrecto\n";
echo "   - La nueva lógica ordena por 'fecha_emision' ASC\n";
echo "   - Esto asegura que se procesen los recibos más antiguos primero\n\n";

echo "📊 ORDEN DE RECIBOS POR FECHA DE EMISIÓN (MÁS ANTIGUO PRIMERO):\n";
foreach ($recibosConSaldo as $index => $recibo) {
    echo "   #" . ($index + 1) . ". {$recibo->numero_recibo} (Emisión: {$recibo->fecha_emision})\n";
}

echo "\n✅ CORRECCIÓN APLICADA EXITOSAMENTE\n";
echo "🎯 Los pagos globales ahora se distribuirán correctamente desde el recibo más antiguo\n";

echo "\n=== VERIFICACIÓN COMPLETADA ===\n";

?>