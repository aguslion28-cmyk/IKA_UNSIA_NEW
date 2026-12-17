@echo off
setlocal EnableExtensions
cd /d "%~dp0"
set "SIBAPER_DIR=%~dp0"
set "XAMPP_DIR=%~dp0..\.."

if exist "%XAMPP_DIR%\xampp-control.exe" (
    echo Membuka XAMPP Control Panel...
    start "XAMPP Control Panel" "%XAMPP_DIR%\xampp-control.exe"
) else (
    echo XAMPP Control Panel tidak ditemukan pada:
    echo %XAMPP_DIR%
    echo.
    echo Pastikan folder SIBAPER berada di XAMPP\htdocs\sibaper.
)

timeout /t 3 /nobreak >nul
start "SIBAPER" "http://localhost/sibaper/"
echo.
echo SIBAPER dibuka pada browser.
echo Jika Apache/MySQL belum aktif, aktifkan Apache dan MySQL dari XAMPP Control Panel.
pause
endlocal
