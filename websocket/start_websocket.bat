@echo off
title DIO-SYSTEM Remote Control - WebSocket Server
color 0A

echo ========================================
echo   DIO-SYSTEM Remote Control
echo   WebSocket Server
echo ========================================
echo.
echo Starting WebSocket server...
echo Server will run on port 8080
echo.
echo Press Ctrl+C to stop the server
echo ========================================
echo.

REM Change to websocket directory
cd /d "%~dp0"

REM Start WebSocket server
C:\xampp\php\php.exe websocket_server.php

echo.
echo ========================================
echo Server stopped.
echo ========================================
pause
