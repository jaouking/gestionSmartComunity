<?php

require_once 'vendor/autoload.php';

// Cargar configuración de Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Mail;

echo "<h2>Prueba de envío de correo - Configuración SSL Puerto 465</h2>";
echo "<p>Configuración actual:</p>";
echo "<ul>";
echo "<li>Host: " . config('mail.mailers.smtp.host') . "</li>";
echo "<li>Puerto: " . config('mail.mailers.smtp.port') . "</li>";
echo "<li>Encriptación: " . config('mail.mailers.smtp.encryption') . "</li>";
echo "<li>Timeout: " . config('mail.mailers.smtp.timeout') . " segundos</li>";
echo "<li>Usuario: " . config('mail.mailers.smtp.username') . "</li>";
echo "</ul>";
echo "<hr>";

try {
    $startTime = microtime(true);
    
    Mail::raw('Este es un correo de prueba enviado desde Laravel con configuración SSL puerto 465.', function ($message) {
        $message->to('residenciasalfa.quenda@gmail.com')
                ->subject('Prueba Laravel - SSL Puerto 465')
                ->from(config('mail.from.address'), config('mail.from.name'));
    });
    
    $endTime = microtime(true);
    $executionTime = round(($endTime - $startTime), 2);
    
    echo "<div style='color: green; font-weight: bold;'>";
    echo "✅ ¡Correo enviado exitosamente!<br>";
    echo "⏱️ Tiempo de ejecución: {$executionTime} segundos";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; font-weight: bold;'>";
    echo "❌ Error al enviar correo:<br>";
    echo "Tipo: " . get_class($e) . "<br>";
    echo "Mensaje: " . $e->getMessage() . "<br>";
    echo "Archivo: " . $e->getFile() . ":" . $e->getLine();
    echo "</div>";
}

echo "<hr>";
echo "<p><strong>Nota:</strong> Si el correo se envía exitosamente, el problema de timeout está resuelto.</p>";
?>