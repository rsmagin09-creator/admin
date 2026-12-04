<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * php artisan polls:dump — сохраняет структуру и данные БД в db-dump.sql (в корне проекта).
 * Работает без mysqldump: структура берётся из SHOW CREATE TABLE, данные — построчно (cursor).
 * Импорт: phpMyAdmin → выбрать пустую базу → «Импорт» → db-dump.sql.
 */
class DumpDatabase extends Command
{
    protected $signature = 'polls:dump {path=db-dump.sql : Куда сохранить}';

    protected $description = 'Сохраняет дамп базы данных в db-dump.sql';

    /** Служебные таблицы: структуру сохраняем, временные данные — нет */
    private const SKIP_DATA = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public function handle(): int
    {
        $path = base_path($this->argument('path'));
        $pdo = DB::connection()->getPdo();
        $out = fopen($path, 'w');

        fwrite($out, "-- Admin Polls (вариант 8) — дамп базы данных `" . DB::connection()->getDatabaseName() . "`\n");
        fwrite($out, '-- Создан: ' . now()->toDateTimeString() . " UTC командой php artisan polls:dump\n\n");
        fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET time_zone = '+00:00';\n\n");

        $tables = collect(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            ->map(fn ($row) => array_values((array) $row)[0]);

        foreach ($tables as $table) {
            $create = array_values((array) DB::selectOne("SHOW CREATE TABLE `$table`"))[1];
            fwrite($out, "-- ---------- $table ----------\nDROP TABLE IF EXISTS `$table`;\n$create;\n\n");

            if (in_array($table, self::SKIP_DATA, true)) {
                continue;
            }

            $rows = 0;
            foreach (DB::table($table)->cursor() as $row) {
                $row = (array) $row;
                $columns = implode(', ', array_map(fn ($c) => "`$c`", array_keys($row)));
                $values = implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row));
                fwrite($out, "INSERT INTO `$table` ($columns) VALUES ($values);\n");
                $rows++;
            }
            if ($rows > 0) {
                fwrite($out, "\n");
            }
        }

        fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($out);

        $this->info("Дамп сохранён: $path (таблиц: {$tables->count()})");

        return self::SUCCESS;
    }
}
