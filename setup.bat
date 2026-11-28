@echo off
chcp 65001 >nul
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP 8.2 or newer is required & pause & exit /b 1)
if not exist vendor\autoload.php (
  where composer >nul 2>nul || (echo Composer is required: https://getcomposer.org & pause & exit /b 1)
  call composer install || (pause & exit /b 1)
)
if not exist .env copy .env.example .env >nul
findstr /r /c:"^APP_KEY=base64:" .env >nul || php artisan key:generate --force
echo Make sure MySQL is running. Edit .env if your MySQL has a password.
php artisan migrate --seed --force || (echo Database setup failed. Check MySQL and the DB_ lines in .env & pause & exit /b 1)
echo Done. Run start.bat
pause
