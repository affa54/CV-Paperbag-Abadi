@echo off
setlocal
cd /d "%~dp0"
where.exe php >nul 2>&1
if errorlevel 1 (
    echo PHP belum ada di PATH. Buka terminal Laragon dan jalankan Start-Expo.cmd.
    exit /b 1
)
if exist bootstrap\cache\config.php (
    echo Konfigurasi Laravel masih tersimpan dalam cache. Periksa cache agar database demo tidak tertukar.
    exit /b 1
)
if not exist public\build\manifest.json (
    echo Jalankan npm run build untuk menyiapkan tampilan lokal.
    exit /b 1
)
if not exist vendor\autoload.php exit /b 1
if not exist .env exit /b 1
set "APP_ENV=local"
set "APP_DEBUG=false"
set "APP_URL=http://127.0.0.1:8185"
set "DB_CONNECTION=sqlite"
set "DB_URL=(null)"
set "DB_DATABASE=%CD%\storage\framework\testing\iscp-expo.sqlite"
set "SESSION_DRIVER=file"
set "SESSION_COOKIE=iscp_expo"
set "CACHE_STORE=array"
set "QUEUE_CONNECTION=sync"
if not exist "%DB_DATABASE%" (
    php -r "exit(fopen(getenv('DB_DATABASE'), 'x') ? 0 : 1);"
    if errorlevel 1 exit /b 1
    php artisan migrate --seed --no-interaction
    if errorlevel 1 exit /b 1
    php artisan db:seed --class=OrderDemoSeeder --no-interaction
    if errorlevel 1 exit /b 1
)
echo Buka %APP_URL%/login di browser. Gunakan Ctrl+C untuk menghentikan server.
php -r "exit(@fsockopen('127.0.0.1', 8185) ? 0 : 1);"
if not errorlevel 1 (
    echo Port 8185 sudah dipakai. Periksa halaman login di alamat tersebut.
    exit /b 0
)
cd public
php -S 127.0.0.1:8185 -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
