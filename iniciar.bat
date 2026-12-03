@echo off
title BUJIC Cargas - Iniciando
cd /d "%~dp0"

echo Iniciando servidor web...
start "BUJIC Servidor" cmd /k "php artisan serve"

echo Iniciando worker de cargas...
start "BUJIC Worker" cmd /k "php artisan queue:work --timeout=3600 --tries=1 --sleep=3"

echo Abriendo el navegador...
ping -n 4 127.0.0.1 >nul
start "" "http://127.0.0.1:8000"

exit
