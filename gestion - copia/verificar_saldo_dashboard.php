<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use App\Models\Pago;

echo "=== VERIFICACION SALDO TOTAL PENDIENTE ===\n\n";

// Calcular saldo total usando el metodo del dashboard
$apartamentos = Apartamento::all();
$saldoTotalDashboard = $apartamentos->sum('saldo_pendiente');

echo "Saldo total segun dashboard: $" . number_format($saldoTotalDashboard, 2) . "\n";

// Verificar manualmente algunos apartamentos
echo "\n=== VERIFICACION MANUAL DE ALGUNOS APARTAMENTOS ===\n";

$apartamentosMuestra = Apartamento::take(3)->get();
foreach ($apartamentosMuestra as $apartamento) {
    echo "\nApartamento {$apartamento->numero} ({$apartamento->propietario}):\n";
    echo "  Saldo pendiente (metodo): $" . number_format($apartamento->saldo_pendiente, 2) . "\n";
    
    // Calcular manualmente
    $recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', '!=', 'rechazado');
    })->get();
    
    $saldoManual = 0;
    foreach ($recibosAsignados as $recibo) {
        $totalPagado = Pago::where('apartamento_id', $apartamento->id)
            ->where('recibo_gasto_comun_id', $recibo->id)
            ->where('estado', 'confirmado')
            ->sum('monto_pagado');
        
        $saldoRecibo = max(0, $recibo->total_recibo - $totalPagado);
        $saldoManual += $saldoRecibo;
        
        if ($saldoRecibo > 0) {
            echo "    Recibo {$recibo->numero_recibo}: Total $" . number_format($recibo->total_recibo, 2) . " - Pagado $" . number_format($totalPagado, 2) . " = Pendiente $" . number_format($saldoRecibo, 2) . "\n";
        }
    }
    
    echo "  Saldo manual calculado: $" . number_format($saldoManual, 2) . "\n";
    
    if (abs($apartamento->saldo_pendiente - $saldoManual) > 0.01) {
        echo "  WARNING: DIFERENCIA DETECTADA!\n";
    } else {
        echo "  OK: Calculo correcto\n";
    }
}

// Verificar totales generales
echo "\n=== VERIFICACION TOTALES GENERALES ===\n";

$totalRecibosEmitidos = ReciboGastoComun::sum('total_recibo');
$totalPagosConfirmados = Pago::where('estado', 'confirmado')->sum('monto_pagado');
$diferenciaTeorica = $totalRecibosEmitidos - $totalPagosConfirmados;

echo "Total recibos emitidos: $" . number_format($totalRecibosEmitidos, 2) . "\n";
echo "Total pagos confirmados: $" . number_format($totalPagosConfirmados, 2) . "\n";
echo "Diferencia teorica: $" . number_format($diferenciaTeorica, 2) . "\n";
echo "Saldo calculado por apartamentos: $" . number_format($saldoTotalDashboard, 2) . "\n";

if (abs($diferenciaTeorica - $saldoTotalDashboard) > 0.01) {
    echo "\nWARNING: Hay diferencia entre el calculo teorico y el calculo por apartamentos!\n";
    echo "Diferencia: $" . number_format(abs($diferenciaTeorica - $saldoTotalDashboard), 2) . "\n";
} else {
    echo "\nOK: Los calculos coinciden correctamente.\n";
}

echo "\n=== RESUMEN GENERAL ===\n";
echo "Total apartamentos: " . $apartamentos->count() . "\n";
echo "Apartamentos con saldo > 0: " . $apartamentos->filter(function($apt) { return $apt->saldo_pendiente > 0; })->count() . "\n";
echo "Saldo total pendiente: $" . number_format($saldoTotalDashboard, 2) . "\n";

echo "\n=== CONCLUSION ===\n";
if (abs($diferenciaTeorica - $saldoTotalDashboard) <= 0.01) {
    echo "✅ El saldo total pendiente en el dashboard esta CORRECTAMENTE calculado.\n";
} else {
    echo "❌ Hay inconsistencias en el calculo del saldo total pendiente.\n";
}