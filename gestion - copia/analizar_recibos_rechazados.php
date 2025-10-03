<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar configuración de Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\ReciboGastoComun;
use App\Models\Pago;
use App\Models\Apartamento;

echo "=== ANÁLISIS DE RECIBOS CON PAGOS RECHAZADOS ===\n\n";

// 1. Contar todos los recibos por estado
echo "1. ESTADO ACTUAL DE TODOS LOS RECIBOS:\n";
$estadosRecibos = ReciboGastoComun::selectRaw('estado, COUNT(*) as total')
    ->groupBy('estado')
    ->get();

foreach ($estadosRecibos as $estado) {
    echo "- {$estado->estado}: {$estado->total} recibos\n";
}

// 2. Analizar pagos rechazados
echo "\n2. ANÁLISIS DE PAGOS RECHAZADOS:\n";
$pagosRechazados = Pago::where('estado', 'rechazado')
    ->with(['apartamento', 'reciboGastoComun'])
    ->get();

echo "Total pagos rechazados: {$pagosRechazados->count()}\n\n";

// Agrupar por motivo de rechazo
$motivosRechazo = [];
foreach ($pagosRechazados as $pago) {
    $observaciones = $pago->observaciones;
    if (strpos($observaciones, 'solvente con recibo vencido') !== false) {
        $motivosRechazo['solvente_vencido'] = ($motivosRechazo['solvente_vencido'] ?? 0) + 1;
    } elseif (strpos($observaciones, 'ya es deudor') !== false) {
        $motivosRechazo['ya_deudor'] = ($motivosRechazo['ya_deudor'] ?? 0) + 1;
    } else {
        $motivosRechazo['otros'] = ($motivosRechazo['otros'] ?? 0) + 1;
    }
}

echo "Motivos de rechazo:\n";
foreach ($motivosRechazo as $motivo => $cantidad) {
    switch ($motivo) {
        case 'solvente_vencido':
            echo "- Apartamento solvente + recibo vencido: {$cantidad}\n";
            break;
        case 'ya_deudor':
            echo "- Apartamento ya era deudor: {$cantidad}\n";
            break;
        case 'otros':
            echo "- Otros motivos: {$cantidad}\n";
            break;
    }
}

// 3. Verificar la lógica problemática
echo "\n3. ANÁLISIS DE LA LÓGICA PROBLEMÁTICA:\n";
echo "\nLa lógica actual crea pagos 'rechazados' en estos casos:\n";
echo "a) Apartamento SOLVENTE + Recibo VENCIDO = Pago RECHAZADO\n";
echo "b) Apartamento YA DEUDOR + Asignación manual = Pago RECHAZADO\n";
echo "\nEsto causa problemas porque:\n";
echo "1. Los recibos deberían tener estado 'vencido' independientemente del apartamento\n";
echo "2. La lógica mezcla el estado del recibo con el estado del apartamento\n";
echo "3. Los pagos rechazados siguen contando para el estatus financiero\n";

// 4. Mostrar ejemplos específicos
echo "\n4. EJEMPLOS DE PAGOS RECHAZADOS:\n";
$ejemplos = Pago::where('estado', 'rechazado')
    ->with(['apartamento', 'reciboGastoComun'])
    ->limit(10)
    ->get();

foreach ($ejemplos as $pago) {
    $apartamento = $pago->apartamento;
    $recibo = $pago->reciboGastoComun;
    
    if ($apartamento && $recibo) {
        echo "- Apt {$apartamento->numero} ({$apartamento->estatus_financiero}): ";
        echo "Recibo {$recibo->numero_recibo} ({$recibo->estado}) - ";
        echo "Motivo: {$pago->observaciones}\n";
    }
}

// 5. Recomendaciones
echo "\n5. RECOMENDACIONES PARA CORREGIR:\n";
echo "\nOPCIÓN 1 - Cambiar todos los pagos rechazados a pendiente_confirmacion:\n";
echo "- Esto haría que todos los recibos asignados cuenten para el estatus\n";
echo "- Sería más consistente con la nueva lógica implementada\n";

echo "\nOPCIÓN 2 - Eliminar los pagos rechazados:\n";
echo "- Esto eliminaría la asignación de recibos a apartamentos específicos\n";
echo "- Los recibos seguirían existiendo pero no estarían asignados\n";

echo "\nOPCIÓN 3 - Mantener la lógica actual pero documentarla:\n";
echo "- Explicar claramente por qué algunos pagos se rechazan automáticamente\n";
echo "- Asegurar que la lógica sea consistente en todo el sistema\n";

echo "\n=== ANÁLISIS COMPLETADO ===\n";
echo "\nCONCLUSIÓN: Los recibos tienen estado 'rechazado' debido a lógica de negocio\n";
echo "que automáticamente rechaza ciertos pagos según el estatus del apartamento.\n";
echo "Esto NO es un error, pero puede ser confuso sin documentación adecuada.\n";