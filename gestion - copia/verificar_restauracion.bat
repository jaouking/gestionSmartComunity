@echo off
echo ========================================
echo VERIFICACION DE RESTAURACION
echo ========================================
echo.

echo Verificando conexion a MySQL...
C:\xampp\mysql\bin\mysql.exe -u root -e "SELECT 'MySQL funcionando correctamente' as Estado;"

echo.
echo Verificando base de datos smart_comunity...
C:\xampp\mysql\bin\mysql.exe -u root -e "USE smart_comunity; SELECT 'Base de datos existe' as Estado;"

echo.
echo Contando registros en tablas principales...
C:\xampp\mysql\bin\mysql.exe -u root smart_comunity -e "SELECT 'Apartamentos' as Tabla, COUNT(*) as Registros FROM apartamentos UNION SELECT 'Recibos', COUNT(*) FROM recibo_gasto_comuns UNION SELECT 'Pagos', COUNT(*) FROM pagos UNION SELECT 'Usuarios', COUNT(*) FROM users;"

echo.
echo ========================================
echo VERIFICACION COMPLETADA
echo ========================================
pause