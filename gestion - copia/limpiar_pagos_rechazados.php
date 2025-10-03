<?php

require_once __DIR__ . '/vendor/autoload.php';

// Configurar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use Illuminate\Support\Facades\DB;

echo "=== LIMPIEZA DE PAGOS RECHAZADOS ===\n\n";

// 1. Contar pagos rechazados antes de eliminar
$pagosRechazados = Pago::where('estado', 'rechazado')->get();
echo "Pagos rechazados encontrados: " . $pagosRechazados->count() . "\n\n";

if ($pagosRechazados->count() == 0) {
    echo "✓ No hay pagos rechazados para eliminar.\n";
    exit;
}

// Mostrar distribución por apartamento
echo "Distribución por apartamento:\n";
$distribucion = [];
foreach ($pagosRechazados as $pago) {
    $apartamento = $pago->apartamento;
    $numero = $apartamento->numero;
    $estatus = $apartamento->estatus_financiero;
    
    if (!isset($distribucion[$numero])) {
        $distribucion[$numero] = [
            'count' => 0,
            'estatus' => $estatus
        ];
    }
    $distribucion[$numero]['count']++;
}

foreach ($distribucion as $numero => $info) {
    echo "  Apartamento $numero ({$info['estatus']}): {$info['count']} pagos rechazados\n";
}

echo "\n=== INICIANDO ELIMINACIÓN ===\n\n";

// Usar transacción para seguridad
DB::beginTransaction();

try {
    // Eliminar todos los pagos rechazados
    $eliminados = Pago::where('estado', 'rechazado')->delete();
    
    echo "✓ Eliminados $eliminados pagos rechazados\n\n";
    
    // Recalcular estatus financiero de todos los apartamentos
    echo "Recalculando estatus financiero...\n";
    
    $apartamentos = Apartamento::all();
    $actualizados = 0;
    $distribucionFinal = [
        'solvente' => 0,
        'deudor' => 0,
        'moroso' => 0
    ];
    
    foreach ($apartamentos as $apartamento) {
        $estatusAnterior = $apartamento->estatus_financiero;
        
        // Contar recibos activos/vencidos (sin incluir rechazados que ya no existen)
        $recibosActivos = Pago::where('apartamento_id', $apartamento->id)
            ->whereIn('estado', ['activo', 'vencido'])
            ->count();
        
        // Determinar nuevo estatus
        if ($recibosActivos == 0) {
            $nuevoEstatus = 'solvente';
        } elseif ($recibosActivos <= 3) {
            $nuevoEstatus = 'deudor';
        } else {
            $nuevoEstatus = 'moroso';
        }
        
        // Actualizar si cambió
        if ($estatusAnterior !== $nuevoEstatus) {
            $apartamento->estatus_financiero = $nuevoEstatus;
            $apartamento->save();
            $actualizados++;
            
            echo "  Apartamento {$apartamento->numero}: $estatusAnterior → $nuevoEstatus ($recibosActivos recibos)\n";
        }
        
        $distribucionFinal[$nuevoEstatus]++;
    }
    
    echo "\n✓ Actualizados $actualizados apartamentos\n\n";
    
    echo "=== DISTRIBUCIÓN FINAL ===\n";
    echo "Solventes: {$distribucionFinal['solvente']}\n";
    echo "Deudores: {$distribucionFinal['deudor']}\n";
    echo "Morosos: {$distribucionFinal['moroso']}\n";
    echo "Total: " . array_sum($distribucionFinal) . "\n\n";
    
    // Confirmar transacción
    DB::commit();
    
    echo "✅ LIMPIEZA COMPLETADA EXITOSAMENTE\n\n";
    
    echo "=== BENEFICIOS DE LA LIMPIEZA ===\n";
    echo "1. ✓ Eliminados todos los pagos rechazados que causaban confusión\n";
    echo "2. ✓ Lógica simplificada: solo estados activo, vencido, pagado\n";
    echo "3. ✓ Estatus financiero recalculado correctamente\n";
    echo "4. ✓ Apartamentos solventes sin recibos asignados\n";
    echo "5. ✓ Clasificación clara: 0=solvente, 1-3=deudor, >3=moroso\n\n";
    
} catch (Exception $e) {
    DB::rollback();
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Se revirtieron todos los cambios.\n";
}

echo "=== FIN DE LA LIMPIEZA ===\n";

?>