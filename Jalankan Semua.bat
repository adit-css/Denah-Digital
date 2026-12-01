@echo off
setlocal
set "PROJECT_DIR=D:\laragon\www\digital-school-map"
set "VITE_SCRIPT=%~dp0Jalankan Vite.bat"

echo ================================================
echo  DIGITAL SCHOOL MAP - START ALL
echo ================================================

if not exist "%PROJECT_DIR%\artisan" (
    echo [ERROR] Folder project Laravel tidak ditemukan:
    echo %PROJECT_DIR%
    pause
    exit /b 1
)
if not exist "%PROJECT_DIR%\package.json" (
    echo [ERROR] package.json tidak ditemukan di:
    echo %PROJECT_DIR%
    pause
    exit /b 1
)
if not exist "%VITE_SCRIPT%" (
    echo [ERROR] Jalankan Vite.bat tidak ditemukan.
    echo Pastikan semua file hasil ekstrak berada dalam folder yang sama.
    pause
    exit /b 1
)
where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP tidak ditemukan. Pastikan Laragon/PHP sudah aktif di PATH.
    pause
    exit /b 1
)
where fnm >nul 2>&1
if errorlevel 1 (
    echo [ERROR] FNM tidak ditemukan di PATH Windows.
    echo Pastikan instalasi FNM sudah masuk PATH Windows.
    pause
    exit /b 1
)

start "Laravel - php artisan serve" cmd /k "cd /d D:\laragon\www\digital-school-map && php artisan serve"
start "Vite - npm run dev" cmd /k call "%VITE_SCRIPT%"

echo.
echo Laravel dan Vite dibuka di dua jendela terminal terpisah.
echo Tunggu sampai keduanya aktif, lalu akses:
echo http://127.0.0.1:8000
echo.
echo Jangan tutup kedua jendela terminal selama web digunakan.
timeout /t 3 >nul
