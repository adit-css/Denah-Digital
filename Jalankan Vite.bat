@echo off
setlocal
set "PROJECT_DIR=D:\laragon\www\digital-school-map"
set "NODE_VERSION=24.21.0"

echo ================================================
echo  DIGITAL SCHOOL MAP - VITE DEV SERVER
echo ================================================

if not exist "%PROJECT_DIR%\package.json" (
    echo [ERROR] package.json tidak ditemukan di:
    echo %PROJECT_DIR%
    pause
    exit /b 1
)

where fnm >nul 2>&1
if errorlevel 1 (
    echo [ERROR] FNM tidak ditemukan di PATH.
    echo Pastikan instalasi FNM sudah masuk PATH Windows.
    pause
    exit /b 1
)

cd /d "%PROJECT_DIR%"

REM Siapkan environment FNM untuk CMD, lalu pilih Node versi yang kompatibel.
FOR /f "tokens=*" %%z IN ('fnm env --use-on-cd') DO CALL %%z
fnm use %NODE_VERSION%
if errorlevel 1 (
    echo [ERROR] Node.js %NODE_VERSION% belum tersedia di FNM.
    echo Periksa dengan perintah: fnm list
    pause
    exit /b 1
)

echo.
echo Node aktif:
node -v
echo NPM aktif:
call npm -v
echo.
echo Menjalankan npm run dev...
call npm run dev

echo.
echo Vite berhenti. Tekan tombol apa saja untuk menutup jendela.
pause >nul
