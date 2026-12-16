@echo off
cd /d "%~dp0"
set PHP=C:\xampp\php\php.exe
if not exist "%PHP%" set PHP=php
"%PHP%" -v >nul 2>&1 || (echo PHP not found. Install XAMPP from https://www.apachefriends.org then run this again. & pause & exit /b)
echo Open http://localhost:8080  (keep this window open)
start "" http://localhost:8080/blog/admin.php
"%PHP%" -S localhost:8080 dev-router.php
pause
