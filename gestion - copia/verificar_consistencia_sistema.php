<?php

require_once __DIR__ . '/vendor/autoload.php';

// Configurar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== VERIFICACIÓN DE CONSISTENCIA DEL SISTEMA ===\n\n";

// 1. Verificar apartamentos solventes
$apartamentosSolventes = Apartamento::where('estatus_financiero', 'solvente')->get();
echo "1. Apartamentos solventes: " . $apartamentosSolventes->count() . "\n";

$solventesConRecibos = 0;
foreach ($apartamentosSolventes as $apartamento) {
    $recibos = Pago::where('apartamento_id', $apartamento->id)
        ->whereIn('estado', ['activo', 'vencido', 'pagado', 'rechazado'])
        ->count();
    if ($recibos > 0) {
        $solventesConRecibos++;
    }
}
echo "   - Con recibos asignados: $solventesConRecibos ✓\n\n";

// 2. Verificar apartamentos deudores
$apartamentosDeudores = Apartamento::where('estatus_financiero', 'deudor')->get();
echo "2. Apartamentos deudores: " . $apartamentosDeudores->count() . "\n";

$deudoresSinRecibos = 0;
$deudoresConRecibosIncorrectos = 0;
foreach ($apartamentosDeudores as $apartamento) {
    $recibosActivos = Pago::where('apartamento_id', $apartamento->id)
        ->whereIn('estado', ['activo', 'vencido'])
        ->count();
    
    if ($recibosActivos == 0) {
        $deudoresSinRecibos++;
    } elseif ($recibosActivos > 3) {
        $deudoresConRecibosIncorrectos++;
    }
}
echo "   - Sin recibos activos/vencidos: $deudoresSinRecibos\n";
echo "   - Con más de 3 recibos (deberían ser morosos): $deudoresConRecibosIncorrectos\n\n";

// 3. Verificar apartamentos morosos
$apartamentosMorosos = Apartamento::where('estatus_financiero', 'moroso')->get();
echo "3. Apartamentos morosos: " . $apartamentosMorosos->count() . "\n";

$morososConPocosRecibos = 0;
foreach ($apartamentosMorosos as $apartamento) {
    $recibosActivos = Pago::where('apartamento_id', $apartamento->id)
        ->whereIn('estado', ['activo', 'vencido'])
        ->count();
    
    if ($recibosActivos <= 3) {
        $morososConPocosRecibos++;
    }
}
echo "   - Con 3 o menos recibos (deberían ser deudores): $morososConPocosRecibos\n\n";

// 4. Analizar pagos rechazados
echo "4. Análisis de pagos rechazados:\n";
$pagosRechazados = Pago::where('estado', 'rechazado')->get();
echo "   - Total pagos rechazados: " . $pagosRechazados->count() . "\n";

$rechazadosPorApartamento = [];
foreach ($pagosRechazados as $pago) {
    $apartamento = $pago->apartamento;
    if (!isset($rechazadosPorApartamento[$apartamento->estatus_financiero])) {
        $rechazadosPorApartamento[$apartamento->estatus_financiero] = 0;
    }
    $rechazadosPorApartamento[$apartamento->estatus_financiero]++;
}

foreach ($rechazadosPorApartamento as $estatus => $cantidad) {
    echo "   - En apartamentos $estatus: $cantidad\n";
}

echo "\n=== PROBLEMAS IDENTIFICADOS ===\n\n";

if ($solventesConRecibos > 0) {
    echo "❌ Apartamentos solventes con recibos asignados: $solventesConRecibos\n";
}

if ($deudoresSinRecibos > 0) {
    echo "❌ Apartamentos deudores sin recibos activos: $deudoresSinRecibos\n";
}

if ($deudoresConRecibosIncorrectos > 0) {
    echo "❌ Apartamentos deudores que deberían ser morosos: $deudoresConRecibosIncorrectos\n";
}

if ($morososConPocosRecibos > 0) {
    echo "❌ Apartamentos morosos que deberían ser deudores: $morososConPocosRecibos\n";
}

if ($pagosRechazados->count() > 0) {
    echo "⚠️  Pagos rechazados que causan confusión: " . $pagosRechazados->count() . "\n";
}

echo "\n=== RECOMENDACIONES ===\n\n";

echo "1. ELIMINAR PAGOS RECHAZADOS:\n";
echo "   Los pagos rechazados están causando confusión en la lógica.\n";
echo "   Recomiendo eliminarlos completamente del sistema.\n\n";

echo "2. SIMPLIFICAR LA LÓGICA:\n";
echo "   - Solvente: 0 recibos activos/vencidos\n";
echo "   - Deudor: 1-3 recibos activos/vencidos\n";
echo "   - Moroso: >3 recibos activos/vencidos\n\n";

echo "3. EVITAR ASIGNACIÓN AUTOMÁTICA DE RECIBOS RECHAZADOS:\n";
echo "   Modificar la lógica para que no se creen pagos rechazados.\n\n";

if ($pagosRechazados->count() > 0) {
    echo "¿Deseas que genere un script para eliminar todos los pagos rechazados? (S/N)\n";
    echo "Esto simplificaría significativamente la lógica del sistema.\n";
}

echo "\n=== FIN DE LA VERIFICACIÓN ===\n";

?>