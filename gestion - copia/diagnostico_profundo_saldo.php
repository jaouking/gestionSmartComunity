<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use App\Models\Pago;

echo "=== DIAGNOSTICO PROFUNDO DEL SALDO PENDIENTE ===\n\n";

// 1. Verificar la relacion entre recibos y pagos
echo "1. ANALISIS DE RECIBOS Y PAGOS:\n";
$totalRecibos = ReciboGastoComun::count();
$totalPagos = Pago::count();
$pagosConfirmados = Pago::where('estado', 'confirmado')->count();
$pagosPendientes = Pago::where('estado', 'pendiente_confirmacion')->count();
$pagosRechazados = Pago::where('estado', 'rechazado')->count();

echo "Total recibos: {$totalRecibos}\n";
echo "Total pagos: {$totalPagos}\n";
echo "Pagos confirmados: {$pagosConfirmados}\n";
echo "Pagos pendientes: {$pagosPendientes}\n";
echo "Pagos rechazados: {$pagosRechazados}\n";

// 2. Verificar montos
echo "\n2. ANALISIS DE MONTOS:\n";
$totalRecibosEmitidos = ReciboGastoComun::sum('total_recibo');
$totalPagosConfirmados = Pago::where('estado', 'confirmado')->sum('monto_pagado');
$totalPagosPendientes = Pago::where('estado', 'pendiente_confirmacion')->sum('monto_pagado');

echo "Total recibos emitidos: $" . number_format($totalRecibosEmitidos, 2) . "\n";
echo "Total pagos confirmados: $" . number_format($totalPagosConfirmados, 2) . "\n";
echo "Total pagos pendientes: $" . number_format($totalPagosPendientes, 2) . "\n";

// 3. Verificar si hay pagos sin recibo asociado
echo "\n3. VERIFICACION DE INTEGRIDAD:\n";
$pagosHuerfanos = Pago::whereDoesntHave('reciboGastoComun')->count();
echo "Pagos sin recibo asociado: {$pagosHuerfanos}\n";

// 4. Verificar si hay recibos duplicados o problemas
echo "\n4. VERIFICACION DE RECIBOS:\n";
$recibosActivos = ReciboGastoComun::where('estado', 'activo')->count();
$recibosVencidos = ReciboGastoComun::where('estado', 'vencido')->count();
echo "Recibos activos: {$recibosActivos}\n";
echo "Recibos vencidos: {$recibosVencidos}\n";

// 5. Verificar algunos pagos con montos altos
echo "\n5. PAGOS CON MONTOS ALTOS (posibles problemas):\n";
$pagosAltos = Pago::where('monto_pagado', '>', 100)
    ->where('estado', 'confirmado')
    ->with(['apartamento', 'reciboGastoComun'])
    ->orderBy('monto_pagado', 'desc')
    ->take(10)
    ->get();

foreach ($pagosAltos as $pago) {
    echo "Pago ID {$pago->id}: Apartamento {$pago->apartamento->numero} - Monto $" . number_format($pago->monto_pagado, 2);
    if ($pago->reciboGastoComun) {
        echo " - Recibo {$pago->reciboGastoComun->numero_recibo} (Total: $" . number_format($pago->reciboGastoComun->total_recibo, 2) . ")";
    } else {
        echo " - SIN RECIBO ASOCIADO";
    }
    echo "\n";
}

// 6. Calcular saldo usando solo recibos asignados
echo "\n6. CALCULO ALTERNATIVO DEL SALDO:\n";
$saldoAlternativo = 0;
$apartamentos = Apartamento::all();

foreach ($apartamentos as $apartamento) {
    // Solo recibos que tienen pagos asignados (aunque sean $0)
    $recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', '!=', 'rechazado');
    })->get();
    
    foreach ($recibosAsignados as $recibo) {
        $totalPagado = Pago::where('apartamento_id', $apartamento->id)
            ->where('recibo_gasto_comun_id', $recibo->id)
            ->where('estado', 'confirmado')
            ->sum('monto_pagado');
        
        $saldoRecibo = max(0, $recibo->total_recibo - $totalPagado);
        $saldoAlternativo += $saldoRecibo;
    }
}

echo "Saldo calculado por apartamentos (metodo actual): $" . number_format($apartamentos->sum('saldo_pendiente'), 2) . "\n";
echo "Saldo calculado alternativo: $" . number_format($saldoAlternativo, 2) . "\n";

// 7. Verificar si el problema esta en la asignacion de recibos
echo "\n7. VERIFICACION DE ASIGNACION DE RECIBOS:\n";
$totalRecibosConPagos = ReciboGastoComun::whereHas('pagos')->count();
$totalRecibosConPagosNoRechazados = ReciboGastoComun::whereHas('pagos', function($query) {
    $query->where('estado', '!=', 'rechazado');
})->count();

echo "Recibos con pagos asignados: {$totalRecibosConPagos}\n";
echo "Recibos con pagos no rechazados: {$totalRecibosConPagosNoRechazados}\n";

// 8. Conclusion
echo "\n=== CONCLUSION ===\n";
if ($totalPagosConfirmados > $totalRecibosEmitidos) {
    echo "❌ PROBLEMA CRITICO: Hay mas dinero en pagos confirmados que en recibos emitidos.\n";
    echo "   Esto indica que hay pagos duplicados o mal registrados.\n";
} else {
    echo "✅ La relacion entre recibos y pagos es logica.\n";
}

if (abs($apartamentos->sum('saldo_pendiente') - $saldoAlternativo) > 0.01) {
    echo "❌ Hay inconsistencia en el metodo de calculo del saldo pendiente.\n";
} else {
    echo "✅ El metodo de calculo del saldo pendiente es consistente.\n";
}