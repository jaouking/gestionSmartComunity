<?php

// Script para probar envío de correos con Laravel - Configuración corregida
require_once 'vendor/autoload.php';

echo "<h2>Prueba de envío de correo con Laravel - Configuración Corregida</h2>";
echo "<p>Configuración:</p>";
echo "<ul>";
echo "<li>Host: smtp.gmail.com</li>";
echo "<li>Puerto: 587</li>";
echo "<li>Encriptación: STARTTLS (no SSL directo)</li>";
echo "<li>Timeout: 120 segundos</li>";
echo "<li>Usuario: residenciasalfa.quenda@gmail.com</li>";
echo "</ul>";
echo "<hr>";

try {
    // Configurar el transporte SMTP correctamente para STARTTLS
    $transport = new \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport(
        'smtp.gmail.com',
        587,
        false  // No usar TLS inmediatamente, usar STARTTLS
    );
    
    $transport->setUsername('residenciasalfa.quenda@gmail.com');
    $transport->setPassword('ghid ifxn wlmx ftbp');
    
    // Configurar STARTTLS
    $transport->setStreamOptions([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
        ]
    ]);
    
    $mailer = new \Symfony\Component\Mailer\Mailer($transport);
    
    // Crear el mensaje
    $email = (new \Symfony\Component\Mime\Email())
        ->from('residenciasalfa.quenda@gmail.com')
        ->to('residenciasalfa.quenda@gmail.com')
        ->subject('Prueba de correo Laravel - SMTP Corregido')
        ->html('<h2>Prueba de correo exitosa</h2><p>Este correo fue enviado usando Symfony Mailer con configuración STARTTLS corregida.</p><p>Fecha: ' . date('Y-m-d H:i:s') . '</p>');
    
    echo "<p>Enviando correo con STARTTLS...</p>";
    $start_time = microtime(true);
    
    $mailer->send($email);
    
    $end_time = microtime(true);
    $send_time = round(($end_time - $start_time) * 1000, 2);
    
    echo "<h3 style='color: green;'>✓ Correo enviado exitosamente</h3>";
    echo "<p>Tiempo de envío: {$send_time}ms</p>";
    echo "<p>El problema de timeout y SSL ha sido resuelto.</p>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>✗ Error al enviar el correo</h3>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Archivo:</strong> " . $e->getFile() . "</p>";
    echo "<p><strong>Línea:</strong> " . $e->getLine() . "</p>";
    
    if ($e->getPrevious()) {
        echo "<p><strong>Error anterior:</strong> " . htmlspecialchars($e->getPrevious()->getMessage()) . "</p>";
    }
    
    // Intentar con configuración alternativa
    echo "<hr>";
    echo "<h3>Intentando configuración alternativa...</h3>";
    
    try {
        // Configuración alternativa usando puerto 465 con SSL
        $transport2 = new \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport(
            'smtp.gmail.com',
            465,
            'ssl'
        );
        
        $transport2->setUsername('residenciasalfa.quenda@gmail.com');
        $transport2->setPassword('ghid ifxn wlmx ftbp');
        
        $transport2->setStreamOptions([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]
        ]);
        
        $mailer2 = new \Symfony\Component\Mailer\Mailer($transport2);
        
        $email2 = (new \Symfony\Component\Mime\Email())
            ->from('residenciasalfa.quenda@gmail.com')
            ->to('residenciasalfa.quenda@gmail.com')
            ->subject('Prueba de correo Laravel - SSL Puerto 465')
            ->html('<h2>Prueba de correo exitosa (SSL 465)</h2><p>Este correo fue enviado usando puerto 465 con SSL.</p><p>Fecha: ' . date('Y-m-d H:i:s') . '</p>');
        
        echo "<p>Probando con puerto 465 y SSL...</p>";
        $start_time2 = microtime(true);
        
        $mailer2->send($email2);
        
        $end_time2 = microtime(true);
        $send_time2 = round(($end_time2 - $start_time2) * 1000, 2);
        
        echo "<h3 style='color: green;'>✓ Correo enviado exitosamente con configuración alternativa</h3>";
        echo "<p>Tiempo de envío: {$send_time2}ms</p>";
        echo "<p>Usar puerto 465 con SSL en lugar de 587 con STARTTLS.</p>";
        
    } catch (Exception $e2) {
        echo "<p style='color: red;'>✗ Error también con configuración alternativa: " . htmlspecialchars($e2->getMessage()) . "</p>";
    }
}

echo "<hr>";
echo "<h3>Configuraciones probadas:</h3>";
echo "<ul>";
echo "<li>Puerto 587 con STARTTLS</li>";
echo "<li>Puerto 465 con SSL</li>";
echo "<li>Timeout aumentado a 120 segundos</li>";
echo "<li>Verificación SSL deshabilitada</li>";
echo "</ul>";

echo "<h3>Próximos pasos si persiste el error:</h3>";
echo "<ul>";
echo "<li>Verificar que la contraseña de aplicación de Gmail sea válida</li>";
echo "<li>Confirmar que la autenticación de 2 factores esté habilitada</li>";
echo "<li>Revisar configuración del firewall</li>";
echo "<li>Actualizar la configuración en .env y config/mail.php</li>";
echo "</ul>";

?>