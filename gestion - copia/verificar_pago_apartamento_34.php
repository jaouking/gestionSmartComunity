<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== VERIFICACIÓN PAGO GLOBAL APARTAMENTO 34 ===\n\n";

// Buscar apartamento 34
$apartamento34 = Apartamento::where('numero', 34)->first();

if (!$apartamento34) {
    echo "❌ Apartamento 34 no encontrado\n";
    exit;
}

echo "✅ Apartamento 34: {$apartamento34->numero} - {$apartamento34->propietario}\n\n";

// Buscar pagos globales de $50
echo "=== PAGOS GLOBALES DE $50 ===\n";
$pagosGlobales50 = Pago::where('apartamento_id', $apartamento34->id)
    ->whereNull('recibo_gasto_comun_id')
    ->where('monto_pagado', 50.00)
    ->get();

echo "Pagos globales de $50 encontrados: {$pagosGlobales50->count()}\n\n";

if ($pagosGlobales50->count() > 0) {
    foreach ($pagosGlobales50 as $pago) {
        echo "📋 Pago ID: {$pago->id}\n";
        echo "   💰 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n";
        echo "   🔄 Estado: {$pago->estado}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        echo "   📝 Observaciones: {$pago->observaciones}\n";
        echo "   📅 Creado: {$pago->created_at}\n\n";
    }
} else {
    echo "❌ No se encontraron pagos globales de $50\n\n";
}

// Buscar TODOS los pagos globales del apartamento 34
echo "=== TODOS LOS PAGOS GLOBALES APARTAMENTO 34 ===\n";
$todosLosGlobales = Pago::where('apartamento_id', $apartamento34->id)
    ->whereNull('recibo_gasto_comun_id')
    ->orderBy('created_at', 'desc')
    ->get();

echo "Total pagos globales: {$todosLosGlobales->count()}\n\n";

if ($todosLosGlobales->count() > 0) {
    foreach ($todosLosGlobales as $pago) {
        echo "📋 Pago ID: {$pago->id} - $" . number_format($pago->monto_pagado, 2) . " - {$pago->estado}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n\n";
    }
}

// Verificar cómo se calcula el saldo en la vista de deudas
echo "=== SIMULACIÓN VISTA DE DEUDAS ===\n";

// Obtener recibos con pagos del apartamento 34
$apartamento34->load(['pagos.reciboGastoComun']);

$recibosConPagos = $apartamento34->pagos
    ->where('estado', '!=', 'rechazado')
    ->pluck('recibo_gasto_comun_id')
    ->unique()
    ->filter(); // Remover nulls

echo "Recibos con pagos (excluyendo rechazados y globales): {$recibosConPagos->count()}\n";

if ($recibosConPagos->count() > 0) {
    $recibos = ReciboGastoComun::whereIn('id', $recibosConPagos)
        ->whereIn('estado', ['activo', 'vencido'])
        ->orderBy('fecha_emision', 'desc')
        ->get();
    
    echo "Recibos que aparecerán en la vista: {$recibos->count()}\n\n";
    
    foreach ($recibos as $recibo) {
        $pagosTotales = $apartamento34->pagos
            ->where('recibo_gasto_comun_id', $recibo->id)
            ->where('estado', 'confirmado')
            ->sum('monto_pagado');
        
        $saldoPendiente = $recibo->total_recibo - $pagosTotales;
        
        echo "📋 {$recibo->numero_recibo}\n";
        echo "   💰 Total: $" . number_format($recibo->total_recibo, 2) . "\n";
        echo "   💳 Pagado: $" . number_format($pagosTotales, 2) . "\n";
        echo "   🔄 Pendiente: $" . number_format($saldoPendiente, 2) . "\n\n";
    }
} else {
    echo "❌ No hay recibos específicos con pagos para mostrar en la vista\n\n";
}

// Calcular crédito global total
$creditoGlobalTotal = Pago::where('apartamento_id', $apartamento34->id)
    ->whereNull('recibo_gasto_comun_id')
    ->where('estado', 'confirmado')
    ->sum('monto_pagado');

echo "💰 CRÉDITO GLOBAL TOTAL: $" . number_format($creditoGlobalTotal, 2) . "\n";

echo "\n=== CONCLUSIÓN ===\n";
if ($creditoGlobalTotal > 0) {
    echo "✅ El apartamento 34 tiene un crédito global de $" . number_format($creditoGlobalTotal, 2) . "\n";
    echo "⚠️  Los pagos globales NO aparecen en la vista de deudas porque no están asociados a recibos específicos\n";
    echo "💡 Para que se refleje, el pago debe ser distribuido a recibos específicos\n";
} else {
    echo "❌ No hay crédito global para el apartamento 34\n";
}