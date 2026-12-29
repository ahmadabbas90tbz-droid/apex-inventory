@echo off
title Apex Inventory Management System
color 0A

echo ================================================================
echo    Apex Inventory Management System -- Starting Server...
echo ================================================================
echo.

cd /d "%~dp0"

:: 1. Check PHP location
set "PHP_BIN=php"
where php >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    if exist "C:\xampp\php\php.exe" (
        set "PHP_BIN=C:\xampp\php\php.exe"
    ) else (
        echo [ERROR] PHP was not found in PATH or C:\xampp\php\php.exe.
        echo Please ensure XAMPP is installed or PHP is in your PATH.
        pause
        exit /b 1
    )
)

:: 2. Ensure MySQL is running
echo [1/3] Checking MySQL database service...
set "MYSQL_BIN=mysql"
where mysql >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    if exist "C:\xampp\mysql\bin\mysql.exe" (
        set "MYSQL_BIN=C:\xampp\mysql\bin\mysql.exe"
    )
)

netstat -ano | findstr /R /C:":3306 .*LISTENING" >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo [INFO] MySQL is not running. Starting MySQL daemon via XAMPP...
    if exist "C:\xampp\mysql\bin\mysqld.exe" (
        powershell -Command "Start-Process 'C:\xampp\mysql\bin\mysqld.exe' -ArgumentList '--defaults-file=C:\xampp\mysql\bin\my.ini --standalone' -WindowStyle Hidden"
        ping 127.0.0.1 -n 4 >nul
    ) else (
        echo [WARNING] C:\xampp\mysql\bin\mysqld.exe not found. Please start MySQL from XAMPP Control Panel.
    )
) else (
    echo [OK] MySQL is active on port 3306.
)

:: 3. Check and import database if needed
echo [2/3] Checking inventory_db database...
if exist "%MYSQL_BIN%" (
    "%MYSQL_BIN%" -u root -e "USE inventory_db;" >nul 2>&1
    if %ERRORLEVEL% NEQ 0 (
        echo [INFO] Database inventory_db does not exist yet. Initializing schema and seed data...
        "%MYSQL_BIN%" -u root < "database\schema.sql"
        echo [OK] Database inventory_db successfully created and seeded!
    ) else (
        echo [OK] Database inventory_db is ready.
    )
)

:: 4. Start PHP Development Web Server
echo [3/3] Starting Web Application Server on http://127.0.0.1:8000...
start "" http://127.0.0.1:8000

echo.
echo ================================================================
echo    Apex Inventory System is running!
echo    URL:       http://127.0.0.1:8000
echo    Admin:     admin@example.com
echo.
echo    Press Ctrl+C to stop the server at any time.
echo ================================================================
echo.

"%PHP_BIN%" -S 127.0.0.1:8000 server.php
pause
