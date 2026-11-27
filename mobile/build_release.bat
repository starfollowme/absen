@echo off
cd /d "%~dp0"
echo Cleaning Flutter...
call flutter clean
echo.
echo Running Flutter in release mode...
call flutter run --release
