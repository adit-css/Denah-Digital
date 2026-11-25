@echo off
setlocal
cd /d "%~dp0"

set "MAP_ID=3"
set "EXPORT_DIR=public-map-export"

echo.
echo Membuat build CSS dan JavaScript...
call npm run build
if errorlevel 1 goto :failed

echo.
echo Mengekspor denah dari database Laravel lokal...
php artisan map:export-public %MAP_ID% --output=%EXPORT_DIR%
if errorlevel 1 goto :failed

echo.
echo Ekspor selesai: %EXPORT_DIR%\index.html
echo Buka index.html untuk memeriksa hasil sebelum publikasi.
start "" "%CD%\%EXPORT_DIR%"
pause
exit /b 0

:failed
echo Ekspor gagal. Periksa pesan error di atas.
pause
exit /b 1
