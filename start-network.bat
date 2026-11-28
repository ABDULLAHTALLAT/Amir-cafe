@echo off
cd /d "%~dp0"
echo Phones on the same Wi-Fi can open: http://YOUR-IP:8000/menu
echo Your IP is the IPv4 Address below:
ipconfig | findstr /c:"IPv4"
echo Create the owner account first, use strong passwords, and keep this Wi-Fi private if possible.
php artisan serve --host=0.0.0.0 --port=8000
