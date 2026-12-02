@echo off
setlocal EnableExtensions
cd /d "%~dp0"

set "MAP_ID=3"
set "EXPORT_DIR=public-map-export"
set "NODE_VERSION=24.21.0"

echo.
echo ==================================================
echo  DIGITAL SCHOOL MAP - STATIC EXPORT
echo ==================================================
echo.

where fnm >nul 2>nul
if errorlevel 1 goto :fallback_node

echo Menggunakan Node.js %NODE_VERSION% melalui fnm...
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c node --version
if errorlevel 1 (
    echo ERROR: Node.js %NODE_VERSION% belum tersedia di fnm.
    echo Jalankan: fnm install %NODE_VERSION%
    goto :failed
)
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c npm --version
if errorlevel 1 (
    echo ERROR: npm tidak ditemukan dalam instalasi Node.js %NODE_VERSION%.
    goto :failed
)
echo.
echo [1/2] Building Vite assets...
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c npm run build
if errorlevel 1 goto :failed
goto :export_map

:fallback_node
for /f "delims=" %%V in ('node --version 2^>nul') do set "ACTIVE_NODE=%%V"
if not defined ACTIVE_NODE (
    echo ERROR: Node.js tidak ditemukan.
    goto :failed
)
echo Node aktif: %ACTIVE_NODE%
node -e "const [major,minor]=process.versions.node.split('.').map(Number);const ok=(major===20&&minor>=19)||(major>=22&&(major>22||minor>=12));process.exit(ok?0:1)"
if errorlevel 1 (
    echo ERROR: Vite 8 memerlukan Node.js 20.19+ atau 22.12+.
    goto :failed
)
where npm.cmd >nul 2>nul
if errorlevel 1 (
    echo ERROR: npm.cmd tidak ditemukan di PATH.
    goto :failed
)
echo.
echo [1/2] Building Vite assets...
call npm.cmd run build
if errorlevel 1 goto :failed

:export_map
echo.
echo [2/2] Exporting denah dari database Laravel lokal...
php artisan map:export-public %MAP_ID% --output=%EXPORT_DIR%
if errorlevel 1 goto :failed

echo.
echo Export selesai: %EXPORT_DIR%\index.html
echo Buka PREVIEW-PUBLIC-MAP.bat untuk memeriksa hasil.
echo.
pause
exit /b 0

:failed
echo.
echo EXPORT GAGAL. Periksa pesan error di atas.
echo Pastikan Node.js, npm, vendor, dan database Laravel tersedia.
echo.
pause
exit /b 1
