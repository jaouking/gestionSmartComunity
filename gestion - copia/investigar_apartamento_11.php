<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar configuración de Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use App\Models\Pago;

echo "=== INVESTIGACIÓN DETALLADA APARTAMENTO 11 ===\n\n";

$apartamento = Apartamento::where('numero', '11')->first();

if (!$apartamento) {
    echo "❌ ERROR: No se encontró el apartamento 11\n";
    exit;
}

echo "Apartamento encontrado:\n";
echo "- Número: {$apartamento->numero}\n";
echo "- Propietario: {$apartamento->propietario}\n";
echo "- Estatus actual: {$apartamento->estatus_financiero}\n\n";

// 1. Verificar todos los pagos del apartamento
echo "=== TODOS LOS PAGOS DEL APARTAMENTO 11 ===\n";
$todosPagos = Pago::where('apartamento_id', $apartamento->id)->get();
echo "Total pagos registrados: {$todosPagos->count()}\n\n";

foreach ($todosPagos as $pago) {
    $recibo = ReciboGastoComun::find($pago->recibo_gasto_comun_id);
    $reciboInfo = $recibo ? "{$recibo->numero_recibo} ({$recibo->estado})" : 'Recibo no encontrado';
    echo "- Pago ID {$pago->id}: Recibo {$reciboInfo}, Estado: {$pago->estado}\n";
}

// 2. Contar recibos activos/vencidos NO rechazados (lógica actual)
echo "\n=== CONTEO SEGÚN LÓGICA ACTUAL ===\n";
$recibosActivosVencidos = ReciboGastoComun::whereIn('estado', ['activo', 'vencido'])
    ->whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', '!=', 'rechazado');
    })->get();

echo "Recibos activos/vencidos asignados (excluyendo rechazados): {$recibosActivosVencidos->count()}\n";
foreach ($recibosActivosVencidos as $recibo) {
    echo "- Recibo {$recibo->numero_recibo}: {$recibo->estado}\n";
}

// 3. Verificar si hay pagos rechazados
echo "\n=== PAGOS RECHAZADOS ===\n";
$pagosRechazados = Pago::where('apartamento_id', $apartamento->id)
    ->where('estado', 'rechazado')
    ->get();

echo "Total pagos rechazados: {$pagosRechazados->count()}\n";
foreach ($pagosRechazados as $pago) {
    $recibo = ReciboGastoComun::find($pago->recibo_gasto_comun_id);
    $reciboInfo = $recibo ? "{$recibo->numero_recibo} ({$recibo->estado})" : 'Recibo no encontrado';
    echo "- Pago rechazado: Recibo {$reciboInfo}\n";
}

// 4. Contar TODOS los recibos activos/vencidos (incluyendo rechazados)
echo "\n=== CONTEO INCLUYENDO RECHAZADOS ===\n";
$todosRecibosActivosVencidos = ReciboGastoComun::whereIn('estado', ['activo', 'vencido'])
    ->whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id);
    })->get();

echo "TODOS los recibos activos/vencidos asignados (incluyendo rechazados): {$todosRecibosActivosVencidos->count()}\n";
foreach ($todosRecibosActivosVencidos as $recibo) {
    echo "- Recibo {$recibo->numero_recibo}: {$recibo->estado}\n";
}

// 5. Determinar qué estatus debería tener según cada criterio
echo "\n=== ANÁLISIS DE ESTATUS ===\n";
$conteoActual = $recibosActivosVencidos->count();
$conteoTotal = $todosRecibosActivosVencidos->count();

echo "Según lógica actual (excluyendo rechazados): {$conteoActual} recibos\n";
if ($conteoActual == 0) {
    echo "  → Debería ser: SOLVENTE\n";
} elseif ($conteoActual > 3) {
    echo "  → Debería ser: MOROSO\n";
} else {
    echo "  → Debería ser: DEUDOR\n";
}

echo "\nSi contáramos TODOS (incluyendo rechazados): {$conteoTotal} recibos\n";
if ($conteoTotal == 0) {
    echo "  → Sería: SOLVENTE\n";
} elseif ($conteoTotal > 3) {
    echo "  → Sería: MOROSO\n";
} else {
    echo "  → Sería: DEUDOR\n";
}

echo "\nEstatus actual en BD: {$apartamento->estatus_financiero}\n";

echo "\n=== INVESTIGACIÓN COMPLETADA ===\n";