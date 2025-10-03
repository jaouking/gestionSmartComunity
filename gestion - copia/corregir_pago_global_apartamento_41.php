<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;
use Illuminate\Support\Facades\DB;

echo "=== CORRECCIÓN: PAGO GLOBAL APARTAMENTO 41 ===\n\n";

// Buscar apartamento 41
$apartamento = Apartamento::where('numero', 41)->first();

if (!$apartamento) {
    echo "❌ Apartamento 41 no encontrado\n";
    exit;
}

echo "✅ Apartamento 41 encontrado (ID: {$apartamento->id}) - {$apartamento->propietario}\n\n";

// Buscar los pagos incorrectos del 11/09/2025
echo "=== IDENTIFICANDO PAGOS INCORRECTOS ===\n";

$pagosIncorrectos = Pago::where('apartamento_id', $apartamento->id)
    ->where('fecha_pago', '2025-09-11')
    ->where('numero_comprobante', '672850762337')
    ->orderBy('created_at', 'asc')
    ->get();

echo "Pagos encontrados con comprobante 672850762337: {$pagosIncorrectos->count()}\n\n";

if ($pagosIncorrectos->count() === 0) {
    echo "❌ No se encontraron los pagos incorrectos\n";
    exit;
}

$totalIncorrecto = 0;
foreach ($pagosIncorrectos as $pago) {
    $recibo = ReciboGastoComun::find($pago->recibo_gasto_comun_id);
    echo "💰 Pago ID: {$pago->id}\n";
    echo "   💵 Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
    echo "   📋 Recibo: " . ($recibo ? $recibo->numero_recibo : 'N/A') . "\n";
    echo "   📝 Observaciones: {$pago->observaciones}\n";
    echo "   " . str_repeat("-", 50) . "\n";
    $totalIncorrecto += $pago->monto_pagado;
}

echo "💵 TOTAL INCORRECTO: $" . number_format($totalIncorrecto, 2) . "\n\n";

if (abs($totalIncorrecto - 40.00) > 0.01) {
    echo "⚠️  ADVERTENCIA: El total no es exactamente $40.00\n";
    echo "¿Desea continuar? (y/N): ";
    $confirmacion = trim(fgets(STDIN));
    if (strtolower($confirmacion) !== 'y') {
        echo "❌ Operación cancelada\n";
        exit;
    }
}

// === CALCULAR LA DISTRIBUCIÓN CORRECTA ===
echo "=== CALCULANDO DISTRIBUCIÓN CORRECTA ===\n";

// Obtener recibos asignados con la lógica corregida
$recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', '!=', 'rechazado');
    })
    ->with(['pagos' => function($query) use ($apartamento, $pagosIncorrectos) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', 'confirmado')
              ->whereNotIn('id', $pagosIncorrectos->pluck('id')); // Excluir los pagos que vamos a corregir
    }])
    ->orderBy('fecha_emision', 'desc')
    ->get();

// Filtrar recibos con saldo pendiente (sin contar los pagos incorrectos)
$recibosConSaldo = collect();

foreach ($recibosAsignados as $recibo) {
    $totalPagado = $recibo->pagos->sum('monto_pagado');
    $saldoPendiente = $recibo->total_recibo - $totalPagado;
    
    if ($saldoPendiente > 0) {
        $recibo->saldo_pendiente_calculado = $saldoPendiente;
        $recibosConSaldo->push($recibo);
    }
}

echo "Recibos con saldo pendiente (orden correcto): {$recibosConSaldo->count()}\n\n";

foreach ($recibosConSaldo as $index => $recibo) {
    echo "📋 #" . ($index + 1) . " - {$recibo->numero_recibo}\n";
    echo "   📅 Fecha emisión: {$recibo->fecha_emision}\n";
    echo "   ⚖️  Saldo pendiente: $" . number_format($recibo->saldo_pendiente_calculado, 2) . "\n";
    echo "   " . str_repeat("-", 50) . "\n";
}

// Calcular la nueva distribución
$montoRestante = $totalIncorrecto;
$nuevaDistribucion = [];

foreach ($recibosConSaldo as $recibo) {
    if ($montoRestante <= 0) break;
    
    $saldoPendiente = $recibo->saldo_pendiente_calculado;
    $montoPagar = min($montoRestante, $saldoPendiente);
    
    if ($montoPagar > 0) {
        $nuevaDistribucion[] = [
            'recibo_id' => $recibo->id,
            'recibo_numero' => $recibo->numero_recibo,
            'monto' => $montoPagar
        ];
        
        $montoRestante -= $montoPagar;
    }
}

echo "\n=== NUEVA DISTRIBUCIÓN CORRECTA ===\n";
$totalNuevaDistribucion = 0;
foreach ($nuevaDistribucion as $item) {
    echo "💰 {$item['recibo_numero']}: $" . number_format($item['monto'], 2) . "\n";
    $totalNuevaDistribucion += $item['monto'];
}
echo "💵 TOTAL: $" . number_format($totalNuevaDistribucion, 2) . "\n\n";

