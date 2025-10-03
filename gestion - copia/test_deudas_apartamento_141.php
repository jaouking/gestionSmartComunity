<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use App\Models\Pago;

echo "=== PRUEBA DE VISTA DEUDAS APARTAMENTO 141 ===\n\n";

// Simular la lógica del controlador DeudaController
$numeroApartamento = 141;

// Obtener apartamentos que tienen pagos
$apartamentos = Apartamento::whereHas('pagos')
    ->with(['pagos.reciboGastoComun'])
    ->get();

echo "Total de apartamentos con pagos: {$apartamentos->count()}\n\n";

// Filtrar por apartamento 141
$apartamento141 = $apartamentos->where('numero', $numeroApartamento)->first();

if (!$apartamento141) {
    echo "No se encontró el apartamento 141 con pagos asociados.\n";
    exit;
}

echo "Apartamento encontrado: {$apartamento141->numero}\n";
echo "Propietario: {$apartamento141->propietario}\n\n";

// Obtener recibos activos y vencidos con pagos
$recibosActivos = ReciboGastoComun::where('estado', 'activo')
    ->whereHas('pagos')
    ->orderBy('fecha_emision', 'desc')
    ->get();
    
$recibosVencidos = ReciboGastoComun::where('estado', 'vencido')
    ->whereHas('pagos')
    ->orderBy('fecha_emision', 'asc')
    ->get();

echo "Recibos activos con pagos: {$recibosActivos->count()}\n";
echo "Recibos vencidos con pagos: {$recibosVencidos->count()}\n\n";

// Combinar recibos
$todosRecibos = $recibosActivos->merge($recibosVencidos);

echo "Total de recibos con pagos: {$todosRecibos->count()}\n\n";

// Procesar datos como en el controlador
$datosDeuda = [];

foreach ($apartamentos as $apartamento) {
    if ($numeroApartamento && $apartamento->numero != $numeroApartamento) {
        continue;
    }
    
    foreach ($todosRecibos as $recibo) {
        // Verificar si este apartamento tiene pagos para este recibo
        $pagosApartamento = $apartamento->pagos->where('recibo_gasto_comun_id', $recibo->id);
        
        if ($pagosApartamento->isEmpty()) {
            continue;
        }
        
        // Calcular monto pagado confirmado
        $montoPagado = $pagosApartamento->where('estado', 'confirmado')->sum('monto_pagado');
        
        // Calcular saldo actual
        $saldoActual = $recibo->total_recibo - $montoPagado;
        
        // Obtener fecha de pago más reciente
        $fechaPago = $pagosApartamento->where('estado', 'confirmado')
            ->where('monto_pagado', '>', 0)
            ->max('fecha_pago');
        
        $datosDeuda[] = [
            'propietario' => $apartamento->propietario,
            'numero_apartamento' => $apartamento->numero,
            'numero_recibo' => $recibo->numero_recibo,
            'fecha_facturacion' => $recibo->fecha_emision,
            'monto_facturado' => $recibo->total_recibo,
            'monto_pagado' => $montoPagado,
            'fecha_pago' => $fechaPago,
            'saldo_actual' => $saldoActual,
            'apartamento_id' => $apartamento->id,
            'recibo_id' => $recibo->id,
            'estado_recibo' => $recibo->estado
        ];
    }
}

echo "=== DATOS DE DEUDA PARA APARTAMENTO 141 ===\n\n";

foreach ($datosDeuda as $dato) {
    echo "Recibo: {$dato['numero_recibo']}\n";
    echo "Estado: {$dato['estado_recibo']}\n";
    echo "Fecha facturación: {$dato['fecha_facturacion']}\n";
    echo "Monto facturado: {$dato['monto_facturado']}\n";
    echo "Monto pagado: {$dato['monto_pagado']}\n";
    echo "Saldo actual: {$dato['saldo_actual']}\n";
    echo "Fecha pago: " . ($dato['fecha_pago'] ?: 'Sin pago') . "\n";
    echo "---\n";
}

echo "\nTotal de registros para apartamento 141: " . count($datosDeuda) . "\n";

echo "\n=== FIN DE LA PRUEBA ===\n";
?>