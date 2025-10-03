<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\NuevoRecibo;

echo "=== CORRECCIÓN AUTOMÁTICA: PAGO GLOBAL APARTAMENTO 41 + FE DE ERRATA ===\n\n";

// Buscar apartamento 41
$apartamento = Apartamento::where('numero', 41)->first();

if (!$apartamento) {
    echo "❌ Apartamento 41 no encontrado\n";
    exit;
}

echo "✅ Apartamento 41 encontrado (ID: {$apartamento->id}) - {$apartamento->propietario}\n";
echo "📧 Email: {$apartamento->email}\n\n";

// Buscar los pagos incorrectos del 11/09/2025
echo "=== IDENTIFICANDO PAGOS INCORRECTOS ===\n";

$pagosIncorrectos = Pago::where('apartamento_id', $apartamento->id)
    ->where('fecha_pago', '2025-09-11')
    ->where('numero_comprobante', '672850762337')
    ->orderBy('created_at', 'asc')
    ->get();

echo "Pagos encontrados: {$pagosIncorrectos->count()}\n\n";

if ($pagosIncorrectos->count() === 0) {
    echo "❌ No se encontraron los pagos incorrectos\n";
    exit;
}

$totalIncorrecto = 0;
foreach ($pagosIncorrectos as $pago) {
    $recibo = ReciboGastoComun::find($pago->recibo_gasto_comun_id);
    echo "💰 Pago ID: {$pago->id} - {$recibo->numero_recibo}: $" . number_format($pago->monto_pagado, 2) . "\n";
    $totalIncorrecto += $pago->monto_pagado;
}

echo "💵 TOTAL A CORREGIR: $" . number_format($totalIncorrecto, 2) . "\n\n";

// === CALCULAR LA DISTRIBUCIÓN CORRECTA ===
echo "=== CALCULANDO DISTRIBUCIÓN CORRECTA ===\n";

// Obtener recibos con la nueva lógica descendente (más reciente primero)
$recibosAsignados = ReciboGastoComun::whereHas('pagos', function($query) use ($apartamento) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', '!=', 'rechazado');
    })
    ->with(['pagos' => function($query) use ($apartamento, $pagosIncorrectos) {
        $query->where('apartamento_id', $apartamento->id)
              ->where('estado', 'confirmado')
              ->whereNotIn('id', $pagosIncorrectos->pluck('id')); // Excluir los pagos que vamos a corregir
    }])
    ->whereIn('estado', ['activo', 'vencido'])
    ->orderBy('fecha_emision', 'desc') // MÁS RECIENTE PRIMERO
    ->get();

// Filtrar recibos con saldo pendiente
$recibosConSaldo = collect();

foreach ($recibosAsignados as $recibo) {
    $totalPagado = $recibo->pagos->sum('monto_pagado');
    $saldoPendiente = $recibo->total_recibo - $totalPagado;
    
    if ($saldoPendiente > 0) {
        $recibo->saldo_pendiente_calculado = $saldoPendiente;
        $recibosConSaldo->push($recibo);
    }
}

echo "Recibos con saldo pendiente: {$recibosConSaldo->count()}\n\n";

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

echo "=== NUEVA DISTRIBUCIÓN CORRECTA ===\n";
$totalNuevaDistribucion = 0;
foreach ($nuevaDistribucion as $item) {
    echo "💰 {$item['recibo_numero']}: $" . number_format($item['monto'], 2) . "\n";
    $totalNuevaDistribucion += $item['monto'];
}
echo "💵 TOTAL: $" . number_format($totalNuevaDistribucion, 2) . "\n\n";

// === EJECUTAR CORRECCIÓN AUTOMÁTICA ===
echo "=== EJECUTANDO CORRECCIÓN AUTOMÁTICA ===\n";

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
            'metodo_pago' => 'transferencia',
            'numero_comprobante' => '672850762337',
            'observaciones' => 'Pago global distribuido automáticamente | CORREGIDO: Redistribuido según orden de emisión descendente',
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
    
    echo "\n🎉 CORRECCIÓN DE PAGOS COMPLETADA EXITOSAMENTE\n\n";
    
} catch (Exception $e) {
    DB::rollback();
    echo "❌ Error durante la corrección: " . $e->getMessage() . "\n";
    echo "🔄 Transacción revertida\n";
    exit;
}

// === ENVIAR CORREO DE FE DE ERRATA ===
echo "=== ENVIANDO CORREO DE FE DE ERRATA ===\n";

