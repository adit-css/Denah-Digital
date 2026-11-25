@echo off
setlocal
cd /d "%~dp0"

set "MAP_ID=3"
set "PAGES_PROJECT=digital-school-map-public"
set "EXPORT_DIR=public-map-export"

echo.
echo ==================================================
echo  DIGITAL SCHOOL MAP - EXPORT AND PUBLISH
 echo ==================================================
echo.

echo [1/4] Building Vite assets...
call npm run build
if errorlevel 1 goto :failed

echo.
echo [2/4] Exporting Map ID %MAP_ID% from local Laravel database...
php artisan map:export-public %MAP_ID% --output=%EXPORT_DIR%
if errorlevel 1 goto :failed

echo.
echo [3/4] Checking Cloudflare authentication...
call npx --yes wrangler@latest whoami >nul 2>nul
if errorlevel 1 (
    echo Cloudflare login is required. A browser window will open.
    call npx --yes wrangler@latest login
    if errorlevel 1 goto :failed
)

echo.
echo [4/4] Deploying to Cloudflare Pages project %PAGES_PROJECT%...
call npx --yes wrangler@latest pages deploy "%EXPORT_DIR%" --project-name "%PAGES_PROJECT%" --branch main
if errorlevel 1 goto :failed

echo.
echo ==================================================
echo  PUBLISH BERHASIL
 echo ==================================================
echo Public map sudah dikirim ke Cloudflare Pages.
echo Periksa alamat project .pages.dev milikmu.
echo.
pause
exit /b 0

:failed
echo.
echo PUBLISH GAGAL. Periksa pesan error di atas.
echo Pastikan:
echo - npm dan Node.js terpasang.
echo - Composer dependencies tersedia (folder vendor).
echo - php artisan berjalan pada database lokal yang benar.
echo - Project Pages "%PAGES_PROJECT%" sudah dibuat di Cloudflare.
echo - Akun Wrangler sudah diotorisasi.
echo.
pause
exit /b 1
