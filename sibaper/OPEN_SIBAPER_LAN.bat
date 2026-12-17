@echo off
setlocal EnableExtensions
cd /d "%~dp0"
echo ================================================
echo SIBAPER - AKSES WINDOWS 10/11 + ANDROID
echo ================================================
echo.
echo Pastikan Apache dan MySQL/MariaDB aktif di XAMPP.
echo.
for /f "tokens=2 delims=:" %%A in ('ipconfig ^| findstr /R /C:"IPv4 Address" /C:"Alamat IPv4"') do (
    set "IP=%%A"
    goto :found
)
:found
set "IP=%IP: =%"
if not defined IP set "IP=127.0.0.1"
echo IP komputer yang terdeteksi: %IP%
echo.
echo Alamat di komputer : http://localhost/sibaper/
echo Alamat di Android  : http://%IP%/sibaper/
echo.
echo Jika Android tidak dapat terhubung:
echo 1. Pastikan HP dan komputer berada pada Wi-Fi/LAN yang sama.
echo 2. Izinkan Apache/httpd.exe pada Windows Firewall.
echo 3. Pastikan Apache menggunakan port 80.
echo 4. Jangan gunakan 127.0.0.1 dari Android.
echo.
start "" "http://localhost/sibaper/"
pause
endlocal
