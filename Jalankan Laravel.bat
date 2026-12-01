@echo off
setlocal
set "PROJECT_DIR=D:\laragon\www\digital-school-map"

echo ================================================
echo  DIGITAL SCHOOL MAP - LARAVEL SERVER
echo ================================================

if not exist "%PROJECT_DIR%\artisan" (
    echo [ERROR] Folder project Laravel tidak ditemukan:
    echo %PROJECT_DIR%
    pause
    exit /b 1
)

where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Perintah PHP tidak ditemukan di PATH Windows.
    echo Buka Laragon lalu pastikan PHP dapat dijalankan dari CMD.
    pause
    exit /b 1
)

cd /d "%PROJECT_DIR%"
echo PHP aktif:
php -v
echo.
echo Menjalankan php artisan serve...
php artisan serve

echo.
echo Laravel berhenti. Tekan tombol apa saja untuk menutup jendela.
pause >nul
