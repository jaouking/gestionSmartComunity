<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;

echo "=== BUSCANDO APARTAMENTO PB-1 ===\n";

$apt = Apartamento::where('numero', 'PB-1')->first();

if ($apt) {
    echo "✅ Apartamento PB-1 encontrado:\n";
    echo "   - ID: {$apt->id}\n";
    echo "   - Propietario: {$apt->propietario}\n";
    echo "   - Estatus: {$apt->estatus_financiero}\n";
    
    $pagos = $apt->pagos()->with('reciboGastoComun')->get();
    echo "   - Total pagos: {$pagos->count()}\n\n";
    
    if ($pagos->count() > 0) {
        echo "=== HISTORIAL DE PAGOS ===\n";
        foreach ($pagos as $pago) {
            $recibo = $pago->reciboGastoComun ? $pago->reciboGastoComun->numero_recibo : 'N/A';
            echo "📋 Pago ID: {$pago->id}\n";
            echo "   - Recibo: {$recibo}\n";
            echo "   - Monto: $" . number_format($pago->monto_pagado, 2) . "\n";
            echo "   - Estado: {$pago->estado}\n";
            echo "   - Fecha: {$pago->fecha_pago}\n";
            echo "   - Observaciones: {$pago->observaciones}\n";
            echo "   " . str_repeat("-", 40) . "\n";
        }
    } else {
        echo "❌ No se encontraron pagos para este apartamento\n";
    }
} else {
    echo "❌ Apartamento PB-1 NO encontrado\n";
}

echo "\n=== VERIFICANDO TODOS LOS APARTAMENTOS ===\n";
$todosApartamentos = Apartamento::all();
echo "Total apartamentos en BD: {$todosApartamentos->count()}\n";

foreach ($todosApartamentos as $apartamento) {
    if (strpos($apartamento->numero, 'PB') !== false) {
        echo "🏠 {$apartamento->numero} (ID: {$apartamento->id}) - {$apartamento->propietario}\n";
    }
}