if ($montoRestante > 0.01) {
    echo "⚠️  ADVERTENCIA: Queda un monto restante de $" . number_format($montoRestante, 2) . "\n";
}

// === CONFIRMACIÓN ===
echo "=== CONFIRMACIÓN DE CORRECCIÓN ===\n";
echo "❌ DISTRIBUCIÓN ACTUAL (INCORRECTA):\n";
foreach ($pagosIncorrectos as $pago) {
    $recibo = ReciboGastoComun::find($pago->recibo_gasto_comun_id);
    echo "   " . ($recibo ? $recibo->numero_recibo : 'N/A') . ": $" . number_format($pago->monto_pagado, 2) . "\n";
}

echo "\n✅ DISTRIBUCIÓN CORREGIDA (CORRECTA):\n";
foreach ($nuevaDistribucion as $item) {
    echo "   {$item['recibo_numero']}: $" . number_format($item['monto'], 2) . "\n";
}

echo "\n🔄 ACCIONES A REALIZAR:\n";
echo "   1. Eliminar los pagos incorrectos\n";
echo "   2. Crear nuevos pagos con la distribución correcta\n";
echo "   3. Mantener el mismo comprobante y fecha\n\n";

echo "¿Desea proceder con la corrección? (y/N): ";
$confirmacion = trim(fgets(STDIN));

if (strtolower($confirmacion) !== 'y') {
    echo "❌ Operación cancelada\n";
    exit;
}

// === EJECUTAR CORRECCIÓN ===
echo "\n=== EJECUTANDO CORRECCIÓN ===\n";

try {
    DB::beginTransaction();
    
    // Crear backup
    $backupData = [
        'fecha_correccion' => now()->toDateTimeString(),
        'apartamento_id' => $apartamento->id,
        'apartamento_numero' => $apartamento->numero,
        'pagos_eliminados' => [],
        'pagos_creados' => []
    ];
    
    // 1. Guardar información de los pagos que se van a eliminar
    foreach ($pagosIncorrectos as $pago) {
        $backupData['pagos_eliminados'][] = [
            'id' => $pago->id,
            'recibo_gasto_comun_id' => $pago->recibo_gasto_comun_id,
            'monto_pagado' => $pago->monto_pagado,
            'fecha_pago' => $pago->fecha_pago,
            'numero_comprobante' => $pago->numero_comprobante,
            'observaciones' => $pago->observaciones,
            'created_at' => $pago->created_at
        ];
    }
    
    // 2. Eliminar los pagos incorrectos
    echo "🗑️  Eliminando pagos incorrectos...\n";
    foreach ($pagosIncorrectos as $pago) {
        echo "   Eliminando pago ID: {$pago->id}\n";
        $pago->delete();
    }
    
    // 3. Crear los nuevos pagos con la distribución correcta
    echo "\n✅ Creando pagos corregidos...\n";
    foreach ($nuevaDistribucion as $item) {
        $nuevoPago = Pago::create([
            'apartamento_id' => $apartamento->id,
            'recibo_gasto_comun_id' => $item['recibo_id'],
            'monto_pagado' => $item['monto'],
            'fecha_pago' => '2025-09-11',
            'metodo_pago' => 'transferencia', // Asumiendo el mismo método
            'numero_comprobante' => '672850762337',
            'observaciones' => 'Pago global distribuido automáticamente | CORREGIDO: Redistribuido según orden de emisión',
            'estado' => 'confirmado'
        ]);
        
        $backupData['pagos_creados'][] = [
            'id' => $nuevoPago->id,
            'recibo_gasto_comun_id' => $nuevoPago->recibo_gasto_comun_id,
            'monto_pagado' => $nuevoPago->monto_pagado
        ];
        
        echo "   ✅ Pago creado: {$item['recibo_numero']} - $" . number_format($item['monto'], 2) . " (ID: {$nuevoPago->id})\n";
    }
    
    // Guardar backup
    $backupFile = 'backup_correccion_pago_apartamento_41_' . date('Y-m-d_H-i-s') . '.json';
    file_put_contents($backupFile, json_encode($backupData, JSON_PRETTY_PRINT));
    echo "\n💾 Backup guardado en: {$backupFile}\n";
    
    DB::commit();
    
    echo "\n🎉 CORRECCIÓN COMPLETADA EXITOSAMENTE\n";
    echo "✅ El pago global de $40 ha sido redistribuido correctamente\n";
    echo "📊 Nueva distribución aplicada según orden de emisión de recibos\n";
    
} catch (Exception $e) {
    DB::rollback();
    echo "❌ Error durante la corrección: " . $e->getMessage() . "\n";
    echo "🔄 Transacción revertida\n";
    exit;
}

echo "\n=== CORRECCIÓN COMPLETADA ===\n";

?>