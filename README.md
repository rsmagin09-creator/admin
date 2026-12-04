# Admin Polls — система публичных опросов

Учебное задание «Admin Polls», **вариант 8** (номер по списку 18: (18 − 1) mod 10 + 1 = 8).

| Параметр варианта | Значение |
|---|---|
| Код короткой ссылки | 8 символов, Crockford Base32 (`0-9`, `A-Z` без `I L O U`); при открытии регистр не учитывается |
| Часовой пояс | Asia/Vladivostok |
| Порог «подозрительного» прохождения | 4 с на вопрос |
| Дополнительная функция | H. Черновик ответа |

Все параметры варианта собраны в `config/polls.php`.

Стек: Laravel 12, PHP 8.2+, MySQL 8. Без готовых админок, CRUD-генераторов и стартовых наборов аутентификации.

## Запуск (Open Server Panel 6)

1. Распакуйте архив в `C:\OSPanel\home\admin-polls` (там должны лежать `artisan` и `composer.json`).
2. Включите в OSPanel модули PHP-8.4 и MySQL-8.0.
3. В консоли OSPanel:
   ```bat
   cd C:\OSPanel\home\admin-polls
   setup.bat
   ```
   Скрипт ставит зависимости, создаёт `.env` и ключ, затем `php artisan polls:install`:
   создаёт базы `admin_polls` и `admin_polls_test`, выполняет `migrate:fresh --seed`, сохраняет `db-dump.sql`
   и запускает тесты.
4. Перезапустите OSPanel (домен задан в `.osp/project.ini`) и откройте http://admin-polls/admin.

Вручную то же самое:
```bat
composer install
copy .env.example .env
php artisan key:generate
php artisan polls:install      :: базы + миграции + сидер + db-dump.sql
php artisan test
```

Если MySQL-модуль называется иначе, поправьте `DB_HOST` в `.env` (в OSPanel это имя модуля, например `MySQL-8.0`).

Без OSPanel: те же шаги, `DB_HOST=127.0.0.1`, запуск через `php artisan serve` → http://127.0.0.1:8000/admin.

### Учётные записи (создаются сидером)

| Роль | Логин | Пароль |
|---|---|---|
| Администратор | `admin` | `toor` |
| Аналитик | `analyst` | `an@lyst-2026` |

Сидер также создаёт категории и опросы из `database/seeders/media/*.json` и по одной короткой ссылке на каждый не-черновик.

### Черновик ответа (функция H)

На странице опроса каждое изменение ответа через ~0,5 с сохраняется на сервере. Запрос идёт на тот же
`POST /{code}` с полем `_draft=1`. Черновик привязан к зашифрованной cookie `poll_draft` и при повторном
открытии ссылки в течение 24 часов подставляется в форму. Черновики лежат в отдельной таблице `response_drafts`,
поэтому не влияют на статистику, лимиты и счётчик прохождений. После завершения опроса черновик удаляется.

Просроченные черновики удаляет `php artisan model:prune`, его раз в сутки запускает планировщик:

```bash
php artisan schedule:work         # локально
# на сервере — cron: * * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1
```

### Тесты

```sql
CREATE DATABASE admin_polls_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan test
```

Тестовая база задаётся в `phpunit.xml` (`DB_DATABASE=admin_polls_test`); логин/пароль MySQL берутся из `.env`.

### Генерация ответов для проверки нагрузки

```bash
php artisan polls:fake-responses 1 50000
```

Экспорт CSV работает потоково (`chunkById` по 500), поэтому укладывается в `memory_limit = 128M`.

### Дамп БД

```bash
php artisan polls:dump          # пересоздать db-dump.sql из текущей базы (mysqldump не нужен)
```

Восстановить из дампа: phpMyAdmin → пустая база `admin_polls` → «Импорт» → `db-dump.sql`.

## Маршруты

| Метод | URL | Назначение |
|---|---|---|
| GET/POST | `/admin/login` | Вход |
| POST | `/admin/logout` | Выход |
| GET | `/admin/polls` | Список опросов (фильтры, поиск, сортировка, пагинация) |
| GET | `/admin/polls/trashed` | Удалённые опросы |
| GET/POST | `/admin/polls/create`, `/admin/polls` | Создание |
| GET/PUT/DELETE | `/admin/polls/{poll}`, `/edit` | Просмотр, изменение, удаление |
| POST | `/admin/polls/{poll}/copy`, `/status` | Копирование, смена статуса |
| GET/POST/PATCH/DELETE | `/admin/polls/{poll}/links...` | Короткие ссылки |
| GET | `/admin/polls/{poll}/responses` | Ответы |
| GET | `/admin/polls/{poll}/responses/export` | Экспорт CSV |
| PATCH | `/admin/polls/{poll}/responses/{response}/exclude` | Исключить / вернуть прохождение |
| GET | `/admin/polls/{poll}/stats` | Статистика |
| * | `/admin/categories...` | Категории |
| * | `/admin/tokens...` | API-токены |
| GET | `/admin/audit` | Журнал действий |
| GET/POST | `/{code}` | Прохождение опроса |
| GET | `/api/polls/{poll}/stats` | API статистики (Bearer-токен) |

Пример запроса к API:

```bash
curl -H "Authorization: Bearer <токен>" http://127.0.0.1:8000/api/polls/1/stats
```

## Где что лежит

| Что | Где |
|---|---|
| Параметры варианта | `config/polls.php` |
| Бизнес-логика | `app/Services/*` — `PollSaver`, `PollEditGuard`, `PollStatusService`, `PollCopyService`, `ShortLinkService`, `PollAccessService`, `SubmissionService`, `StatsService`, `ResponseExportService`, `DraftService`, `ApiTokenService` |
| Валидация | `app/Http/Requests/*` |
| Права | `app/Policies/*` + `->can(...)` в `routes/web.php` |
| Журнал | трейт `app/Models/Concerns/Auditable.php` (события моделей) |
| Проверки п. 5 | `app/Http/Middleware/ResolvePollLink.php` + `PollAccessService` |
| Редактор вопросов | `public/js/poll-editor.js` |
| Тесты | `tests/Feature/*`, `tests/Unit/*` |
| Решения | `DECISIONS.md` |
| ERD | `ERD_scheme.png` |
