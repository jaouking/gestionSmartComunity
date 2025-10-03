<?php

require_once __DIR__ . '/vendor/autoload.php';

// Configurar la aplicación Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Simular una request HTTP
$request = Illuminate\Http\Request::create('/deudas', 'GET', [
    'numero_apartamento' => '141',
    'nombre_propietario' => '',
    'estado_deuda' => '',
    'numero_recibo' => ''
]);

$app->instance('request', $request);

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;

echo "=== VERIFICACIÓN FINAL - APARTAMENTO 141 ===\n\n";

// Obtener apartamentos con pagos
$apartamentos = Apartamento::with(['pagos' => function($query) {
    $query->where('estado', 'confirmado');
}])->whereHas('pagos')->get();

echo "Total apartamentos con pagos: " . $apartamentos->count() . "\n";

// Filtrar apartamento 141
$apartamento141 = $apartamentos->where('numero', '141')->first();

if (!$apartamento141) {
    echo "ERROR: No se encontró el apartamento 141 con pagos\n";
    exit;
}

echo "Apartamento 141 encontrado - Propietario: {$apartamento141->propietario}\n";
echo "Pagos asociados: " . $apartamento141->pagos->count() . "\n\n";

// Obtener recibos con pagos
$recibos = ReciboGastoComun::whereHas('pagos')->get();
echo "Total recibos con pagos: " . $recibos->count() . "\n\n";

// Simular la lógica del controlador actualizada
$datosDeuda = [];

foreach ($recibos as $recibo) {
    // Verificar si hay pagos asociados a este recibo para este apartamento
    $pagosAsociados = $apartamento141->pagos
        ->where('recibo_gasto_comun_id', $recibo->id);
    
    // Solo procesar si hay pagos asociados
    if ($pagosAsociados->isEmpty()) {
        continue;
    }
    
    // Buscar pagos confirmados de este apartamento para este recibo
    $pagosConfirmados = $apartamento141->pagos
        ->where('recibo_gasto_comun_id', $recibo->id)
        ->where('estado', 'confirmado');
    
    $montoPagado = $pagosConfirmados->sum('monto_pagado');
    $saldoActual = $recibo->total_recibo - $montoPagado;
    
    // Obtener la fecha del último pago para este recibo
    $ultimoPago = $pagosConfirmados->sortByDesc('fecha_pago')->first();
    $fechaPago = $ultimoPago ? $ultimoPago->fecha_pago : null;
    
    $datosDeuda[] = [
        'apartamento_id' => $apartamento141->id,
        'recibo_id' => $recibo->id,
        'nombre_propietario' => $apartamento141->propietario,
        'numero_apartamento' => $apartamento141->numero,
        'numero_recibo' => $recibo->numero_recibo,
        'fecha_facturacion' => $recibo->fecha_emision,
        'monto_facturado' => $recibo->total_recibo,
        'monto_pagado' => $montoPagado,
        'fecha_pago' => $fechaPago,
        'saldo_actual' => $saldoActual,
        'tiene_deuda' => $saldoActual > 0,
        'esta_vencido' => $recibo->estaVencido() && $saldoActual > 0
    ];
}

echo "=== RESULTADOS PARA APARTAMENTO 141 ===\n";
echo "Total registros encontrados: " . count($datosDeuda) . "\n\n";

foreach ($datosDeuda as $dato) {
    echo "Recibo: {$dato['numero_recibo']}\n";
    echo "  - Fecha facturación: {$dato['fecha_facturacion']->format('d/m/Y')}\n";
    echo "  - Monto facturado: $" . number_format($dato['monto_facturado'], 2) . "\n";
    echo "  - Monto pagado: $" . number_format($dato['monto_pagado'], 2) . "\n";
    echo "  - Saldo actual: $" . number_format($dato['saldo_actual'], 2) . "\n";
    echo "  - Fecha pago: " . ($dato['fecha_pago'] ? $dato['fecha_pago']->format('d/m/Y') : 'Sin pago') . "\n";
    echo "  - Estado: " . ($dato['saldo_actual'] > 0 ? 'PENDIENTE' : 'PAGADO') . "\n\n";
}

echo "=== VERIFICACIÓN COMPLETADA ===\n";