<?php

require_once __DIR__ . '/vendor/autoload.php';

// Configurar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;

echo "=== CORRECCIÓN APARTAMENTO 11 ===\n\n";

// Buscar apartamento 11
$apartamento = Apartamento::where('numero', '11')->first();

if (!$apartamento) {
    echo "❌ No se encontró el apartamento 11\n";
    exit;
}

echo "Estado antes de la corrección:\n";
echo "Apartamento: {$apartamento->numero}\n";
echo "Estatus actual: {$apartamento->estatus_financiero}\n";

// Verificar recibos activos/vencidos
$recibosActivos = Pago::where('apartamento_id', $apartamento->id)
    ->whereIn('estado', ['activo', 'vencido'])
    ->count();

echo "Recibos activos/vencidos: $recibosActivos\n\n";

// Determinar estatus correcto
if ($recibosActivos == 0) {
    $estatusCorreto = 'solvente';
} elseif ($recibosActivos <= 3) {
    $estatusCorreto = 'deudor';
} else {
    $estatusCorreto = 'moroso';
}

echo "Estatus que debería tener: $estatusCorreto\n\n";

// Actualizar si es necesario
if ($apartamento->estatus_financiero !== $estatusCorreto) {
    echo "Actualizando estatus...\n";
    $apartamento->estatus_financiero = $estatusCorreto;
    $apartamento->save();
    
    echo "✅ Apartamento 11 actualizado de '{$apartamento->getOriginal('estatus_financiero')}' a '$estatusCorreto'\n";
} else {
    echo "✓ El apartamento ya tiene el estatus correcto\n";
}

echo "\n=== VERIFICACIÓN FINAL ===\n";
$apartamento->refresh();
echo "Estatus final: {$apartamento->estatus_financiero}\n";
echo "Recibos activos/vencidos: $recibosActivos\n";

if ($apartamento->estatus_financiero === $estatusCorreto) {
    echo "✅ Corrección completada exitosamente\n";
} else {
    echo "❌ Error en la corrección\n";
}

echo "\n=== FIN DE LA CORRECCIÓN ===\n";

?>