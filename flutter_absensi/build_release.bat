@echo off
cd /d "C:\laragon\www\laravel-absen\flutter-absen\laravel-absen\flutter_absensi"
echo Cleaning Flutter...
call flutter clean
echo.
echo Running Flutter in release mode...
call flutter run --release
pause
