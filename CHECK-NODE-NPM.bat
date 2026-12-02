@echo off
setlocal
cd /d "%~dp0"
set "NODE_VERSION=24.21.0"
echo Checking FNM Node.js and npm...
where fnm
if errorlevel 1 goto :failed
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c where node
if errorlevel 1 goto :failed
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c where npm
if errorlevel 1 goto :failed
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c node --version
if errorlevel 1 goto :failed
call fnm exec --using=%NODE_VERSION% cmd.exe /d /c npm --version
if errorlevel 1 goto :failed
echo.
echo Node.js and npm are both accessible through FNM.
pause
exit /b 0
:failed
echo.
echo Node.js or npm was not found through FNM.
echo Run: fnm install 24.21.0
echo Then retry this check.
pause
exit /b 1
