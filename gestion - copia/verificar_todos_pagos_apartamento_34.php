<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== TODOS LOS PAGOS DEL APARTAMENTO 34 ===\n\n";

// Buscar apartamento 34
$apartamento34 = Apartamento::where('numero', 34)->first();

if (!$apartamento34) {
    echo "❌ Apartamento 34 no encontrado\n";
    exit;
}

echo "✅ Apartamento 34: {$apartamento34->numero} - {$apartamento34->propietario}\n\n";

// Obtener TODOS los pagos del apartamento 34
$todosPagos = Pago::where('apartamento_id', $apartamento34->id)
    ->with('reciboGastoComun')
    ->orderBy('created_at', 'desc')
    ->get();

echo "Total de pagos registrados: {$todosPagos->count()}\n\n";

if ($todosPagos->count() > 0) {
    foreach ($todosPagos as $pago) {
        echo "📋 Pago ID: {$pago->id}\n";
        echo "   💰 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
        echo "   🔄 Estado: {$pago->estado}\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        echo "   📋 Recibo: " . ($pago->recibo_gasto_comun_id ? ($pago->reciboGastoComun ? $pago->reciboGastoComun->numero_recibo : 'ID: ' . $pago->recibo_gasto_comun_id) : 'PAGO GLOBAL') . "\n";
        echo "   📝 Observaciones: {$pago->observaciones}\n";
        echo "   📅 Creado: {$pago->created_at}\n";
        echo "   📅 Actualizado: {$pago->updated_at}\n";
        echo "   " . str_repeat("-", 50) . "\n\n";
    }
} else {
    echo "❌ No hay pagos registrados para el apartamento 34\n\n";
}

// Buscar pagos recientes que puedan ser el pago global de $50
echo "=== BÚSQUEDA DE PAGOS DE $50 EN TODO EL SISTEMA ===\n";
$pagos50 = Pago::where('monto_pagado', 50.00)
    ->with(['apartamento', 'reciboGastoComun'])
    ->orderBy('created_at', 'desc')
    ->limit(10)
    ->get();

echo "Pagos de $50 encontrados en el sistema: {$pagos50->count()}\n\n";

if ($pagos50->count() > 0) {
    foreach ($pagos50 as $pago) {
        $apartamentoInfo = $pago->apartamento ? "Apto {$pago->apartamento->numero} - {$pago->apartamento->propietario}" : "Apartamento no encontrado";
        $reciboInfo = $pago->reciboGastoComun ? $pago->reciboGastoComun->numero_recibo : ($pago->recibo_gasto_comun_id ? "Recibo ID: {$pago->recibo_gasto_comun_id}" : "PAGO GLOBAL");
        
        echo "📋 Pago ID: {$pago->id}\n";
        echo "   🏠 {$apartamentoInfo}\n";
        echo "   💰 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
        echo "   🔄 Estado: {$pago->estado}\n";
        echo "   📋 Recibo: {$reciboInfo}\n";
        echo "   📅 Fecha: {$pago->fecha_pago}\n";
        echo "   📄 Comprobante: {$pago->numero_comprobante}\n";
        echo "   📅 Creado: {$pago->created_at}\n";
        echo "   " . str_repeat("-", 50) . "\n\n";
    }
}

echo "=== VERIFICACIÓN DE LOGS RECIENTES ===\n";
// Buscar pagos creados en las últimas 24 horas
$pagosRecientes = Pago::where('created_at', '>=', now()->subDay())
    ->with(['apartamento', 'reciboGastoComun'])
    ->orderBy('created_at', 'desc')
    ->get();

echo "Pagos creados en las últimas 24 horas: {$pagosRecientes->count()}\n\n";

if ($pagosRecientes->count() > 0) {
    foreach ($pagosRecientes as $pago) {
        $apartamentoInfo = $pago->apartamento ? "Apto {$pago->apartamento->numero}" : "Apartamento no encontrado";
        echo "📋 {$apartamentoInfo} - $" . number_format($pago->monto_pagado, 2) . " - {$pago->estado} - {$pago->created_at}\n";
    }
    echo "\n";
}

echo "=== RECOMENDACIONES ===\n";
echo "💡 Posibles causas del problema:\n";
echo "1. El pago global de $50 no fue registrado correctamente\n";
echo "2. El pago fue registrado pero con un monto diferente\n";
echo "3. El pago fue registrado en otro apartamento por error\n";
echo "4. El pago fue eliminado o rechazado\n";
echo "5. Hay un problema en el proceso de registro de pagos globales\n\n";

echo "🔍 Acciones sugeridas:\n";
echo "1. Verificar si el pago fue registrado con un monto diferente a $50\n";
echo "2. Revisar los logs de la aplicación para errores\n";
echo "3. Intentar registrar el pago global nuevamente\n";
echo "4. Verificar que el formulario de pago global esté funcionando correctamente\n";