@echo off
setlocal

for %%I in ("%~dp0..") do set "PROJECT_ROOT=%%~fI"

where node >nul 2>nul || (
    echo [ERROR] Node.js is not in PATH. Install Node.js 20 or newer, then reopen Laragon Terminal.
    pause
    exit /b 1
)
where cargo >nul 2>nul || (
    echo [ERROR] Rust Cargo is not in PATH. Install Rust stable, then reopen Laragon Terminal.
    pause
    exit /b 1
)

if not exist "%PROJECT_ROOT%\services\baileys\.env" (
    echo [ERROR] services\baileys\.env is missing. Run scripts\setup-laragon.ps1 first.
    pause
    exit /b 1
)
if not exist "%PROJECT_ROOT%\services\baileys\dist\index.js" (
    echo [ERROR] Baileys build is missing. Run scripts\setup-laragon.ps1 first.
    pause
    exit /b 1
)
if not exist "%PROJECT_ROOT%\services\rust\.env" (
    echo [ERROR] services\rust\.env is missing. Run scripts\setup-laragon.ps1 first.
    pause
    exit /b 1
)

echo Starting WhatsApp Gateway background services...
start "WA Gateway - Baileys :3001" /D "%PROJECT_ROOT%\services\baileys" cmd /k "npm start"
start "WA Gateway - Rust Relay :3002" /D "%PROJECT_ROOT%\services\rust" cmd /k "cargo run --release"

echo.
echo Baileys and Rust have been started in separate terminal windows.
echo Keep both windows open while using the gateway.
echo The Laravel dashboard is served by Laragon Apache.
echo.
endlocal
