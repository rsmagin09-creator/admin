@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo ================================================
echo   Admin Polls - установка с нуля
echo ================================================

if not exist vendor\autoload.php (
    echo [1/4] Устанавливаю зависимости composer...
    call composer install
    if errorlevel 1 goto :error
) else (
    echo [1/4] Зависимости уже установлены.
)

if not exist .env (
    echo [2/4] Создаю .env из .env.example
    copy .env.example .env >nul
)
findstr /R /C:"^APP_KEY=base64" .env >nul
if errorlevel 1 (
    php artisan key:generate
    if errorlevel 1 goto :error
)

echo [3/4] Создаю базы данных, таблицы, данные и db-dump.sql...
php artisan polls:install
if errorlevel 1 goto :error

echo [4/4] Запускаю тесты...
php artisan view:clear >nul
php artisan test

echo.
echo Готово. Откройте http://admin-polls/admin
echo Администратор: admin / toor    Аналитик: analyst / an@lyst-2026
pause
exit /b 0

:error
echo.
echo Ошибка установки. Проверьте DB_HOST, DB_USERNAME, DB_PASSWORD в файле .env
echo и что модуль MySQL запущен в OSPanel.
pause
exit /b 1
