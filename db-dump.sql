-- Admin Polls (вариант 8) — дамп базы данных `admin_polls`
-- Создан: 2026-12-04 10:52:09 UTC командой php artisan polls:dump

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET time_zone = '+00:00';

-- ---------- answer_options ----------
DROP TABLE IF EXISTS `answer_options`;
CREATE TABLE `answer_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `answer_id` bigint unsigned NOT NULL,
  `option_id` bigint unsigned NOT NULL,
  `option_text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `answer_options_answer_id_option_id_unique` (`answer_id`,`option_id`),
  KEY `answer_options_option_id_index` (`option_id`),
  CONSTRAINT `answer_options_answer_id_foreign` FOREIGN KEY (`answer_id`) REFERENCES `answers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `answer_options_option_id_foreign` FOREIGN KEY (`option_id`) REFERENCES `options` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- answers ----------
DROP TABLE IF EXISTS `answers`;
CREATE TABLE `answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `response_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `question_text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value_int` tinyint unsigned DEFAULT NULL,
  `value_text` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `answers_response_id_foreign` (`response_id`),
  KEY `answers_question_id_value_int_index` (`question_id`,`value_int`),
  CONSTRAINT `answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `answers_response_id_foreign` FOREIGN KEY (`response_id`) REFERENCES `responses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- api_tokens ----------
DROP TABLE IF EXISTS `api_tokens`;
CREATE TABLE `api_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_hash_unique` (`token_hash`),
  KEY `api_tokens_user_id_foreign` (`user_id`),
  CONSTRAINT `api_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- audit_logs ----------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `action` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- cache ----------
DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- cache_locks ----------
DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- categories ----------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title_normalized` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_title_normalized_unique` (`title_normalized`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`id`, `title`, `title_normalized`, `created_at`, `updated_at`) VALUES ('1', 'Образование', 'образование', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `categories` (`id`, `title`, `title_normalized`, `created_at`, `updated_at`) VALUES ('2', 'IT и технологии', 'it и технологии', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `categories` (`id`, `title`, `title_normalized`, `created_at`, `updated_at`) VALUES ('3', 'Студенческая жизнь', 'студенческая жизнь', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `categories` (`id`, `title`, `title_normalized`, `created_at`, `updated_at`) VALUES ('4', 'Спорт и здоровье', 'спорт и здоровье', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `categories` (`id`, `title`, `title_normalized`, `created_at`, `updated_at`) VALUES ('5', 'Питание', 'питание', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `categories` (`id`, `title`, `title_normalized`, `created_at`, `updated_at`) VALUES ('6', 'Культура и досуг', 'культура и досуг', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `categories` (`id`, `title`, `title_normalized`, `created_at`, `updated_at`) VALUES ('7', 'Карьера и трудоустройство', 'карьера и трудоустройство', '2026-12-04 09:51:05', '2026-12-04 09:51:05');

-- ---------- failed_jobs ----------
DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- job_batches ----------
DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- jobs ----------
DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- migrations ----------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('1', '0001_01_01_000000_create_users_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('2', '0001_01_01_000001_create_cache_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('3', '0001_01_01_000002_create_jobs_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('4', '2026_12_01_000001_create_categories_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('5', '2026_12_01_000002_create_polls_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('6', '2026_12_01_000003_create_short_links_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('7', '2026_12_01_000004_create_responses_tables', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('8', '2026_12_01_000005_create_audit_and_tokens_tables', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('9', '2026_12_01_000006_create_response_drafts_table', '1');

-- ---------- options ----------
DROP TABLE IF EXISTS `options`;
CREATE TABLE `options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `options_question_id_position_index` (`question_id`,`position`),
  CONSTRAINT `options_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('1', '2', 'Слишком простые', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('2', '2', 'Оптимальные', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('3', '2', 'Сложные, но выполнимые', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('4', '2', 'Слишком сложные', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('5', '3', 'Маршрутизация и контроллеры', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('6', '3', 'Eloquent ORM', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('7', '3', 'Миграции и сидеры', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('8', '3', 'Валидация и Form Request', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('9', '3', 'Аутентификация и авторизация', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('10', '3', 'Тестирование', '6', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('11', '4', 'Меньше 2 часов', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('12', '4', '2–4 часа', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('13', '4', '5–8 часов', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('14', '4', 'Больше 8 часов', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('15', '6', 'PHP', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('16', '6', 'Python', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('17', '6', 'JavaScript / TypeScript', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('18', '6', 'C# / .NET', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('19', '6', 'Java / Kotlin', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('20', '6', 'C / C++', '6', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('21', '7', 'VS Code', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('22', '7', 'PhpStorm', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('23', '7', 'Visual Studio', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('24', '7', 'IntelliJ IDEA', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('25', '7', 'Vim / Neovim', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('26', '7', 'Sublime Text', '6', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('27', '8', 'Да, постоянно', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('28', '8', 'Иногда', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('29', '8', 'Пробовал(а), но отказался(-ась)', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('30', '8', 'Нет, никогда', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('31', '9', 'Генерация кода', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('32', '9', 'Поиск ошибок', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('33', '9', 'Объяснение чужого кода', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('34', '9', 'Написание тестов', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('35', '9', 'Документация и комментарии', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('36', '11', 'MySQL / MariaDB', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('37', '11', 'PostgreSQL', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('38', '11', 'SQLite', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('39', '11', 'MS SQL Server', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('40', '11', 'MongoDB', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('41', '12', '1', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('42', '12', '2', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('43', '12', '3', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('44', '12', '4 и более', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('45', '15', 'Кухни', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('46', '15', 'Душевые', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('47', '15', 'Интернет', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('48', '15', 'Прачечная', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('49', '15', 'Учебные комнаты', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('50', '15', 'Охрана и пропускной режим', '6', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('51', '17', 'Каждый день', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('52', '17', '2–3 раза в неделю', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('53', '17', 'Раз в неделю', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('54', '17', 'Реже раза в неделю', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('55', '17', 'Не занимаюсь', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('56', '18', 'Футбол', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('57', '18', 'Волейбол', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('58', '18', 'Баскетбол', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('59', '18', 'Плавание', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('60', '18', 'Настольный теннис', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('61', '18', 'Киберспорт', '6', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('62', '19', 'Меньше 5', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('63', '19', '5–6', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('64', '19', '7–8', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('65', '19', 'Больше 8', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('66', '21', 'Каждый учебный день', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('67', '21', 'Несколько раз в неделю', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('68', '21', 'Редко', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('69', '21', 'Никогда', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('70', '24', 'Вегетарианские блюда', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('71', '24', 'Бизнес-ланчи', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('72', '24', 'Выпечку и десерты', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('73', '24', 'Кофе «с собой»', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('74', '24', 'Полезные перекусы', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('75', '26', 'Хакатон', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('76', '26', 'Квиз', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('77', '26', 'Концерт «Студенческая весна»', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('78', '26', 'Кинопоказ', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('79', '26', 'Турнир по настольным играм', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('80', '26', 'Экскурсия на IT-предприятие', '6', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('81', '27', 'Будни, после пар', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('82', '27', 'Суббота, днём', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('83', '27', 'Воскресенье, днём', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('84', '28', 'Да', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('85', '28', 'Нет', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('86', '30', 'Да, по специальности', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('87', '30', 'Да, не по специальности', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('88', '30', 'Нет, но ищу работу', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('89', '30', 'Нет и не ищу', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('90', '31', 'Backend-разработка', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('91', '31', 'Frontend-разработка', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('92', '31', 'Мобильная разработка', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('93', '31', 'Тестирование (QA)', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('94', '31', 'DevOps', '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('95', '31', 'Анализ данных', '6', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('96', '32', 'До 300 000 ₸', '1', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('97', '32', '300 000 – 500 000 ₸', '2', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('98', '32', '500 000 – 800 000 ₸', '3', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `options` (`id`, `question_id`, `text`, `position`, `created_at`, `updated_at`) VALUES ('99', '32', 'Больше 800 000 ₸', '4', '2026-12-04 09:51:05', '2026-12-04 09:51:05');

-- ---------- polls ----------
DROP TABLE IF EXISTS `polls`;
CREATE TABLE `polls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('draft','published','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `polls_category_id_foreign` (`category_id`),
  KEY `polls_status_index` (`status`),
  KEY `polls_title_index` (`title`),
  KEY `polls_created_at_index` (`created_at`),
  KEY `polls_deleted_at_index` (`deleted_at`),
  KEY `polls_status_ends_at_index` (`status`,`ends_at`),
  CONSTRAINT `polls_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`, `deleted_at`) VALUES ('1', '1', 'Оценка курса «Основы backend-разработки»', 'Помогите сделать курс лучше: оцените лекции, практические занятия и нагрузку. Опрос анонимный и займёт около 3 минут.', 'published', NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`, `deleted_at`) VALUES ('2', '2', 'Языки программирования и инструменты студентов', 'Опрос о том, какими языками и инструментами разработки пользуются студенты IT-специальностей.', 'published', '2026-09-01 00:00:00', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`, `deleted_at`) VALUES ('3', '3', 'Условия проживания в общежитии', 'Опрос для студентов, проживающих в общежитии. Результаты будут переданы в студенческий совет.', 'published', '2026-11-01 06:00:00', '2027-01-31 18:00:00', '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`, `deleted_at`) VALUES ('4', '4', 'Физическая активность студентов', 'Узнаем, как часто студенты занимаются спортом и какие секции стоит открыть в университете.', 'published', NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`, `deleted_at`) VALUES ('5', '5', 'Качество питания в столовой', 'Оцените работу университетской столовой и буфетов. Опрос завершён, результаты переданы администрации.', 'closed', '2026-03-01 05:00:00', '2026-06-30 18:00:00', '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`, `deleted_at`) VALUES ('6', '6', 'Мероприятия на весенний семестр', 'Выберите мероприятия, которые студенческий совет проведёт весной. Опрос начнётся после зимней сессии.', 'published', '2027-02-01 04:00:00', '2027-02-28 18:00:00', '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`, `deleted_at`) VALUES ('7', '7', 'Планы после выпуска', 'Опрос для студентов старших курсов о планах на трудоустройство. Опрос ещё готовится и не опубликован.', 'draft', NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);

-- ---------- questions ----------
DROP TABLE IF EXISTS `questions`;
CREATE TABLE `questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `type` enum('single','multiple','scale','text') COLLATE utf8mb4_unicode_ci NOT NULL,
  `text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `required` tinyint(1) NOT NULL DEFAULT '1',
  `position` int unsigned NOT NULL,
  `min_choices` tinyint unsigned DEFAULT NULL,
  `max_choices` tinyint unsigned DEFAULT NULL,
  `scale_max` tinyint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questions_poll_id_position_index` (`poll_id`,`position`),
  CONSTRAINT `questions_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('1', '1', 'scale', 'Насколько в целом вы довольны курсом?', '1', '1', NULL, NULL, '10', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('2', '1', 'single', 'Как вы оцениваете сложность практических заданий?', '1', '2', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('3', '1', 'multiple', 'Какие темы курса оказались для вас наиболее полезными?', '1', '3', '1', '3', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('4', '1', 'single', 'Сколько часов в неделю вы тратите на самостоятельную работу по курсу?', '1', '4', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('5', '1', 'text', 'Что бы вы изменили в курсе?', '0', '5', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('6', '2', 'single', 'Какой язык программирования вы считаете для себя основным?', '1', '1', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('7', '2', 'multiple', 'Какими редакторами кода и IDE вы пользуетесь?', '1', '2', '1', '4', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('8', '2', 'single', 'Пользуетесь ли вы ИИ-ассистентами при написании кода?', '1', '3', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('9', '2', 'multiple', 'Для каких задач вы применяете ИИ-ассистентов?', '0', '4', '1', '5', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('10', '2', 'scale', 'Насколько уверенно вы работаете с Git?', '1', '5', NULL, NULL, '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('11', '2', 'single', 'Какую СУБД вы используете чаще всего?', '1', '6', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('12', '3', 'single', 'Сколько человек проживает в вашей комнате?', '1', '1', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('13', '3', 'scale', 'Оцените чистоту мест общего пользования', '1', '2', NULL, NULL, '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('14', '3', 'scale', 'Оцените качество Wi-Fi в общежитии', '1', '3', NULL, NULL, '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('15', '3', 'multiple', 'Что нужно улучшить в первую очередь?', '1', '4', '1', '2', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('16', '3', 'text', 'Опишите проблему, с которой вы столкнулись (если есть)', '0', '5', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('17', '4', 'single', 'Как часто вы занимаетесь спортом?', '1', '1', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('18', '4', 'multiple', 'Какие секции вы хотели бы посещать?', '1', '2', '1', '3', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('19', '4', 'single', 'Сколько часов вы обычно спите в будние дни?', '1', '3', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('20', '4', 'scale', 'Оцените своё самочувствие во время сессии', '0', '4', NULL, NULL, '10', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('21', '5', 'single', 'Как часто вы обедаете в столовой университета?', '1', '1', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('22', '5', 'scale', 'Оцените вкус блюд', '1', '2', NULL, NULL, '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('23', '5', 'scale', 'Оцените соотношение цены и качества', '1', '3', NULL, NULL, '5', '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('24', '5', 'multiple', 'Что бы вы хотели видеть в меню?', '0', '4', '1', '4', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('25', '5', 'text', 'Ваши пожелания столовой', '0', '5', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('26', '6', 'multiple', 'Какие мероприятия вы готовы посетить?', '1', '1', '2', '4', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('27', '6', 'single', 'Какое время проведения вам удобнее?', '1', '2', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('28', '6', 'single', 'Готовы ли вы помочь в организации?', '1', '3', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('29', '6', 'text', 'Предложите своё мероприятие', '0', '4', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('30', '7', 'single', 'Работаете ли вы сейчас?', '1', '1', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('31', '7', 'multiple', 'Какие направления вам интересны?', '1', '2', '1', '3', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('32', '7', 'single', 'Какую зарплату вы ожидаете на первой работе?', '1', '3', NULL, NULL, NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `required`, `position`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES ('33', '7', 'scale', 'Насколько вы готовы к техническому собеседованию?', '1', '4', NULL, NULL, '10', '2026-12-04 09:51:05', '2026-12-04 09:51:05');

-- ---------- response_drafts ----------
DROP TABLE IF EXISTS `response_drafts`;
CREATE TABLE `response_drafts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `short_link_id` bigint unsigned NOT NULL,
  `draft_key` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `answers` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `response_drafts_short_link_id_draft_key_unique` (`short_link_id`,`draft_key`),
  KEY `response_drafts_updated_at_index` (`updated_at`),
  CONSTRAINT `response_drafts_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- responses ----------
DROP TABLE IF EXISTS `responses`;
CREATE TABLE `responses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `short_link_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `form_token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `form_issued_at` datetime NOT NULL,
  `submitted_at` datetime NOT NULL,
  `duration_seconds` int unsigned NOT NULL,
  `is_suspicious` tinyint(1) NOT NULL DEFAULT '0',
  `is_excluded` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `responses_form_token_unique` (`form_token`),
  KEY `responses_short_link_id_foreign` (`short_link_id`),
  KEY `responses_poll_id_submitted_at_index` (`poll_id`,`submitted_at`),
  KEY `responses_poll_id_short_link_id_index` (`poll_id`,`short_link_id`),
  KEY `responses_poll_id_is_suspicious_index` (`poll_id`,`is_suspicious`),
  KEY `responses_poll_id_is_excluded_index` (`poll_id`,`is_excluded`),
  CONSTRAINT `responses_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `responses_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- sessions ----------
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- short_links ----------
DROP TABLE IF EXISTS `short_links`;
CREATE TABLE `short_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `code` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_responses` int unsigned DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `visits_count` int unsigned NOT NULL DEFAULT '0',
  `responses_count` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `short_links_code_unique` (`code`),
  KEY `short_links_poll_id_deleted_at_index` (`poll_id`,`deleted_at`),
  CONSTRAINT `short_links_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `short_links` (`id`, `poll_id`, `code`, `name`, `max_responses`, `expires_at`, `is_active`, `visits_count`, `responses_count`, `created_at`, `updated_at`, `deleted_at`) VALUES ('1', '1', '5VVR0489', 'Основная ссылка', NULL, NULL, '1', '0', '0', '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `short_links` (`id`, `poll_id`, `code`, `name`, `max_responses`, `expires_at`, `is_active`, `visits_count`, `responses_count`, `created_at`, `updated_at`, `deleted_at`) VALUES ('2', '2', 'DH8JA5EZ', 'Основная ссылка', NULL, NULL, '1', '0', '0', '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `short_links` (`id`, `poll_id`, `code`, `name`, `max_responses`, `expires_at`, `is_active`, `visits_count`, `responses_count`, `created_at`, `updated_at`, `deleted_at`) VALUES ('3', '3', 'K3TNHMPK', 'Основная ссылка', NULL, NULL, '1', '0', '0', '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `short_links` (`id`, `poll_id`, `code`, `name`, `max_responses`, `expires_at`, `is_active`, `visits_count`, `responses_count`, `created_at`, `updated_at`, `deleted_at`) VALUES ('4', '4', '6GNX90XK', 'Основная ссылка', NULL, NULL, '1', '0', '0', '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `short_links` (`id`, `poll_id`, `code`, `name`, `max_responses`, `expires_at`, `is_active`, `visits_count`, `responses_count`, `created_at`, `updated_at`, `deleted_at`) VALUES ('5', '5', 'T7VW431W', 'Основная ссылка', NULL, NULL, '1', '0', '0', '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);
INSERT INTO `short_links` (`id`, `poll_id`, `code`, `name`, `max_responses`, `expires_at`, `is_active`, `visits_count`, `responses_count`, `created_at`, `updated_at`, `deleted_at`) VALUES ('6', '6', '8G20ETY4', 'Основная ссылка', NULL, NULL, '1', '0', '0', '2026-12-04 09:51:05', '2026-12-04 09:51:05', NULL);

-- ---------- users ----------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `login` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','analyst') COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_login_unique` (`login`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `login`, `name`, `password`, `role`, `remember_token`, `created_at`, `updated_at`) VALUES ('1', 'admin', 'Администратор', '$2y$12$bs.eZJKplYEqlgq12Q5Ps.fPesnNoNwjFfLZVBfvgNg0wRPeA.PlW', 'admin', NULL, '2026-12-04 09:51:04', '2026-12-04 09:51:04');
INSERT INTO `users` (`id`, `login`, `name`, `password`, `role`, `remember_token`, `created_at`, `updated_at`) VALUES ('2', 'analyst', 'Аналитик', '$2y$12$HxxJso72eBLKSXjPg1QgCOflKXQsRz0tQ3I3iCZU/FDVtAMxO6Ajm', 'analyst', NULL, '2026-12-04 09:51:05', '2026-12-04 09:51:05');

SET FOREIGN_KEY_CHECKS = 1;
