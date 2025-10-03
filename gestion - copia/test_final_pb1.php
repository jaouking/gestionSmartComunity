<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use Illuminate\Http\Request;

echo "=== PRUEBA FINAL - URL ORIGINAL DEL USUARIO ===\n";
echo "URL: http://localhost:8000/deudas?numero_apartamento=PB-1&nombre_propietario=&estado_deuda=&numero_recibo=\n\n";

// Simular la request exacta del usuario
$request = new Request([
    'numero_apartamento' => 'PB-1',
    'nombre_propietario' => '',
    'estado_deuda' => '',
    'numero_recibo' => ''
]);

echo "Parámetros de la request:\n";
echo "- numero_apartamento: '" . $request->get('numero_apartamento') . "'\n";
echo "- nombre_propietario: '" . $request->get('nombre_propietario') . "'\n";
echo "- estado_deuda: '" . $request->get('estado_deuda') . "'\n";
echo "- numero_recibo: '" . $request->get('numero_recibo') . "'\n\n";

// Verificar condiciones
echo "=== VERIFICACIÓN DE CONDICIONES ===\n";
echo "request->filled('numero_apartamento'): " . ($request->filled('numero_apartamento') ? 'true' : 'false') . "\n";
echo "request->filled('estado_deuda'): " . ($request->filled('estado_deuda') ? 'true' : 'false') . "\n\n";

// Replicar lógica del controlador
$query = Apartamento::with(['pagos', 'pagos.reciboGastoComun'])
    ->whereHas('pagos');

if ($request->filled('numero_apartamento')) {
    $query->where('numero', $request->numero_apartamento);
    echo "✅ Filtro por apartamento aplicado: {$request->numero_apartamento}\n";
}

$apartamentos = $query->get();
echo "Apartamentos encontrados: {$apartamentos->count()}\n\n";

// Obtener recibos
$recibosActivos = ReciboGastoComun::where('estado', 'activo')
    ->whereHas('pagos')
    ->orderBy('fecha_emision', 'desc')
    ->get();

$recibosVencidos = ReciboGastoComun::where('estado', 'vencido')
    ->whereHas('pagos')
    ->orderBy('fecha_emision', 'asc')
    ->get();

$recibos = $recibosActivos->concat($recibosVencidos);

// Procesar datos
$datosDeuda = [];

foreach ($apartamentos as $apartamento) {
    foreach ($recibos as $recibo) {
        $asignacionExistente = $apartamento->pagos
            ->where('recibo_gasto_comun_id', $recibo->id)
            ->filter(function($pago) {
                return strpos($pago->observaciones, 'Asignación manual') !== false ||
                       strpos($pago->observaciones, 'Pago global distribuido automáticamente') !== false ||
                       strpos($pago->observaciones, 'Recibo asignado automáticamente') !== false;
            })
            ->first();
        
        if (!$asignacionExistente) {
            continue;
        }
        
        $pagosConfirmados = $apartamento->pagos
            ->where('recibo_gasto_comun_id', $recibo->id)
            ->where('estado', 'confirmado');
        
        $montoPagado = $pagosConfirmados->sum('monto_pagado');
        $saldoActual = $recibo->total_recibo - $montoPagado;
        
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
    }
}

echo "Registros iniciales en datosDeuda: " . count($datosDeuda) . "\n\n";

// Aplicar filtros (NUEVA LÓGICA)
$datosDeudaCollection = collect($datosDeuda);

echo "=== APLICANDO NUEVA LÓGICA DE FILTROS ===\n";

if ($request->filled('estado_deuda')) {
    echo "Filtro estado_deuda especificado: '{$request->estado_deuda}'\n";
    if ($request->estado_deuda === 'pendiente') {
        $datosDeudaCollection = $datosDeudaCollection->where('saldo_actual', '>', 0);
        echo "Aplicando filtro: saldo_actual > 0\n";
    } elseif ($request->estado_deuda === 'pagado') {
        $datosDeudaCollection = $datosDeudaCollection->where('saldo_actual', '<=', 0);
        echo "Aplicando filtro: saldo_actual <= 0\n";
    }
} else {
    echo "No se especificó estado_deuda\n";
    if ($request->filled('numero_apartamento')) {
        echo "✅ Se busca apartamento específico: mostrar TODO el historial\n";
        // No aplicar filtro adicional
    } else {
        echo "Búsqueda general: aplicar filtro por defecto (saldo_actual > 0)\n";
        $datosDeudaCollection = $datosDeudaCollection->where('saldo_actual', '>', 0);
    }
}

echo "\nRegistros después del filtro: {$datosDeudaCollection->count()}\n\n";

if ($datosDeudaCollection->count() > 0) {
    echo "=== REGISTROS QUE SE MOSTRARÁN AL USUARIO ===\n";
    foreach ($datosDeudaCollection as $registro) {
        echo "📋 {$registro['numero_apartamento']} - {$registro['numero_recibo']}\n";
        echo "   Propietario: {$registro['nombre_propietario']}\n";
        echo "   Fecha: {$registro['fecha_facturacion']}\n";
        echo "   Monto facturado: $" . number_format($registro['monto_facturado'], 2) . "\n";
        echo "   Monto pagado: $" . number_format($registro['monto_pagado'], 2) . "\n";
        echo "   Saldo actual: $" . number_format($registro['saldo_actual'], 2) . "\n";
        echo "   Estado: " . ($registro['saldo_actual'] > 0 ? 'PENDIENTE' : 'PAGADO') . "\n";
        echo "   " . str_repeat("-", 50) . "\n";
    }
} else {
    echo "❌ NO HAY REGISTROS PARA MOSTRAR\n";
    echo "\nPosibles causas:\n";
    echo "- El apartamento no tiene pagos registrados\n";
    echo "- No hay asignaciones de recibos para este apartamento\n";
    echo "- Los filtros están excluyendo todos los registros\n";
}

echo "\n=== RESUMEN ===\n";
echo "Con la nueva lógica, cuando el usuario busca 'PB-1' sin especificar estado_deuda,\n";
echo "debería ver TANTO los recibos pendientes COMO los pagados del apartamento.\n";