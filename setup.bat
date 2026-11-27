@echo off
chcp 65001 >nul
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP 8.2 or newer is required & pause & exit /b 1)
where composer >nul 2>nul || (echo Composer is required: https://getcomposer.org & pause & exit /b 1)
if not exist vendor\autoload.php ( call composer install || (pause & exit /b 1) )
if not exist .env copy .env.example .env >nul
findstr /r /c:"^APP_KEY=base64:" .env >nul || php artisan key:generate --force
if not exist database\database.sqlite type nul > database\database.sqlite
php artisan migrate --seed --force || (pause & exit /b 1)
echo Done. Run start.bat
pause
