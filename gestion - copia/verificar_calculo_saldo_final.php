<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use App\Models\Pago;

echo "=== VERIFICACION FINAL DEL CALCULO DE SALDO ===\n\n";

// Verificar el apartamento 13 que tiene muchos pagos
echo "1. ANALISIS DETALLADO DEL APARTAMENTO 13:\n";
$apartamento13 = Apartamento::where('numero', '13')->first();
if ($apartamento13) {
    echo "Apartamento: {$apartamento13->numero} ({$apartamento13->propietario})\n";
    echo "Saldo pendiente (metodo): $" . number_format($apartamento13->saldo_pendiente, 2) . "\n\n";
    
    // Obtener todos los recibos asignados
    $recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento13) {
        $query->where('apartamento_id', $apartamento13->id)
              ->where('estado', '!=', 'rechazado');
    })->get();
    
    echo "Recibos asignados: {$recibosAsignados->count()}\n";
    
    $saldoManual = 0;
    foreach ($recibosAsignados as $recibo) {
        $pagosRecibo = Pago::where('apartamento_id', $apartamento13->id)
            ->where('recibo_gasto_comun_id', $recibo->id)
            ->where('estado', 'confirmado')
            ->get();
        
        $totalPagado = $pagosRecibo->sum('monto_pagado');
        $saldoRecibo = max(0, $recibo->total_recibo - $totalPagado);
        $saldoManual += $saldoRecibo;
        
        echo "  Recibo {$recibo->numero_recibo}: Total $" . number_format($recibo->total_recibo, 2);
        echo " - Pagos: {$pagosRecibo->count()} (Total: $" . number_format($totalPagado, 2) . ")";
        echo " = Saldo: $" . number_format($saldoRecibo, 2) . "\n";
        
        if ($pagosRecibo->count() > 1) {
            echo "    PAGOS MULTIPLES DETECTADOS:\n";
            foreach ($pagosRecibo as $pago) {
                echo "      ID {$pago->id}: $" . number_format($pago->monto_pagado, 2) . " - {$pago->created_at->format('Y-m-d H:i')}\n";
            }
        }
    }
    
    echo "\nSaldo manual calculado: $" . number_format($saldoManual, 2) . "\n";
    echo "Diferencia: $" . number_format(abs($apartamento13->saldo_pendiente - $saldoManual), 2) . "\n";
}

echo "\n2. VERIFICACION DEL METODO getSaldoPendienteAttribute:\n";
// Verificar como funciona el metodo en el modelo
$apartamento = Apartamento::find(1); // Primer apartamento
if ($apartamento) {
    echo "Apartamento de prueba: {$apartamento->numero}\n";
    
    // Simular el calculo del metodo
    $recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', '!=', 'rechazado');
    })->get();
    
    $saldoCalculado = 0;
    foreach ($recibosAsignados as $recibo) {
        $saldoRecibo = max(0, $recibo->total_recibo - $recibo->pagos()
            ->where('apartamento_id', $apartamento->id)
            ->where('estado', 'confirmado')
            ->sum('monto_pagado'));
        $saldoCalculado += $saldoRecibo;
    }
    
    echo "Saldo calculado manualmente: $" . number_format($saldoCalculado, 2) . "\n";
    echo "Saldo del metodo: $" . number_format($apartamento->saldo_pendiente, 2) . "\n";
}

echo "\n3. RESUMEN DE PROBLEMAS ENCONTRADOS:\n";

// Contar pagos duplicados por recibo
$pagosDuplicados = Pago::where('estado', 'confirmado')
    ->select('apartamento_id', 'recibo_gasto_comun_id', \DB::raw('COUNT(*) as count'), \DB::raw('SUM(monto_pagado) as total'))
    ->groupBy('apartamento_id', 'recibo_gasto_comun_id')
    ->having('count', '>', 1)
    ->get();

echo "Recibos con pagos duplicados: {$pagosDuplicados->count()}\n";
$montoExceso = 0;
foreach ($pagosDuplicados as $duplicado) {
    $recibo = ReciboGastoComun::find($duplicado->recibo_gasto_comun_id);
    $apartamento = Apartamento::find($duplicado->apartamento_id);
    
    if ($recibo && $apartamento) {
        $exceso = max(0, $duplicado->total - $recibo->total_recibo);
        $montoExceso += $exceso;
        
        if ($exceso > 0) {
            echo "  Apartamento {$apartamento->numero}, Recibo {$recibo->numero_recibo}: ";
            echo "Pagado $" . number_format($duplicado->total, 2) . " de $" . number_format($recibo->total_recibo, 2);
            echo " (Exceso: $" . number_format($exceso, 2) . ")\n";
        }
    }
}

echo "\nMonto total en exceso por pagos duplicados: $" . number_format($montoExceso, 2) . "\n";

echo "\n=== CONCLUSION FINAL ===\n";
if ($montoExceso > 0) {
    echo "❌ HAY PAGOS DUPLICADOS que causan inconsistencias.\n";
    echo "   El saldo pendiente puede estar INCORRECTAMENTE calculado debido a sobrepagos.\n";
    echo "   Recomendacion: Revisar y corregir los pagos duplicados.\n";
} else {
    echo "✅ No se detectaron sobrepagos significativos.\n";
    echo "   El calculo del saldo pendiente parece ser correcto.\n";
}

// Verificar el saldo total final
$saldoTotalSistema = Apartamento::all()->sum('saldo_pendiente');
echo "\nSaldo total del sistema: $" . number_format($saldoTotalSistema, 2) . "\n";
echo "Este es el valor que aparece en el dashboard.\n";