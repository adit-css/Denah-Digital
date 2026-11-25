@echo off
setlocal
cd /d "%~dp0"

if not exist "public-map-export\index.html" (
    echo Folder public-map-export belum tersedia.
    echo Jalankan EXPORT-MAP-ONLY.bat terlebih dahulu.
    pause
    exit /b 1
)

start "Digital School Map Preview Server" cmd /k "cd /d "%CD%" && php -S 127.0.0.1:8088 -t public-map-export"
timeout /t 2 >nul
start "" http://127.0.0.1:8088

echo Preview server berjalan di http://127.0.0.1:8088
pause
