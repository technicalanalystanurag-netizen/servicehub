
@echo off
title ServiceHub Project Launcher
color 0A

set "PROJECT=C:\Users\LENOVO\Desktop\AI\servicehub"

echo ==========================================
echo       SERVICEHUB PROJECT LAUNCHER
echo ==========================================
echo.

cd /d "%PROJECT%"

if not exist artisan (
    echo ERROR: Laravel project not found!
    pause
    exit /b 1
)

where php >nul 2>&1
if errorlevel 1 (
    echo ERROR: PHP is not installed or not in PATH.
    pause
    exit /b 1
)

where npm >nul 2>&1
if errorlevel 1 (
    echo ERROR: NPM is not installed or not in PATH.
    pause
    exit /b 1
)

echo [1/3] Starting Laravel Server...
start "ServiceHub Laravel" cmd /k "cd /d "%PROJECT%" && php artisan serve --host=127.0.0.1 --port=8001"

timeout /t 3 /nobreak >nul

echo [2/3] Starting Vite Server...
start "ServiceHub Vite" cmd /k "cd /d "%PROJECT%" && npm run dev -- --host 127.0.0.1"

timeout /t 5 /nobreak >nul

echo [3/3] Opening ServiceHub...
start "" "http://127.0.0.1:8001"

echo.
echo ==========================================
echo Laravel: http://127.0.0.1:8001
echo Vite:    http://127.0.0.1:5173
echo ==========================================
echo.
echo Keep both server windows open.
pause
