@echo off
title DIO-SYSTEM - Composer Install
color 0B

echo ========================================
echo   DIO-SYSTEM Remote Control
echo   Composer Package Installation
echo ========================================
echo.

REM Change to websocket directory
cd /d "%~dp0"

echo Current directory: %CD%
echo.

REM Check if composer.json exists
if not exist "composer.json" (
    echo [ERROR] composer.json not found!
    echo Please make sure you are in the correct directory.
    echo Expected: C:\xampp\htdocs\remote\websocket
    echo.
    pause
    exit /b 1
)

echo composer.json found.
echo.

REM Check if composer is installed
where composer >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo [WARNING] Composer not found in PATH
    echo Trying to use PHP directly...
    echo.
    
    REM Try to use php with composer.phar
    if exist "C:\xampp\php\composer.phar" (
        echo Using: C:\xampp\php\php.exe C:\xampp\php\composer.phar
        C:\xampp\php\php.exe C:\xampp\php\composer.phar install
    ) else (
        echo [ERROR] Composer not found!
        echo.
        echo Please install Composer first:
        echo 1. Download from: https://getcomposer.org/Composer-Setup.exe
        echo 2. Run the installer
        echo 3. Select PHP path: C:\xampp\php\php.exe
        echo.
        pause
        exit /b 1
    )
) else (
    echo Using: composer
    echo.
    composer install
)

echo.
echo ========================================

if %ERRORLEVEL% EQU 0 (
    echo.
    echo [SUCCESS] Packages installed successfully!
    echo.
    echo vendor folder created.
    echo You can now run the WebSocket server.
    echo.
) else (
    echo.
    echo [ERROR] Installation failed!
    echo Please check the error messages above.
    echo.
)

echo ========================================
pause
