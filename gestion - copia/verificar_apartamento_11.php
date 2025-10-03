<?php

require_once __DIR__ . '/vendor/autoload.php';

// Configurar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;

echo "=== VERIFICACIÓN APARTAMENTO 11 ===\n\n";

// Buscar apartamento 11
$apartamento = Apartamento::where('numero', '11')->first();

if (!$apartamento) {
    echo "❌ No se encontró el apartamento 11\n";
    exit;
}

echo "Apartamento: {$apartamento->numero}\n";
echo "Propietario: {$apartamento->nombre_propietario}\n";
echo "Estatus actual: {$apartamento->estatus_financiero}\n\n";

// Contar todos los recibos por estado
echo "=== RECIBOS POR ESTADO ===\n";
$estados = ['activo', 'vencido', 'pagado', 'rechazado'];
$totalRecibos = 0;

foreach ($estados as $estado) {
    $count = Pago::where('apartamento_id', $apartamento->id)
        ->where('estado', $estado)
        ->count();
    echo "$estado: $count\n";
    $totalRecibos += $count;
}

echo "\nTotal recibos: $totalRecibos\n\n";

// Contar solo activos y vencidos (los que cuentan para el estatus)
$recibosActivos = Pago::where('apartamento_id', $apartamento->id)
    ->whereIn('estado', ['activo', 'vencido'])
    ->count();

echo "Recibos activos/vencidos: $recibosActivos\n";

// Determinar estatus según la lógica actual
if ($recibosActivos == 0) {
    $estatusEsperado = 'solvente';
} elseif ($recibosActivos <= 3) {
    $estatusEsperado = 'deudor';
} else {
    $estatusEsperado = 'moroso';
}

echo "Estatus esperado: $estatusEsperado\n\n";

if ($apartamento->estatus_financiero !== $estatusEsperado) {
    echo "⚠️  INCONSISTENCIA DETECTADA\n";
    echo "Estatus actual: {$apartamento->estatus_financiero}\n";
    echo "Estatus esperado: $estatusEsperado\n\n";
} else {
    echo "✓ Estatus consistente con la lógica\n\n";
}

// Mostrar detalles de los recibos activos/vencidos
if ($recibosActivos > 0) {
    echo "=== DETALLE DE RECIBOS ACTIVOS/VENCIDOS ===\n";
    $pagos = Pago::where('apartamento_id', $apartamento->id)
        ->whereIn('estado', ['activo', 'vencido'])
        ->with('reciboGastoComun')
        ->get();
    
    foreach ($pagos as $pago) {
        echo "- Recibo ID: {$pago->recibo_gasto_comun_id}";
        echo ", Estado: {$pago->estado}";
        echo ", Monto: {$pago->monto}";
        if ($pago->reciboGastoComun) {
            echo ", Vencimiento: {$pago->reciboGastoComun->fecha_vencimiento}";
        }
        echo "\n";
    }
}

echo "\n=== FIN DE LA VERIFICACIÓN ===\n";

?>