try {
    // Preparar datos para el correo
    $datosErrata = [
        'apartamento' => $apartamento,
        'fecha_correccion' => now()->format('d/m/Y H:i:s'),
        'pago_original' => [
            'fecha' => '11/09/2025',
            'monto' => '$40.00',
            'comprobante' => '672850762337'
        ],
        'distribucion_incorrecta' => [
            ['recibo' => 'REC-0325', 'monto' => '$12.55'],
            ['recibo' => 'REC-0425', 'monto' => '$27.45']
        ],
        'distribucion_correcta' => array_map(function($item) {
            return [
                'recibo' => $item['recibo_numero'],
                'monto' => '$' . number_format($item['monto'], 2)
            ];
        }, $nuevaDistribucion)
    ];
    
    // Crear el contenido del correo
    $asunto = 'Fe de Errata - Corrección de Distribución de Pago Global - Apartamento ' . $apartamento->numero;
    
    $mensaje = "\n";
    $mensaje .= "Estimado/a {$apartamento->propietario},\n\n";
    $mensaje .= "Por medio de la presente, le informamos sobre una corrección realizada en la distribución de su pago global:\n\n";
    $mensaje .= "📋 DETALLES DEL PAGO ORIGINAL:\n";
    $mensaje .= "   • Fecha: 11/09/2025\n";
    $mensaje .= "   • Monto: $40.00\n";
    $mensaje .= "   • Comprobante: 672850762337\n\n";
    $mensaje .= "❌ DISTRIBUCIÓN INCORRECTA (ANTERIOR):\n";
    $mensaje .= "   • REC-0325: $12.55\n";
    $mensaje .= "   • REC-0425: $27.45\n\n";
    $mensaje .= "✅ DISTRIBUCIÓN CORRECTA (NUEVA):\n";
    foreach ($nuevaDistribucion as $item) {
        $mensaje .= "   • {$item['recibo_numero']}: $" . number_format($item['monto'], 2) . "\n";
    }
    $mensaje .= "\n";
    $mensaje .= "🔧 MOTIVO DE LA CORRECCIÓN:\n";
    $mensaje .= "Se corrigió el algoritmo de distribución para que los pagos globales se asignen correctamente desde el recibo más reciente hacia los más antiguos por fecha de emisión.\n\n";
    $mensaje .= "📅 Fecha de corrección: " . now()->format('d/m/Y H:i:s') . "\n\n";
    $mensaje .= "Esta corrección no afecta el monto total de su pago, solo mejora la distribución entre sus recibos pendientes.\n\n";
    $mensaje .= "Si tiene alguna consulta, no dude en contactarnos.\n\n";
    $mensaje .= "Atentamente,\n";
    $mensaje .= "Administración del Edificio";
    
    // Enviar correo usando el sistema de correo de Laravel
    if (!empty($apartamento->email)) {
        Mail::raw($mensaje, function ($mail) use ($apartamento, $asunto) {
            $mail->to($apartamento->email, $apartamento->propietario)
                 ->subject($asunto)
                 ->from(config('mail.from.address'), config('mail.from.name'));
        });
        
        echo "✅ Correo de fe de errata enviado a: {$apartamento->email}\n";
        echo "📧 Asunto: {$asunto}\n";
    } else {
        echo "⚠️  No se pudo enviar el correo: el apartamento no tiene email registrado\n";
        
        // Guardar el mensaje en un archivo
        $archivoCorreo = 'fe_errata_apartamento_41_' . date('Y-m-d_H-i-s') . '.txt';
        file_put_contents($archivoCorreo, "ASUNTO: {$asunto}\n\n{$mensaje}");
        echo "💾 Mensaje guardado en: {$archivoCorreo}\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error al enviar correo: " . $e->getMessage() . "\n";
    
    // Guardar el mensaje en un archivo como respaldo
    $archivoCorreo = 'fe_errata_apartamento_41_error_' . date('Y-m-d_H-i-s') . '.txt';
    file_put_contents($archivoCorreo, "ERROR AL ENVIAR CORREO: {$e->getMessage()}\n\nASUNTO: {$asunto}\n\n{$mensaje}");
    echo "💾 Mensaje guardado en: {$archivoCorreo}\n";
}

echo "\n=== PROCESO COMPLETADO ===\n";
echo "🎉 Corrección de pagos y envío de fe de errata finalizados\n";
echo "📊 Resumen:\n";
echo "   • Pagos eliminados: {$pagosIncorrectos->count()}\n";
echo "   • Pagos creados: " . count($nuevaDistribucion) . "\n";
echo "   • Monto redistribuido: $" . number_format($totalNuevaDistribucion, 2) . "\n";
echo "   • Correo enviado: " . (!empty($apartamento->email) ? 'Sí' : 'No (guardado en archivo)') . "\n";

?>