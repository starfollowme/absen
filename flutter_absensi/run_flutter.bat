@echo off
REM Find PowerShell location
setlocal enabledelayedexpansion

REM Try common PowerShell paths
if exist "C:\Program Files\PowerShell\7\pwsh.exe" (
    set "PWSH_PATH=C:\Program Files\PowerShell\7\pwsh.exe"
) else if exist "%WINDIR%\System32\WindowsPowerShell\v1.0\powershell.exe" (
    set "PWSH_PATH=%WINDIR%\System32\WindowsPowerShell\v1.0\powershell.exe"
) else (
    echo PowerShell not found. Please install Windows PowerShell or PowerShell 7.
    pause
    exit /b 1
)

REM Set Flutter environment
cd /d "C:\laragon\www\laravel-absen\flutter-absen\laravel-absen\flutter_absensi"
set "PWSH_DIR=%PWSH_PATH:\pwsh.exe=%"
set "PWSH_DIR=%PWSH_DIR:\powershell.exe=%"
set "PATH=%PWSH_DIR%;%PATH%"

echo Flutter Build Started...
echo PowerShell found at: !PWSH_PATH!
echo.

REM Run Flutter
call flutter run

pause
