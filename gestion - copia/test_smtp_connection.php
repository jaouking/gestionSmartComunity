<?php

// Script simple para probar conexión SMTP sin PHPMailer
echo "<h2>Prueba de conexión SMTP a Gmail</h2>";
echo "<p>Probando conexión a smtp.gmail.com:587</p>";
echo "<hr>";

// Configuración
$host = 'smtp.gmail.com';
$port = 587;
$timeout = 30;

// Probar conexión básica
echo "<h3>1. Probando conexión básica al servidor SMTP...</h3>";
$start_time = microtime(true);

$socket = @fsockopen($host, $port, $errno, $errstr, $timeout);

if ($socket) {
    $end_time = microtime(true);
    $connection_time = round(($end_time - $start_time) * 1000, 2);
    echo "<p style='color: green;'>✓ Conexión exitosa a $host:$port</p>";
    echo "<p>Tiempo de conexión: {$connection_time}ms</p>";
    
    // Leer respuesta del servidor
    $response = fgets($socket, 512);
    echo "<p><strong>Respuesta del servidor:</strong> " . htmlspecialchars(trim($response)) . "</p>";
    
    fclose($socket);
} else {
    echo "<p style='color: red;'>✗ Error de conexión: $errstr ($errno)</p>";
}

echo "<hr>";

// Probar configuración de PHP
echo "<h3>2. Verificando configuración de PHP...</h3>";
echo "<ul>";
echo "<li>PHP Version: " . phpversion() . "</li>";
echo "<li>OpenSSL: " . (extension_loaded('openssl') ? '<span style="color: green;">✓ Habilitado</span>' : '<span style="color: red;">✗ Deshabilitado</span>') . "</li>";
echo "<li>cURL: " . (extension_loaded('curl') ? '<span style="color: green;">✓ Habilitado</span>' : '<span style="color: red;">✗ Deshabilitado</span>') . "</li>";
echo "<li>Socket: " . (extension_loaded('sockets') ? '<span style="color: green;">✓ Habilitado</span>' : '<span style="color: red;">✗ Deshabilitado</span>') . "</li>";
echo "<li>allow_url_fopen: " . (ini_get('allow_url_fopen') ? '<span style="color: green;">✓ Habilitado</span>' : '<span style="color: red;">✗ Deshabilitado</span>') . "</li>";
echo "<li>default_socket_timeout: " . ini_get('default_socket_timeout') . " segundos</li>";
echo "<li>max_execution_time: " . ini_get('max_execution_time') . " segundos</li>";
echo "</ul>";

echo "<hr>";

// Probar resolución DNS
echo "<h3>3. Probando resolución DNS...</h3>";
$ip = gethostbyname($host);
if ($ip !== $host) {
    echo "<p style='color: green;'>✓ DNS resuelto: $host → $ip</p>";
} else {
    echo "<p style='color: red;'>✗ Error en resolución DNS para $host</p>";
}

echo "<hr>";

// Información de red
echo "<h3>4. Información adicional...</h3>";
echo "<p><strong>Servidor:</strong> " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Desconocido') . "</p>";
echo "<p><strong>Sistema operativo:</strong> " . PHP_OS . "</p>";
echo "<p><strong>Arquitectura:</strong> " . php_uname('m') . "</p>";

// Sugerencias
echo "<hr>";
echo "<h3>5. Posibles soluciones:</h3>";
echo "<ul>";
echo "<li>Verificar que el firewall no esté bloqueando el puerto 587</li>";
echo "<li>Confirmar que las credenciales de Gmail sean correctas</li>";
echo "<li>Verificar que la autenticación de 2 factores esté habilitada y se use una contraseña de aplicación</li>";
echo "<li>Aumentar el timeout en la configuración de Laravel</li>";
echo "<li>Verificar la configuración de red del servidor</li>";
echo "</ul>";

?>