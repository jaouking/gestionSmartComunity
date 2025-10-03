<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== VERIFICAR OBSERVACIONES APARTAMENTO 141 ===\n\n";

// Apartamento 141 tiene ID 86
$apartamentoId = 86;

echo "Pagos del apartamento 141 (ID: {$apartamentoId}):\n\n";

$pagos = Pago::where('apartamento_id', $apartamentoId)
    ->with('reciboGastoComun')
    ->orderBy('recibo_gasto_comun_id')
    ->get();

foreach($pagos as $pago) {
    $recibo = $pago->reciboGastoComun;
    echo "Recibo ID: {$pago->recibo_gasto_comun_id}";
    if ($recibo) {
        echo " ({$recibo->numero_recibo})";
    }
    echo "\n";
    echo "Observaciones: {$pago->observaciones}\n";
    echo "Estado: {$pago->estado}\n";
    echo "Monto: {$pago->monto_pagado}\n";
    echo "---\n";
}

echo "\n=== VERIFICAR FILTROS DEL CONTROLADOR ===\n\n";

// Verificar qué recibos pasan el filtro actual
$recibosActivos = ReciboGastoComun::where('estado', 'activo')
    ->whereHas('pagos', function($query) {
        $query->where(function($subQuery) {
            $subQuery->where('observaciones', 'like', '%Asignación manual%')
                     ->orWhere('observaciones', 'like', '%Pago global distribuido automáticamente%')
                     ->orWhere('observaciones', 'like', '%Recibo asignado automáticamente%');
        });
    })
    ->get();

$recibosVencidos = ReciboGastoComun::where('estado', 'vencido')
    ->whereHas('pagos', function($query) {
        $query->where(function($subQuery) {
            $subQuery->where('observaciones', 'like', '%Asignación manual%')
                     ->orWhere('observaciones', 'like', '%Pago global distribuido automáticamente%')
                     ->orWhere('observaciones', 'like', '%Recibo asignado automáticamente%');
        });
    })
    ->get();

echo "Recibos activos que pasan el filtro: {$recibosActivos->count()}\n";
foreach($recibosActivos as $recibo) {
    echo "- {$recibo->numero_recibo} (ID: {$recibo->id})\n";
}

echo "\nRecibos vencidos que pasan el filtro: {$recibosVencidos->count()}\n";
foreach($recibosVencidos as $recibo) {
    echo "- {$recibo->numero_recibo} (ID: {$recibo->id})\n";
}

echo "\n=== TODOS LOS RECIBOS DEL APARTAMENTO 141 ===\n\n";

// Obtener todos los recibos asociados al apartamento 141
$todosRecibos = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamentoId) {
        $query->where('apartamento_id', $apartamentoId);
    })
    ->with(['pagos' => function($query) use ($apartamentoId) {
        $query->where('apartamento_id', $apartamentoId);
    }])
    ->get();

echo "Total de recibos asociados al apartamento 141: {$todosRecibos->count()}\n\n";

foreach($todosRecibos as $recibo) {
    echo "Recibo: {$recibo->numero_recibo} (ID: {$recibo->id})\n";
    echo "Estado: {$recibo->estado}\n";
    echo "Total: {$recibo->total_recibo}\n";
    echo "Pagos asociados:\n";
    
    foreach($recibo->pagos as $pago) {
        echo "  - Monto: {$pago->monto_pagado}, Estado: {$pago->estado}\n";
        echo "    Observaciones: {$pago->observaciones}\n";
    }
    echo "\n";
}

echo "=== FIN DE LA VERIFICACIÓN ===\n";
?>