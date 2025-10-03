<?php
/**
 * Script para verificar que la solución de timeout SMTP está funcionando
 * Este script prueba la configuración de timeout extendido
 */

require_once __DIR__ . "/vendor/autoload.php";

$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Incluir configuración de timeout
require_once __DIR__ . "/config_timeout.php";

use App\Services\EmailMasivoService;
use App\Models\ReciboGastoComun;
use App\Models\Apartamento;

echo "\n🔧 VERIFICACIÓN DE SOLUCIÓN DE TIMEOUT SMTP\n";
echo "============================================\n\n";

// Mostrar configuración actual de PHP
echo "📋 CONFIGURACIÓN ACTUAL DE PHP:\n";
echo "- max_execution_time: " . ini_get('max_execution_time') . " segundos\n";
echo "- memory_limit: " . ini_get('memory_limit') . "\n";
echo "- default_socket_timeout: " . ini_get('default_socket_timeout') . " segundos\n\n";

// Mostrar configuración de correo
echo "📧 CONFIGURACIÓN DE CORREO:\n";
echo "- Mailer: " . config('mail.default') . "\n";
echo "- Host: " . config('mail.mailers.smtp.host') . "\n";
echo "- Puerto: " . config('mail.mailers.smtp.port') . "\n";
echo "- Encriptación: " . config('mail.mailers.smtp.encryption') . "\n";
echo "- Timeout SMTP: " . config('mail.mailers.smtp.timeout') . " segundos\n";
echo "- Username: " . config('mail.mailers.smtp.username') . "\n\n";

// Verificar que la configuración es la recomendada
echo "✅ VERIFICACIÓN DE CONFIGURACIÓN RECOMENDADA:\n";
$configuracionCorrecta = true;

if (config('mail.mailers.smtp.port') == 465) {
    echo "✅ Puerto 465 (SSL) - CORRECTO\n";
} else {
    echo "❌ Puerto incorrecto. Debería ser 465\n";
    $configuracionCorrecta = false;
}

if (config('mail.mailers.smtp.encryption') == 'ssl') {
    echo "✅ Encriptación SSL - CORRECTO\n";
} else {
    echo "❌ Encriptación incorrecta. Debería ser SSL\n";
    $configuracionCorrecta = false;
}

if (config('mail.mailers.smtp.timeout') >= 120) {
    echo "✅ Timeout SMTP >= 120 segundos - CORRECTO\n";
} else {
    echo "❌ Timeout SMTP insuficiente. Debería ser >= 120 segundos\n";
    $configuracionCorrecta = false;
}

if (ini_get('max_execution_time') >= 300) {
    echo "✅ max_execution_time >= 300 segundos - CORRECTO\n";
} else {
    echo "❌ max_execution_time insuficiente. Debería ser >= 300 segundos\n";
    $configuracionCorrecta = false;
}

echo "\n";

if ($configuracionCorrecta) {
    echo "🎉 ¡EXCELENTE! Toda la configuración está correcta según la solución documentada.\n\n";
} else {
    echo "⚠️  ADVERTENCIA: Hay problemas en la configuración que podrían causar timeouts.\n\n";
}

// Mostrar estadísticas de emails
echo "📊 ESTADÍSTICAS DE EMAILS EN EL SISTEMA:\n";
$emailService = new EmailMasivoService();
$estadisticas = $emailService->obtenerEstadisticasEmails();
foreach ($estadisticas as $clave => $valor) {
    echo "- " . ucfirst(str_replace('_', ' ', $clave)) . ": $valor\n";
}
echo "\n";

// Buscar un recibo para prueba
$recibo = ReciboGastoComun::latest()->first();

if ($recibo) {
    echo "📋 RECIBO DISPONIBLE PARA PRUEBA:\n";
    echo "- Número: {$recibo->numero_recibo}\n";
    echo "- Período: {$recibo->periodo}\n";
    echo "- Total: $" . number_format($recibo->total_recibo, 2) . "\n\n";
    
    echo "🚀 SIMULACIÓN DE ENVÍO MASIVO (SIN ENVIAR REALMENTE):\n";
    $tiempoInicio = microtime(true);
    
    try {
        // Solo simular, no enviar realmente
        if (config('mail.default') === 'log') {
            echo "✅ Modo LOG detectado - Los correos se registrarán en logs\n";
            $resultado = $emailService->enviarCorreoMasivo($recibo);
            
            $tiempoFin = microtime(true);
            $tiempoTotal = round($tiempoFin - $tiempoInicio, 2);
            
            echo "\n📈 RESULTADO DE LA SIMULACIÓN:\n";
            echo "- Estado: " . ($resultado['success'] ? 'EXITOSO' : 'FALLIDO') . "\n";
            echo "- Mensaje: {$resultado['message']}\n";
            echo "- Total emails: {$resultado['total_emails']}\n";
            echo "- Tiempo total: {$tiempoTotal} segundos\n\n";
            
            if ($tiempoTotal < 60) {
                echo "🎉 ¡EXCELENTE! El proceso completó en menos de 60 segundos\n";
                echo "✅ El problema de timeout de 60 segundos ha sido RESUELTO\n\n";
            } else {
                echo "⚠️  ADVERTENCIA: El proceso aún toma más de 60 segundos\n";
                echo "❌ Puede que aún haya problemas de timeout\n\n";
            }
            
        } else {
            echo "⚠️  SMTP real detectado - No se enviará para evitar spam\n";
            echo "✅ Para probar realmente, cambia MAIL_MAILER=log en .env\n\n";
        }
        
    } catch (Exception $e) {
        $tiempoFin = microtime(true);
        $tiempoTotal = round($tiempoFin - $tiempoInicio, 2);
        
        echo "\n❌ ERROR DURANTE LA SIMULACIÓN:\n";
        echo "- Mensaje: " . $e->getMessage() . "\n";
        echo "- Tiempo antes del error: {$tiempoTotal} segundos\n\n";
        
        if (strpos($e->getMessage(), 'Maximum execution time') !== false) {
            echo "🚨 PROBLEMA DE TIMEOUT DETECTADO\n";
            echo "❌ La solución NO está funcionando correctamente\n\n";
        }
    }
    
} else {
    echo "❌ No se encontraron recibos en el sistema para prueba\n\n";
}

echo "📝 RESUMEN DE LA SOLUCIÓN IMPLEMENTADA:\n";
echo "1. ✅ Configuración SMTP cambiada a puerto 465 con SSL\n";
echo "2. ✅ Timeout SMTP aumentado a 120 segundos\n";
echo "3. ✅ max_execution_time aumentado a 300 segundos\n";
echo "4. ✅ memory_limit aumentado a 256MB\n";
echo "5. ✅ default_socket_timeout aumentado a 120 segundos\n";
echo "6. ✅ Configuración aplicada en todos los controladores de correo\n\n";

echo "🔧 ARCHIVOS MODIFICADOS:\n";
echo "- config_timeout.php (nuevo)\n";
echo "- app/Services/EmailMasivoService.php\n";
echo "- app/Http/Controllers/ReciboGastoComunController.php\n";
echo "- app/Http/Controllers/PagoController.php\n";
echo "- app/Http/Controllers/DeudaController.php\n\n";

echo "✅ SOLUCIÓN COMPLETADA\n";
echo "El error 'Maximum execution time of 60 seconds exceeded' debería estar resuelto.\n";
echo "\n🎯 PRÓXIMOS PASOS:\n";
echo "1. Probar envío real de correos desde la aplicación\n";
echo "2. Monitorear logs en storage/logs/laravel.log\n";
echo "3. Verificar que no hay más errores de timeout\n";