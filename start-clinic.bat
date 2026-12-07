@echo off
cd /D "%~dp0"
echo Starting Clinic Management System...
echo.
echo [1] Starting Real-time WebSocket + Escalation Server (port 8080)...
start "Clinic WebSocket Server" cmd /k "D:\xampp\php\php.exe artisan clinic:ws-serve"
echo [2] Starting Laravel Web Server (http://127.0.0.1:8000)...
start "Clinic Web Server" cmd /k "D:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000"
echo.
echo Open http://127.0.0.1:8000 in your browser.
