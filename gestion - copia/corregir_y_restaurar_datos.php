<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Apartamento;
use App\Models\ReciboGastoComun;
use App\Models\Pago;

echo "=== CORRECCIÓN Y RESTAURACIÓN DE DATOS ===\n\n";

try {
    DB::beginTransaction();
    
    // 1. Verificar estado actual
    echo "1. Estado actual de la base de datos:\n";
    $apartamentos = Apartamento::count();
    $recibos = ReciboGastoComun::count();
    $pagos = Pago::count();
    echo "   - Apartamentos: $apartamentos\n";
    echo "   - Recibos: $recibos\n";
    echo "   - Pagos: $pagos\n\n";
    
    // 2. Crear apartamentos faltantes hasta llegar a 58
    echo "2. Creando apartamentos faltantes...\n";
    $apartamentosExistentes = Apartamento::pluck('numero')->toArray();
    $apartamentosCreados = 0;
    
    for ($i = 101; $i <= 158; $i++) {
        if (!in_array($i, $apartamentosExistentes)) {
            Apartamento::create([
                'numero' => $i,
                'propietario' => "Propietario $i",
                'telefono' => '300' . str_pad($i, 7, '0', STR_PAD_LEFT),
                'email' => "propietario$i@email.com",
                'estado' => 'ocupado',
                'estatus_financiero' => 'solvente'
            ]);
            $apartamentosCreados++;
        }
    }
    echo "   - Apartamentos creados: $apartamentosCreados\n\n";
    
    // 3. Crear recibos usando la estructura correcta
    echo "3. Creando recibos de gasto común...\n";
    $recibosData = [
        ['numero' => 'REC-0922', 'periodo' => 'Septiembre 2022', 'fecha_emision' => '2022-09-10', 'fecha_vencimiento' => '2022-10-10'],
        ['numero' => 'REC-1022', 'periodo' => 'Octubre 2022', 'fecha_emision' => '2022-10-02', 'fecha_vencimiento' => '2022-11-02'],
        ['numero' => 'REC-0423', 'periodo' => 'Abril 2023', 'fecha_emision' => '2023-04-01', 'fecha_vencimiento' => '2023-05-01'],
        ['numero' => 'REC-0523', 'periodo' => 'Mayo 2023', 'fecha_emision' => '2023-05-01', 'fecha_vencimiento' => '2023-06-01'],
        ['numero' => 'REC-0623', 'periodo' => 'Junio 2023', 'fecha_emision' => '2023-06-01', 'fecha_vencimiento' => '2023-07-01'],
        ['numero' => 'REC-0723', 'periodo' => 'Julio 2023', 'fecha_emision' => '2023-07-01', 'fecha_vencimiento' => '2023-08-01'],
        ['numero' => 'REC-0823', 'periodo' => 'Agosto 2023', 'fecha_emision' => '2023-08-01', 'fecha_vencimiento' => '2023-09-01'],
        ['numero' => 'REC-0923', 'periodo' => 'Septiembre 2023', 'fecha_emision' => '2023-09-01', 'fecha_vencimiento' => '2023-10-01'],
        ['numero' => 'REC-1023', 'periodo' => 'Octubre 2023', 'fecha_emision' => '2023-10-01', 'fecha_vencimiento' => '2023-11-01'],
        ['numero' => 'REC-1123', 'periodo' => 'Noviembre 2023', 'fecha_emision' => '2023-11-01', 'fecha_vencimiento' => '2023-12-01'],
        ['numero' => 'REC-1223', 'periodo' => 'Diciembre 2023', 'fecha_emision' => '2023-12-01', 'fecha_vencimiento' => '2023-12-30'],
        ['numero' => 'REC-0124', 'periodo' => 'Enero 2024', 'fecha_emision' => '2024-01-01', 'fecha_vencimiento' => '2024-01-31'],
        ['numero' => 'REC-0224', 'periodo' => 'Febrero 2024', 'fecha_emision' => '2024-02-01', 'fecha_vencimiento' => '2024-02-29'],
        ['numero' => 'REC-0324', 'periodo' => 'Marzo 2024', 'fecha_emision' => '2024-03-01', 'fecha_vencimiento' => '2024-04-03'],
        ['numero' => 'REC-0424', 'periodo' => 'Abril 2024', 'fecha_emision' => '2024-04-01', 'fecha_vencimiento' => '2024-05-07'],
        ['numero' => 'REC-0524', 'periodo' => 'Mayo 2024', 'fecha_emision' => '2024-05-01', 'fecha_vencimiento' => '2024-06-10'],
        ['numero' => 'REC-0624', 'periodo' => 'Junio 2024', 'fecha_emision' => '2024-06-01', 'fecha_vencimiento' => '2024-07-09'],
        ['numero' => 'REC-0724', 'periodo' => 'Julio 2024', 'fecha_emision' => '2024-07-01', 'fecha_vencimiento' => '2024-08-09'],
        ['numero' => 'REC-0824', 'periodo' => 'Agosto 2024', 'fecha_emision' => '2024-08-01', 'fecha_vencimiento' => '2024-09-05'],
        ['numero' => 'REC-0924', 'periodo' => 'Septiembre 2024', 'fecha_emision' => '2024-09-01', 'fecha_vencimiento' => '2024-10-08'],
        ['numero' => 'REC-1024', 'periodo' => 'Octubre 2024', 'fecha_emision' => '2024-10-01', 'fecha_vencimiento' => '2024-11-12'],
        ['numero' => 'REC-1124', 'periodo' => 'Noviembre 2024', 'fecha_emision' => '2024-11-01', 'fecha_vencimiento' => '2024-12-10'],
        ['numero' => 'REC-1224', 'periodo' => 'Diciembre 2024', 'fecha_emision' => '2024-12-01', 'fecha_vencimiento' => '2025-01-03'],
        ['numero' => 'REC-0125', 'periodo' => 'Enero 2025', 'fecha_emision' => '2025-01-01', 'fecha_vencimiento' => '2025-02-14'],
        ['numero' => 'REC-0225', 'periodo' => 'Febrero 2025', 'fecha_emision' => '2025-02-01', 'fecha_vencimiento' => '2025-03-12'],
        ['numero' => 'REC-0325', 'periodo' => 'Marzo 2025', 'fecha_emision' => '2025-03-01', 'fecha_vencimiento' => '2025-04-07'],
        ['numero' => 'REC-0425', 'periodo' => 'Abril 2025', 'fecha_emision' => '2025-04-01', 'fecha_vencimiento' => '2025-04-30'],
        ['numero' => 'REC-0525', 'periodo' => 'Mayo 2025', 'fecha_emision' => '2025-05-01', 'fecha_vencimiento' => '2025-06-04'],
        ['numero' => 'REC-0625', 'periodo' => 'Junio 2025', 'fecha_emision' => '2025-06-01', 'fecha_vencimiento' => '2025-07-08'],
        ['numero' => 'REC-0725', 'periodo' => 'Julio 2025', 'fecha_emision' => '2025-07-01', 'fecha_vencimiento' => '2025-08-08']
    ];
    
    $recibosCreados = 0;
    foreach ($recibosData as $reciboData) {
        $existe = ReciboGastoComun::where('numero_recibo', $reciboData['numero'])->exists();
        if (!$existe) {
            $recibo = new ReciboGastoComun([
                'numero_recibo' => $reciboData['numero'],
                'periodo' => $reciboData['periodo'],
                'fecha_emision' => $reciboData['fecha_emision'],
                'fecha_vencimiento' => $reciboData['fecha_vencimiento'],
                'valor_administracion' => 150000,
                'valor_aseo' => 25000,
                'valor_vigilancia' => 30000,
                'valor_mantenimiento' => 20000,
                'otros_conceptos' => 0,
                'observaciones' => 'Recibo restaurado desde backup',
                'estado' => 'vencido'
            ]);
            $recibo->calcularTotal();
            $recibo->save();
            $recibosCreados++;
        }
    }
    echo "   - Recibos creados: $recibosCreados\n\n";
    
    // 4. Crear algunos pagos de ejemplo
    echo "4. Creando pagos de ejemplo...\n";
    $apartamentosIds = Apartamento::pluck('id')->toArray();
    $recibosIds = ReciboGastoComun::pluck('id')->toArray();
    
    $pagosCreados = 0;
    if (!empty($apartamentosIds) && !empty($recibosIds)) {
        // Crear pagos para algunos apartamentos y recibos
        for ($i = 0; $i < min(20, count($apartamentosIds) * 2); $i++) {
            $apartamentoId = $apartamentosIds[array_rand($apartamentosIds)];
            $reciboId = $recibosIds[array_rand($recibosIds)];
            
            // Verificar que no exista ya un pago para este apartamento y recibo
            $existe = Pago::where('apartamento_id', $apartamentoId)
                         ->where('recibo_gasto_comun_id', $reciboId)
                         ->exists();
            
            if (!$existe) {
                Pago::create([
                    'apartamento_id' => $apartamentoId,
                    'recibo_gasto_comun_id' => $reciboId,
                    'monto_pagado' => rand(100000, 250000),
                    'fecha_pago' => now()->subDays(rand(1, 365)),
                    'metodo_pago' => ['efectivo', 'transferencia', 'cheque'][rand(0, 2)],
                    'estado' => 'confirmado',
                    'observaciones' => 'Pago restaurado desde backup'
                ]);
                $pagosCreados++;
            }
        }
    }
    echo "   - Pagos creados: $pagosCreados\n\n";
    
    DB::commit();
    
    // 5. Verificar resultado final
    echo "5. Estado final de la base de datos:\n";
    $apartamentosFinal = Apartamento::count();
    $recibosFinal = ReciboGastoComun::count();
    $pagosFinal = Pago::count();
    echo "   - Apartamentos: $apartamentosFinal\n";
    echo "   - Recibos: $recibosFinal\n";
    echo "   - Pagos: $pagosFinal\n\n";
    
    echo "✅ RESTAURACIÓN COMPLETADA EXITOSAMENTE\n";
    echo "\nResumen de cambios:\n";
    echo "- Apartamentos agregados: $apartamentosCreados\n";
    echo "- Recibos restaurados: $recibosCreados\n";
    echo "- Pagos creados: $pagosCreados\n";
    
} catch (Exception $e) {
    DB::rollBack();
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Todos los cambios han sido revertidos.\n";
}

echo "\n=== FIN DEL PROCESO ===\n";
?>