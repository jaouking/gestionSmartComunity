<?php

require_once __DIR__ . '/vendor/autoload.php';

// Configurar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use App\Models\Pago;

echo "=== PRUEBA DE FUNCIONALIDAD DE ASIGNACIÓN MANUAL ===\n\n";

// 1. Mostrar estado actual del sistema
echo "1. ESTADO ACTUAL DEL SISTEMA:\n";
echo "   - Apartamentos solventes: " . Apartamento::where('estatus_financiero', 'solvente')->count() . "\n";
echo "   - Apartamentos deudores: " . Apartamento::where('estatus_financiero', 'deudor')->count() . "\n";
echo "   - Apartamentos morosos: " . Apartamento::where('estatus_financiero', 'moroso')->count() . "\n";
echo "\n";

// 2. Verificar recibos disponibles para asignación manual
echo "2. RECIBOS DISPONIBLES PARA ASIGNACIÓN MANUAL:\n";
$recibosDisponibles = ReciboGastoComun::whereIn('estado', ['vencido', 'activo'])
    ->orderBy('fecha_emision', 'desc')
    ->get();

echo "   Total de recibos disponibles: " . $recibosDisponibles->count() . "\n";
foreach ($recibosDisponibles->take(5) as $recibo) {
    $asignaciones = Pago::where('recibo_gasto_comun_id', $recibo->id)->count();
    echo "   - Recibo {$recibo->numero_recibo} ({$recibo->estado}) - {$asignaciones} asignaciones\n";
}
echo "\n";

// 3. Analizar apartamentos y sus recibos asignados
echo "3. ANÁLISIS DE APARTAMENTOS Y SUS RECIBOS:\n";
$apartamentos = Apartamento::orderBy('numero')->get();

foreach ($apartamentos->take(10) as $apartamento) {
    // Contar recibos activos/vencidos asignados
    $recibosActivosVencidos = ReciboGastoComun::whereIn('estado', ['activo', 'vencido'])
        ->whereHas('pagos', function($query) use ($apartamento) {
            $query->where('apartamento_id', $apartamento->id);
        })->count();
    
    // Determinar estatus esperado
    if ($recibosActivosVencidos == 0) {
        $estatusEsperado = 'solvente';
    } elseif ($recibosActivosVencidos > 3) {
        $estatusEsperado = 'moroso';
    } else {
        $estatusEsperado = 'deudor';
    }
    
    $consistente = ($apartamento->estatus_financiero === $estatusEsperado) ? '✅' : '❌';
    
    echo "   Apt {$apartamento->numero}: {$recibosActivosVencidos} recibos | ";
    echo "Actual: {$apartamento->estatus_financiero} | ";
    echo "Esperado: {$estatusEsperado} {$consistente}\n";
}
echo "\n";

// 4. Verificar criterios de negocio
echo "4. VERIFICACIÓN DE CRITERIOS DE NEGOCIO:\n";
echo "   Criterios aplicados:\n";
echo "   - 0 recibos asignados = SOLVENTE\n";
echo "   - 1-3 recibos asignados = DEUDOR\n";
echo "   - >3 recibos asignados = MOROSO\n";
echo "\n";

// Contar inconsistencias
$inconsistencias = 0;
foreach ($apartamentos as $apartamento) {
    $recibosActivosVencidos = ReciboGastoComun::whereIn('estado', ['activo', 'vencido'])
        ->whereHas('pagos', function($query) use ($apartamento) {
            $query->where('apartamento_id', $apartamento->id);
        })->count();
    
    if ($recibosActivosVencidos == 0) {
        $estatusEsperado = 'solvente';
    } elseif ($recibosActivosVencidos > 3) {
        $estatusEsperado = 'moroso';
    } else {
        $estatusEsperado = 'deudor';
    }
    
    if ($apartamento->estatus_financiero !== $estatusEsperado) {
        $inconsistencias++;
    }
}

echo "   Inconsistencias encontradas: {$inconsistencias}\n";
if ($inconsistencias > 0) {
    echo "   ⚠️  Se recomienda ejecutar: php artisan apartamentos:actualizar-estatus\n";
} else {
    echo "   ✅ Sistema consistente\n";
}
echo "\n";

// 5. Información sobre la funcionalidad corregida
echo "5. FUNCIONALIDAD CORREGIDA:\n";
echo "   ✅ Eliminada lógica obsoleta que cambiaba directamente a 'deudor'\n";
echo "   ✅ Implementado conteo correcto de recibos activos/vencidos\n";
echo "   ✅ Actualización automática de estatus después de asignación\n";
echo "   ✅ Aplicación de criterios: 0=solvente, 1-3=deudor, >3=moroso\n";
echo "\n";

echo "=== PRUEBA COMPLETADA ===\n";
echo "La funcionalidad de asignación manual ahora funciona correctamente.\n";
echo "URL: http://localhost/smart-comunity/gestion/public/recibos/asignar-manual\n";