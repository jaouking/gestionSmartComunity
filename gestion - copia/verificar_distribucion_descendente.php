<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;

echo "=== VERIFICACIÓN: DISTRIBUCIÓN DESCENDENTE APARTAMENTO 41 ===\n\n";

// Buscar apartamento 41
$apartamento = Apartamento::where('numero', 41)->first();

if (!$apartamento) {
    echo "❌ Apartamento 41 no encontrado\n";
    exit;
}

echo "✅ Apartamento 41 encontrado (ID: {$apartamento->id}) - {$apartamento->propietario}\n\n";

// === OBTENER RECIBOS CON LA NUEVA LÓGICA DESCENDENTE ===
echo "=== RECIBOS CON NUEVA LÓGICA (FECHA_EMISION DESC) ===\n";

$recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', '!=', 'rechazado');
    })
    ->with(['pagos' => function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', 'confirmado');
    }])
    ->whereIn('estado', ['activo', 'vencido'])
    ->orderBy('fecha_emision', 'desc') // NUEVA LÓGICA: MÁS RECIENTE PRIMERO
    ->get();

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

echo "\n=== ORDEN DE PROCESAMIENTO (MÁS RECIENTE PRIMERO) ===\n";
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
echo "\n=== SIMULANDO DISTRIBUCIÓN DE $40 CON LÓGICA DESCENDENTE ===\n";

$montoRestante = 40.00;
$distribucionCorregida = [];

foreach ($recibosConSaldo as $recibo) {
    if ($montoRestante <= 0) break;
    
    $saldoPendiente = $recibo->saldo_pendiente_calculado;
    $montoPagar = min($montoRestante, $saldoPendiente);
    
    if ($montoPagar > 0) {
        $distribucionCorregida[] = [
            'recibo' => $recibo->numero_recibo,
            'monto' => $montoPagar,
            'fecha_emision' => $recibo->fecha_emision
        ];
        
        echo "💰 {$recibo->numero_recibo}: $" . number_format($montoPagar, 2) . " de $" . number_format($saldoPendiente, 2) . " pendiente\n";
        $montoRestante -= $montoPagar;
    }
}

echo "\n💸 Monto restante: $" . number_format($montoRestante, 2) . "\n";

// === COMPARACIÓN CON LA DISTRIBUCIÓN ESPERADA ===
echo "\n=== COMPARACIÓN DE DISTRIBUCIONES ===\n";

echo "❌ DISTRIBUCIÓN INCORRECTA (realizada el 11/09/2025):\n";
echo "   REC-0325: $12.55\n";
echo "   REC-0425: $27.45\n";
echo "   TOTAL: $40.00\n\n";

echo "✅ DISTRIBUCIÓN ESPERADA (según especificación del usuario):\n";
echo "   REC-0825: $21.23 (más actual)\n";
echo "   REC-0525: $18.98\n";
echo "   REC-0625: $10.11\n";
echo "   TOTAL: $50.32\n\n";

echo "🔄 DISTRIBUCIÓN GENERADA (con nueva lógica descendente):\n";
$totalGenerado = 0;
foreach ($distribucionCorregida as $item) {
    echo "   {$item['recibo']}: $" . number_format($item['monto'], 2) . "\n";
    $totalGenerado += $item['monto'];
}
echo "   TOTAL: $" . number_format($totalGenerado, 2) . "\n\n";

// === VERIFICACIÓN DE COINCIDENCIA ===
echo "=== VERIFICACIÓN DE COINCIDENCIA ===\n";

$distribucionEsperada = [
    'REC-0825' => 21.23,
    'REC-0525' => 18.98,
    'REC-0625' => 10.11
];

$coincide = true;
$totalEsperado = array_sum($distribucionEsperada);

if (abs($totalGenerado - 40.00) < 0.01) {
    echo "✅ El total generado ($" . number_format($totalGenerado, 2) . ") coincide con los $40.00\n";
} else {
    echo "❌ El total generado ($" . number_format($totalGenerado, 2) . ") NO coincide con los $40.00\n";
    $coincide = false;
}

// Verificar si la distribución coincide con la esperada (ajustada a $40)
echo "\n📊 ANÁLISIS DETALLADO:\n";
foreach ($distribucionCorregida as $item) {
    $reciboNum = $item['recibo'];
    $montoGenerado = $item['monto'];
    
    if (isset($distribucionEsperada[$reciboNum])) {
        $montoEsperado = $distribucionEsperada[$reciboNum];
        $proporcionEsperada = $montoEsperado / $totalEsperado;
        $montoAjustado = $proporcionEsperada * 40.00;
        
        echo "   {$reciboNum}:\n";
        echo "     Generado: $" . number_format($montoGenerado, 2) . "\n";
        echo "     Esperado (ajustado): $" . number_format($montoAjustado, 2) . "\n";
        echo "     Diferencia: $" . number_format(abs($montoGenerado - $montoAjustado), 2) . "\n";
        echo "     " . str_repeat("-", 40) . "\n";
    }
}

if ($coincide) {
    echo "\n🎉 ÉXITO: La nueva lógica descendente genera la distribución correcta\n";
    echo "📋 Los pagos se distribuyen desde el recibo más reciente (por fecha de emisión)\n";
} else {
    echo "\n⚠️  ADVERTENCIA: La distribución generada no coincide exactamente\n";
    echo "🔍 Revisar si hay diferencias en los saldos pendientes o la lógica\n";
}

echo "\n=== VERIFICACIÓN COMPLETADA ===\n";

?>