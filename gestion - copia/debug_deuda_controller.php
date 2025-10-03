<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use Illuminate\Http\Request;

echo "=== DEBUG DEUDA CONTROLLER LOGIC ===\n";

// Simular request con filtros
$request = new Request([
    'numero_apartamento' => 'PB-1',
    'estado_deuda' => 'pagado'
]);

echo "Filtros aplicados:\n";
echo "- numero_apartamento: " . $request->get('numero_apartamento') . "\n";
echo "- estado_deuda: " . $request->get('estado_deuda') . "\n\n";

// Replicar la lógica del controlador
$query = Apartamento::with(['pagos', 'pagos.reciboGastoComun'])
    ->whereHas('pagos'); // Solo apartamentos que tienen pagos

// Filtro por número de apartamento
if ($request->filled('numero_apartamento')) {
    $query->where('numero', $request->numero_apartamento);
    echo "✅ Aplicando filtro por apartamento: {$request->numero_apartamento}\n";
}

$apartamentos = $query->get();
echo "Apartamentos encontrados: {$apartamentos->count()}\n\n";

if ($apartamentos->count() > 0) {
    $apartamento = $apartamentos->first();
    echo "Apartamento: {$apartamento->numero} (ID: {$apartamento->id})\n";
    echo "Estatus: {$apartamento->estatus_financiero}\n";
    echo "Total pagos: {$apartamento->pagos->count()}\n\n";
}

// Obtener recibos activos y vencidos
$recibosActivos = ReciboGastoComun::where('estado', 'activo')
    ->whereHas('pagos')
    ->orderBy('fecha_emision', 'desc')
    ->get();

$recibosVencidos = ReciboGastoComun::where('estado', 'vencido')
    ->whereHas('pagos')
    ->orderBy('fecha_emision', 'asc')
    ->get();

$recibos = $recibosActivos->concat($recibosVencidos);

echo "Recibos activos: {$recibosActivos->count()}\n";
echo "Recibos vencidos: {$recibosVencidos->count()}\n";
echo "Total recibos: {$recibos->count()}\n\n";

// Preparar datos detallados
$datosDeuda = [];

foreach ($apartamentos as $apartamento) {
    echo "Procesando apartamento: {$apartamento->numero}\n";
    
    foreach ($recibos as $recibo) {
        echo "  Verificando recibo: {$recibo->numero_recibo}\n";
        
        // Verificar asignación
        $asignacionExistente = $apartamento->pagos
            ->where('recibo_gasto_comun_id', $recibo->id)
            ->filter(function($pago) {
                return strpos($pago->observaciones, 'Asignación manual') !== false ||
                       strpos($pago->observaciones, 'Pago global distribuido automáticamente') !== false ||
                       strpos($pago->observaciones, 'Recibo asignado automáticamente') !== false;
            })
            ->first();
        
        if (!$asignacionExistente) {
            echo "    ❌ No hay asignación para este recibo\n";
            continue;
        }
        
        echo "    ✅ Asignación encontrada\n";
        
        // Buscar pagos confirmados
        $pagosConfirmados = $apartamento->pagos
            ->where('recibo_gasto_comun_id', $recibo->id)
            ->where('estado', 'confirmado');
        
        $montoPagado = $pagosConfirmados->sum('monto_pagado');
        $saldoActual = $recibo->total_recibo - $montoPagado;
        
        echo "    💰 Monto recibo: $" . number_format($recibo->total_recibo, 2) . "\n";
        echo "    💳 Monto pagado: $" . number_format($montoPagado, 2) . "\n";
        echo "    📊 Saldo actual: $" . number_format($saldoActual, 2) . "\n";
        
        // Incluir todos los registros (modificación aplicada)
        $datosDeuda[] = [
            'apartamento_id' => $apartamento->id,
            'recibo_id' => $recibo->id,
            'nombre_propietario' => $apartamento->propietario,
            'numero_apartamento' => $apartamento->numero,
            'numero_recibo' => $recibo->numero_recibo,
            'fecha_facturacion' => $recibo->fecha_emision,
            'monto_facturado' => $recibo->total_recibo,
            'monto_pagado' => $montoPagado,
            'saldo_actual' => $saldoActual,
            'tiene_deuda' => $saldoActual > 0,
        ];
        
        echo "    ✅ Registro agregado a datosDeuda\n\n";
    }
}

echo "Total registros en datosDeuda: " . count($datosDeuda) . "\n\n";

// Aplicar filtros
$datosDeudaCollection = collect($datosDeuda);

echo "=== APLICANDO FILTROS ===\n";

if ($request->filled('estado_deuda')) {
    echo "Filtro estado_deuda: {$request->estado_deuda}\n";
    if ($request->estado_deuda === 'pendiente') {
        $datosDeudaCollection = $datosDeudaCollection->where('saldo_actual', '>', 0);
        echo "Aplicando filtro: saldo_actual > 0\n";
    } elseif ($request->estado_deuda === 'pagado') {
        $datosDeudaCollection = $datosDeudaCollection->where('saldo_actual', '<=', 0);
        echo "Aplicando filtro: saldo_actual <= 0\n";
    }
} else {
    echo "Sin filtro estado_deuda, aplicando filtro por defecto: saldo_actual > 0\n";
    $datosDeudaCollection = $datosDeudaCollection->where('saldo_actual', '>', 0);
}

echo "Registros después del filtro: {$datosDeudaCollection->count()}\n\n";

if ($datosDeudaCollection->count() > 0) {
    echo "=== REGISTROS FINALES ===\n";
    foreach ($datosDeudaCollection as $registro) {
        echo "📋 {$registro['numero_apartamento']} - {$registro['numero_recibo']}\n";
        echo "   Monto facturado: $" . number_format($registro['monto_facturado'], 2) . "\n";
        echo "   Monto pagado: $" . number_format($registro['monto_pagado'], 2) . "\n";
        echo "   Saldo actual: $" . number_format($registro['saldo_actual'], 2) . "\n";
        echo "   " . str_repeat("-", 40) . "\n";
    }
} else {
    echo "❌ No hay registros que mostrar después de aplicar filtros\n";
}