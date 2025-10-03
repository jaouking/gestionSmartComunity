<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== INVESTIGACIÓN: PROBLEMA PAGO GLOBAL $40 APARTAMENTO 41 ===\n\n";

// 1. Verificar apartamento 41
$apartamento41 = Apartamento::where('numero', 41)->first();
if ($apartamento41) {
    echo "✅ Apartamento 41 encontrado (ID: {$apartamento41->id}) - {$apartamento41->propietario}\n\n";
} else {
    echo "❌ Apartamento 41 no encontrado\n\n";
}

// 2. Buscar todos los pagos que contengan '40' en el monto
echo "=== BÚSQUEDA DE PAGOS RELACIONADOS CON $40 ===\n";
$pagosRelacionados = Pago::where('monto_pagado', 'LIKE', '%40%')
    ->orWhere('monto_pagado', 40)
    ->orWhere('monto_pagado', 40.00)
    ->orderBy('created_at', 'desc')
    ->get();

echo "Pagos encontrados con monto relacionado a 40: {$pagosRelacionados->count()}\n\n";

foreach ($pagosRelacionados as $pago) {
    $apartamento = Apartamento::find($pago->apartamento_id);
    echo "💰 Pago ID: {$pago->id}\n";
    echo "   🏠 Apartamento: " . ($apartamento ? $apartamento->numero : 'N/A') . " (ID: {$pago->apartamento_id})\n";
    echo "   👤 Propietario: " . ($apartamento ? $apartamento->propietario : 'N/A') . "\n";
    echo "   💵 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
    echo "   📅 Fecha: {$pago->fecha_pago}\n";
    echo "   🔄 Estado: {$pago->estado}\n";
    echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
    echo "   📝 Observaciones: {$pago->observaciones}\n";
    echo "   📅 Creado: {$pago->created_at}\n";
    echo "   " . str_repeat("-", 60) . "\n";
}

// 3. Buscar pagos globales recientes (últimos 30 días)
echo "\n=== PAGOS GLOBALES RECIENTES (ÚLTIMOS 30 DÍAS) ===\n";
$pagosGlobalesRecientes = Pago::whereNull('recibo_gasto_comun_id')
    ->where('created_at', '>=', now()->subDays(30))
    ->orderBy('created_at', 'desc')
    ->get();

echo "Pagos globales recientes: {$pagosGlobalesRecientes->count()}\n\n";

foreach ($pagosGlobalesRecientes as $pago) {
    $apartamento = Apartamento::find($pago->apartamento_id);
    echo "🌐 Pago Global ID: {$pago->id}\n";
    echo "   🏠 Apartamento: " . ($apartamento ? $apartamento->numero : 'N/A') . " (ID: {$pago->apartamento_id})\n";
    echo "   👤 Propietario: " . ($apartamento ? $apartamento->propietario : 'N/A') . "\n";
    echo "   💵 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
    echo "   📅 Fecha: {$pago->fecha_pago}\n";
    echo "   🔄 Estado: {$pago->estado}\n";
    echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
    echo "   📝 Observaciones: {$pago->observaciones}\n";
    echo "   📅 Creado: {$pago->created_at}\n";
    echo "   " . str_repeat("-", 60) . "\n";
}

// 4. Buscar en observaciones cualquier mención de '40' o 'apartamento 41'
echo "\n=== BÚSQUEDA EN OBSERVACIONES ===\n";
$pagosConObservaciones = Pago::where('observaciones', 'LIKE', '%40%')
    ->orWhere('observaciones', 'LIKE', '%apartamento 41%')
    ->orWhere('observaciones', 'LIKE', '%apt 41%')
    ->orderBy('created_at', 'desc')
    ->get();

echo "Pagos con observaciones relacionadas: {$pagosConObservaciones->count()}\n\n";

foreach ($pagosConObservaciones as $pago) {
    $apartamento = Apartamento::find($pago->apartamento_id);
    echo "📝 Pago ID: {$pago->id}\n";
    echo "   🏠 Apartamento: " . ($apartamento ? $apartamento->numero : 'N/A') . " (ID: {$pago->apartamento_id})\n";
    echo "   💵 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
    echo "   📅 Fecha: {$pago->fecha_pago}\n";
    echo "   🔄 Estado: {$pago->estado}\n";
    echo "   📝 Observaciones: {$pago->observaciones}\n";
    echo "   📅 Creado: {$pago->created_at}\n";
    echo "   " . str_repeat("-", 60) . "\n";
}

// 5. Verificar si hay algún problema con la distribución automática
echo "\n=== ANÁLISIS DE DISTRIBUCIÓN AUTOMÁTICA ===\n";

if ($apartamento41) {
    // Simular la lógica del createGlobal para el apartamento 41
    echo "Simulando lógica de distribución para apartamento 41...\n";
    
    // Obtener recibos asignados al apartamento
    $recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento41) {
            $query->where('apartamento_id', $apartamento41->id)
                  ->where('estado', '!=', 'rechazado');
        })
        ->whereIn('estado', ['activo', 'vencido'])
        ->orderBy('fecha_vencimiento', 'asc')
        ->get();
    
    echo "Recibos asignados al apartamento 41: {$recibosAsignados->count()}\n";
    
    $totalPendiente = 0;
    foreach ($recibosAsignados as $recibo) {
        $totalPagado = Pago::where('apartamento_id', $apartamento41->id)
            ->where('recibo_gasto_comun_id', $recibo->id)
            ->where('estado', 'confirmado')
            ->sum('monto_pagado');
        
        $saldoPendiente = $recibo->total_recibo - $totalPagado;
        
        if ($saldoPendiente > 0) {
            echo "   📋 {$recibo->numero_recibo}: Pendiente $" . number_format($saldoPendiente, 2) . "\n";
            $totalPendiente += $saldoPendiente;
        }
    }
    
    echo "💰 Total pendiente apartamento 41: $" . number_format($totalPendiente, 2) . "\n";
    
    if ($totalPendiente >= 40) {
        echo "✅ El apartamento 41 tiene suficiente deuda para recibir un pago global de $40\n";
    } else {
        echo "⚠️  El apartamento 41 tiene menos deuda que $40 - posible problema de distribución\n";
    }
}

echo "\n=== INVESTIGACIÓN COMPLETADA ===\n";
echo "\n💡 RECOMENDACIONES:\n";
echo "1. Verificar si el pago de $40 fue registrado en otro apartamento por error\n";
echo "2. Revisar los logs de pagos globales recientes\n";
echo "3. Verificar si hay algún pago pendiente de confirmación\n";
echo "4. Revisar la lógica de distribución automática del PagoController\n";

?>