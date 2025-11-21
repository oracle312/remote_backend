@echo off
title DIO-SYSTEM Remote Control - Setup & Start
color 0E

echo ========================================
echo   DIO-SYSTEM Remote Control
echo   Quick Setup and Start
echo ========================================
echo.

REM Change to websocket directory
cd /d "%~dp0"

echo Current directory: %CD%
echo.

REM Step 1: Check composer.json
echo [1/4] Checking configuration...
if not exist "composer.json" (
    echo [ERROR] composer.json not found!
    echo Please run this script in the websocket directory.
    pause
    exit /b 1
)
echo OK - composer.json found
echo.

REM Step 2: Check PHP
echo [2/4] Checking PHP...
if not exist "C:\xampp\php\php.exe" (
    echo [ERROR] PHP not found at C:\xampp\php\php.exe
    echo Please install XAMPP first.
    pause
    exit /b 1
)
echo OK - PHP found
echo.

REM Step 3: Install packages if vendor folder doesn't exist
echo [3/4] Checking packages...
if not exist "vendor" (
    echo vendor folder not found. Installing packages...
    echo.
    
    where composer >nul 2>&1
    if %ERRORLEVEL% NEQ 0 (
        echo Using PHP with composer.phar...
        if exist "C:\xampp\php\composer.phar" (
            C:\xampp\php\php.exe C:\xampp\php\composer.phar install
        ) else (
            echo [ERROR] Composer not installed!
            echo Please download and install Composer from:
            echo https://getcomposer.org/Composer-Setup.exe
            pause
            exit /b 1
        )
    ) else (
        composer install
    )
    
    if %ERRORLEVEL% NEQ 0 (
        echo [ERROR] Package installation failed!
        pause
        exit /b 1
    )
    echo.
) else (
    echo OK - Packages already installed
)
echo.

REM Step 4: Start WebSocket server
echo [4/4] Starting WebSocket server...
echo.
echo ========================================
echo   WebSocket Server is RUNNING
echo   Port: 8080
echo   Press Ctrl+C to stop
echo ========================================
echo.

C:\xampp\php\php.exe websocket_server.php

echo.
echo ========================================
echo Server stopped.
echo ========================================
pause
