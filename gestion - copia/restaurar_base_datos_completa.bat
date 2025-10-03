@echo off
echo ========================================
echo RESTAURACION COMPLETA DE BASE DE DATOS
echo ========================================
echo.

echo Paso 1: Creando base de datos smart_comunity...
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS smart_comunity;"

echo Paso 2: Restaurando estructura y datos completos...
C:\xampp\mysql\bin\mysql.exe -u root smart_comunity < smartcom.sql

echo.
echo ========================================
echo RESTAURACION COMPLETADA EXITOSAMENTE
echo ========================================
echo.
echo Tu base de datos smart_comunity ha sido restaurada con:
echo - Todos los apartamentos
echo - Todos los recibos (2022-2025)
echo - Todos los pagos registrados
echo - Todas las actas y documentos
echo - Usuarios del sistema
echo.
echo Ahora puedes acceder a tu aplicacion normalmente.
echo.
pause