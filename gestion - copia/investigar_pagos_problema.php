<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use App\Models\Pago;

echo "=== INVESTIGACION DE PAGOS CONFIRMADOS ===\n\n";

// Obtener todos los pagos confirmados
$pagosConfirmados = Pago::where('estado', 'confirmado')
    ->with(['apartamento', 'reciboGastoComun'])
    ->orderBy('monto_pagado', 'desc')
    ->get();

echo "Total pagos confirmados: " . $pagosConfirmados->count() . "\n";
echo "Suma total: $" . number_format($pagosConfirmados->sum('monto_pagado'), 2) . "\n\n";

// Agrupar por monto para detectar patrones
echo "=== DISTRIBUCION POR MONTOS ===\n";
$montosCounts = $pagosConfirmados->groupBy('monto_pagado')->map(function($group) {
    return $group->count();
})->sortByDesc(function($count) {
    return $count;
});

foreach ($montosCounts->take(10) as $monto => $count) {
    echo "Monto $" . number_format($monto, 2) . ": {$count} pagos\n";
}

// Verificar si hay pagos con monto 0 o negativos
echo "\n=== PAGOS ANOMALOS ===\n";
$pagosCero = $pagosConfirmados->where('monto_pagado', 0)->count();
$pagosNegativos = $pagosConfirmados->where('monto_pagado', '<', 0)->count();
echo "Pagos con monto 0: {$pagosCero}\n";
echo "Pagos con monto negativo: {$pagosNegativos}\n";

// Verificar pagos por apartamento
echo "\n=== PAGOS POR APARTAMENTO (Top 10) ===\n";
$pagosPorApartamento = $pagosConfirmados->groupBy('apartamento_id')->map(function($group) {
    return [
        'apartamento' => $group->first()->apartamento ? $group->first()->apartamento->numero : 'N/A',
        'propietario' => $group->first()->apartamento ? $group->first()->apartamento->propietario : 'N/A',
        'total_pagos' => $group->count(),
        'suma_pagos' => $group->sum('monto_pagado')
    ];
})->sortByDesc('suma_pagos');

foreach ($pagosPorApartamento->take(10) as $apartamentoId => $data) {
    echo "Apartamento {$data['apartamento']} ({$data['propietario']}): {$data['total_pagos']} pagos, $" . number_format($data['suma_pagos'], 2) . "\n";
}

// Verificar si hay pagos duplicados
echo "\n=== DETECCION DE POSIBLES DUPLICADOS ===\n";
$posiblesDuplicados = $pagosConfirmados->groupBy(function($pago) {
    return $pago->apartamento_id . '_' . $pago->recibo_gasto_comun_id . '_' . $pago->monto_pagado;
})->filter(function($group) {
    return $group->count() > 1;
});

if ($posiblesDuplicados->count() > 0) {
    echo "Se encontraron " . $posiblesDuplicados->count() . " grupos de posibles pagos duplicados:\n";
    foreach ($posiblesDuplicados as $key => $group) {
        $primerPago = $group->first();
        echo "  Apartamento {$primerPago->apartamento->numero}, Recibo " . ($primerPago->reciboGastoComun ? $primerPago->reciboGastoComun->numero_recibo : 'N/A') . ", Monto $" . number_format($primerPago->monto_pagado, 2) . " - {$group->count()} pagos\n";
    }
} else {
    echo "No se encontraron pagos duplicados obvios.\n";
}

// Verificar fechas de pagos
echo "\n=== ANALISIS POR FECHAS ===\n";
$pagosPorMes = $pagosConfirmados->groupBy(function($pago) {
    return $pago->created_at->format('Y-m');
})->map(function($group) {
    return [
        'count' => $group->count(),
        'suma' => $group->sum('monto_pagado')
    ];
})->sortByDesc('suma');

foreach ($pagosPorMes->take(10) as $mes => $data) {
    echo "Mes {$mes}: {$data['count']} pagos, $" . number_format($data['suma'], 2) . "\n";
}

// Verificar el apartamento con mas pagos
echo "\n=== DETALLE DEL APARTAMENTO CON MAS PAGOS ===\n";
$apartamentoConMasPagos = $pagosPorApartamento->first();
if ($apartamentoConMasPagos) {
    $apartamentoId = $pagosPorApartamento->keys()->first();
    $pagosDetalle = $pagosConfirmados->where('apartamento_id', $apartamentoId);
    
    echo "Apartamento: {$apartamentoConMasPagos['apartamento']} ({$apartamentoConMasPagos['propietario']})\n";
    echo "Total pagos: {$apartamentoConMasPagos['total_pagos']}\n";
    echo "Suma total: $" . number_format($apartamentoConMasPagos['suma_pagos'], 2) . "\n\n";
    
    echo "Detalle de pagos:\n";
    foreach ($pagosDetalle->take(10) as $pago) {
        echo "  ID {$pago->id}: $" . number_format($pago->monto_pagado, 2) . " - Recibo " . ($pago->reciboGastoComun ? $pago->reciboGastoComun->numero_recibo : 'N/A') . " - {$pago->created_at->format('Y-m-d H:i')}\n";
    }
    
    if ($pagosDetalle->count() > 10) {
        echo "  ... y " . ($pagosDetalle->count() - 10) . " pagos mas\n";
    }
}

echo "\n=== CONCLUSION ===\n";
echo "El problema parece estar en que hay $" . number_format($pagosConfirmados->sum('monto_pagado') - ReciboGastoComun::sum('total_recibo'), 2) . " de mas en pagos confirmados.\n";
echo "Esto podria deberse a:\n";
echo "1. Pagos duplicados\n";
echo "2. Pagos mal registrados\n";
echo "3. Problema en la logica de confirmacion de pagos\n";
echo "4. Recibos eliminados pero pagos mantenidos\n";