@echo off
setlocal EnableExtensions
cd /d "%~dp0"

set "MAP_ID=3"
set "WORKER_NAME=digital-school-map-public"
set "WORKER_URL=https://digital-school-map-public.adits.workers.dev/"
set "EXPORT_DIR=public-map-export"
set "WRANGLER_CONFIG=wrangler-public-map.jsonc"
set "NODE_VERSION=24.21.0"

echo.
echo ==================================================
echo  DIGITAL SCHOOL MAP - EXPORT AND WORKER PUBLISH
echo ==================================================
echo.

if not exist "%WRANGLER_CONFIG%" (
    echo ERROR: Konfigurasi %WRANGLER_CONFIG% tidak ditemukan.
    goto :failed
)

where fnm >nul 2>nul
if errorlevel 1 goto :fallback_node

echo [0/4] Checking Node.js and npm runtime...
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c node --version
if errorlevel 1 (
    echo ERROR: Node.js %NODE_VERSION% tidak tersedia melalui FNM.
    echo Jalankan: fnm install %NODE_VERSION%
    goto :failed
)
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c npm --version
if errorlevel 1 (
    echo ERROR: npm tidak ditemukan pada Node.js %NODE_VERSION%.
    goto :failed
)
goto :build_with_fnm

:fallback_node
for /f "delims=" %%V in ('node --version 2^>nul') do set "ACTIVE_NODE=%%V"
if not defined ACTIVE_NODE (
    echo ERROR: Node.js tidak ditemukan.
    goto :failed
)
node -e "const [a,b]=process.versions.node.split('.').map(Number);process.exit((a===20&&b>=19)||(a>=22&&(a>22||b>=12))?0:1)"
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
echo [1/4] Building Vite assets...
call npm.cmd run build
if errorlevel 1 goto :failed
goto :after_build

:build_with_fnm
echo Menggunakan Node.js %NODE_VERSION% melalui FNM.
echo.
echo [1/4] Building Vite assets...
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c npm run build
if errorlevel 1 goto :failed

:after_build
echo.
echo [2/4] Exporting Map ID %MAP_ID% from local Laravel database...
php artisan map:export-public %MAP_ID% --output=%EXPORT_DIR%
if errorlevel 1 goto :failed
if not exist "%EXPORT_DIR%\index.html" (
    echo ERROR: %EXPORT_DIR%\index.html tidak ditemukan setelah ekspor.
    goto :failed
)

echo.
echo Hasil ekspor ditemukan: %EXPORT_DIR%\index.html
echo.
echo [3/4] Checking Cloudflare authentication...
where fnm >nul 2>nul
if errorlevel 1 goto :auth_without_fnm
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c npx --yes wrangler@latest whoami
if errorlevel 1 (
    echo Cloudflare login diperlukan. Browser akan dibuka.
    call fnm exec --using=%NODE_VERSION% cmd.exe /d /c npx --yes wrangler@latest login
    if errorlevel 1 goto :failed
)
goto :confirm_publish

:auth_without_fnm
call npx.cmd --yes wrangler@latest whoami
if errorlevel 1 (
    echo Cloudflare login diperlukan. Browser akan dibuka.
    call npx.cmd --yes wrangler@latest login
    if errorlevel 1 goto :failed
)

goto :confirm_publish

:confirm_publish
echo.
echo [4/4] Target Cloudflare Worker:
echo      %WORKER_NAME%
echo      %WORKER_URL%
echo.
echo PERHATIAN: deployment ini memperbarui Worker yang sudah ada.
echo File statis pada Worker tersebut akan diganti dengan hasil ekspor terbaru.
echo Project Pages baru TIDAK akan dibuat.
echo.
set /p "CONFIRM=Ketik Y untuk melanjutkan publikasi: "
if /I not "%CONFIRM%"=="Y" goto :cancelled

echo.
echo Mengunggah public-map-export ke Worker %WORKER_NAME%...
where fnm >nul 2>nul
if errorlevel 1 goto :deploy_without_fnm
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c npx --yes wrangler@latest deploy --config %WRANGLER_CONFIG%
if errorlevel 1 goto :failed
goto :success

:deploy_without_fnm
call npx.cmd --yes wrangler@latest deploy --config %WRANGLER_CONFIG%
if errorlevel 1 goto :failed

goto :success

:success
echo.
echo ==================================================
echo  PUBLISH BERHASIL
echo ==================================================
echo Denah publik sudah diperbarui:
echo %WORKER_URL%
echo.
echo Jika tampilan lama masih terlihat, coba Ctrl + F5.
echo.
pause
exit /b 0

:cancelled
echo.
echo Publikasi dibatalkan. Worker online tidak diubah.
echo.
pause
exit /b 0

:failed
echo.
echo PUBLISH GAGAL. Periksa pesan error di atas.
echo Pastikan:
echo - Node.js 24.21.0 dan npm tersedia.
echo - Folder vendor dan database Laravel lokal tersedia.
echo - Folder public-map-export berisi index.html.
echo - Project Worker digital-school-map-public ada di akun Cloudflare yang benar.
echo - Wrangler sudah login dengan akun Cloudflare pemilik Worker.
echo.
pause
exit /b 1
