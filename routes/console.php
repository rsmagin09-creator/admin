<?php

use Illuminate\Support\Facades\Schedule;

// Функция H: черновики старше 24 часов удаляются (модель ResponseDraft — MassPrunable).
// Для работы нужен планировщик: php artisan schedule:work (или cron с schedule:run).
Schedule::command('model:prune')->daily();
