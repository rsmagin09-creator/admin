<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

/**
 * php artisan polls:install — разворачивает базу с нуля:
 * создаёт рабочую БД и тестовую (<имя>_test), выполняет migrate:fresh --seed и сохраняет db-dump.sql.
 */
class InstallDatabase extends Command
{
    protected $signature = 'polls:install {--no-dump : Не создавать db-dump.sql}';

    protected $description = 'Создаёт базы данных, выполняет миграции с сидером и делает дамп';

    public function handle(): int
    {
        $config = config('database.connections.' . config('database.default'));
        if (($config['driver'] ?? null) !== 'mysql') {
            $this->error('Нужен MySQL: укажите DB_CONNECTION=mysql в .env');

            return self::FAILURE;
        }

        $databases = [$config['database'], $config['database'] . '_test'];
        foreach ($databases as $name) {
            if (! preg_match('/^[A-Za-z0-9_]+$/', $name)) {
                $this->error("Недопустимое имя базы данных: $name");

                return self::FAILURE;
            }
        }

        try {
            // Подключаемся к серверу без выбора базы — самой базы ещё может не быть
            $pdo = new PDO(
                "mysql:host={$config['host']};port={$config['port']};charset=utf8mb4",
                $config['username'],
                $config['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
            );
            foreach ($databases as $name) {
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $this->info("База данных `$name` готова.");
            }
        } catch (PDOException $e) {
            $this->error('Не удалось подключиться к MySQL: ' . $e->getMessage());
            $this->line('Проверьте в .env DB_HOST (в OSPanel — имя модуля, например MySQL-8.0), DB_PORT, DB_USERNAME, DB_PASSWORD');
            $this->line('и что модуль MySQL запущен в OSPanel.');

            return self::FAILURE;
        }

        DB::purge();
        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);

        if (! $this->option('no-dump')) {
            $this->call('polls:dump');
        }

        $this->newLine();
        $this->info('Готово! Админ-панель: ' . rtrim(config('app.url'), '/') . '/admin');
        $this->line('Администратор: admin / toor   ·   Аналитик: analyst / an@lyst-2026');

        return self::SUCCESS;
    }
}
