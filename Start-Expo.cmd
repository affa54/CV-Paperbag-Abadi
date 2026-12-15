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
set "ISCP_READY_DP=0"
set "ISCP_CUSTOM_DP=50"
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
) else (
    php artisan migrate --no-interaction
    if errorlevel 1 exit /b 1
)
php artisan db:seed --class=OrderDemoSeeder --no-interaction
if errorlevel 1 exit /b 1
php artisan db:seed --class=ExpoScenarioSeeder --no-interaction
if errorlevel 1 exit /b 1
echo Buka %APP_URL%/login di browser. Gunakan Ctrl+C untuk menghentikan server.
php -r "exit(@fsockopen('127.0.0.1', 8185) ? 0 : 1);"
if not errorlevel 1 (
    echo Port 8185 sudah dipakai. Periksa halaman login di alamat tersebut.
    exit /b 0
)
set "EXPO_PHP_FLAGS="
php -m | findstr /i "OPcache" >nul
if errorlevel 1 (
    php -r "exit(file_exists(ini_get('extension_dir').DIRECTORY_SEPARATOR.'php_opcache.dll') ? 0 : 1);"
    if not errorlevel 1 set "EXPO_PHP_FLAGS=-d zend_extension=opcache"
)
cd public
php %EXPO_PHP_FLAGS% -d opcache.enable_cli=1 -d opcache.validate_timestamps=1 -d opcache.revalidate_freq=0 -S 127.0.0.1:8185 -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
