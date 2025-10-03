<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar configuración de Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Apartamento;
use App\Models\Pago;
use App\Models\ReciboGastoComun;

echo "=== VERIFICACIÓN DEL ESTADO DEL SISTEMA ===\n\n";

// Verificar pagos
$totalPagos = Pago::count();
echo "📊 PAGOS EN EL SISTEMA: {$totalPagos}\n";

// Verificar recibos
$totalRecibos = ReciboGastoComun::count();
echo "📊 RECIBOS EN EL SISTEMA: {$totalRecibos}\n";

// Verificar apartamentos
$totalApartamentos = Apartamento::count();
$solventes = Apartamento::where('estatus_financiero', 'solvente')->count();
$deudores = Apartamento::where('estatus_financiero', 'deudor')->count();
$morosos = Apartamento::where('estatus_financiero', 'moroso')->count();

echo "\n📊 APARTAMENTOS:\n";
echo "   Total: {$totalApartamentos}\n";
echo "   Solventes: {$solventes}\n";
echo "   Deudores: {$deudores}\n";
echo "   Morosos: {$morosos}\n";

// Verificar saldos pendientes
$apartamentosConSaldo = Apartamento::get()->filter(function($apt) {
    return $apt->saldo_pendiente > 0;
})->count();

echo "\n💰 SALDOS PENDIENTES:\n";
echo "   Apartamentos con saldo > 0: {$apartamentosConSaldo}\n";

// Verificar consistencia
echo "\n✅ VERIFICACIÓN DE CONSISTENCIA:\n";

if ($totalPagos == 0 && $totalRecibos == 0) {
    echo "   ✓ Sistema limpio: 0 pagos y 0 recibos\n";
} else {
    echo "   ❌ Sistema no está limpio\n";
}

if ($solventes == $totalApartamentos) {
    echo "   ✓ Todos los apartamentos son solventes\n";
} else {
    echo "   ❌ No todos los apartamentos son solventes\n";
}

if ($apartamentosConSaldo == 0) {
    echo "   ✓ Ningún apartamento tiene saldo pendiente\n";
} else {
    echo "   ❌ Algunos apartamentos tienen saldo pendiente\n";
}

echo "\n🎉 ESTADO ESPERADO DESPUÉS DEL SCRIPT:\n";
echo "   - 0 pagos en el sistema ✓\n";
echo "   - 0 recibos en el sistema ✓\n";
echo "   - Todos los apartamentos solventes ✓\n";
echo "   - Todos los saldos pendientes en $0.00 ✓\n";

echo "\n=== VERIFICACIÓN COMPLETADA ===\n";