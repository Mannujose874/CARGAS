@echo off
REM Cierra las ventanas del servidor y del worker abiertas por iniciar.bat
taskkill /FI "WINDOWTITLE eq BUJIC Servidor*" /T /F >nul 2>&1
taskkill /FI "WINDOWTITLE eq BUJIC Worker*" /T /F >nul 2>&1
echo Servicios detenidos.
ping -n 3 127.0.0.1 >nul
