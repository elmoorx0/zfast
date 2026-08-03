-- ============================================================
--  ZFast Framework - Sample Database Schema
--  for InfinityFree MySQL (phpMyAdmin)
--
--  الاستيراد:
--    mysql -u user -p database < database/schema.sql
--  أو عبر phpMyAdmin: Import → Choose File → Go
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
--  جدول الترحيلات (Migrations) - ضروري للنظام
-- ============================================================
CREATE TABLE IF NOT EXISTS `migrations` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration`    VARCHAR(255) NOT NULL,
  `batch`        INT UNSIGNED NOT NULL DEFAULT 0,
  `executed_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `migration_unique` (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  جدول المستخدمين (Users)
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           VARCHAR(100) NOT NULL,
  `email`          VARCHAR(254) NOT NULL,
  `password`       VARCHAR(255) NOT NULL,
  `role`           ENUM('user','admin','editor') NOT NULL DEFAULT 'user',
  `permissions`    VARCHAR(500) NULL DEFAULT NULL,
  `active`         TINYINT(1) NOT NULL DEFAULT 1,
  `remember_token` VARCHAR(100) NULL DEFAULT NULL,
  `last_login`     TIMESTAMP NULL DEFAULT NULL,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_remember_token_index` (`remember_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  جدول المنشورات (Posts)
-- ============================================================
CREATE TABLE IF NOT EXISTS `posts` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `title`       VARCHAR(255) NOT NULL,
  `slug`        VARCHAR(255) NOT NULL,
  `content`     TEXT NULL,
  `excerpt`     VARCHAR(500) NULL DEFAULT NULL,
  `published`   TINYINT(1) NOT NULL DEFAULT 0,
  `views`       INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `posts_slug_unique` (`slug`),
  KEY `posts_user_id_foreign` (`user_id`),
  CONSTRAINT `posts_user_id_foreign` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  جدول الجلسات (Sessions) - للاستخدام الاختياري عبر DB
-- ============================================================
CREATE TABLE IF NOT EXISTS `sessions` (
  `id`            VARCHAR(128) NOT NULL,
  `user_id`       INT UNSIGNED NULL,
  `ip_address`    VARCHAR(45) NULL,
  `user_agent`    TEXT NULL,
  `payload`       TEXT NOT NULL,
  `last_activity` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_foreign` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  جدول الإشعارات (Notifications)
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NULL DEFAULT NULL,
  `type`       VARCHAR(50) NOT NULL,
  `title`      VARCHAR(255) NOT NULL,
  `message`    TEXT NOT NULL,
  `data`       TEXT NULL,
  `read_at`    TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_index` (`user_id`),
  KEY `notifications_read_at_index` (`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  بيانات تجريبية (Sample Data)
--  كلمات المرور: admin123 (للمدير) و user123 (للمستخدمين)
--  Hashes تم توليدها عبر password_hash('xxx', PASSWORD_BCRYPT)
-- ============================================================
INSERT INTO `users` (`name`, `email`, `password`, `role`, `active`) VALUES
('مدير الموقع', 'admin@example.com', '$2y$10$bQ9ZdvkyTwrELNv3YQlbQuiWowCtBHsoGeJquLvn4viTYuCcWNZt.', 'admin', 1),
('أحمد محمد',   'ahmed@example.com', '$2y$10$bQ9ZdvkyTwrELNv3YQlbQuiWowCtBHsoGeJquLvn4viTYuCcWNZt.', 'user', 1),
('سارة علي',    'sara@example.com',  '$2y$10$bQ9ZdvkyTwrELNv3YQlbQuiWowCtBHsoGeJquLvn4viTYuCcWNZt.', 'user', 1);

INSERT INTO `posts` (`user_id`, `title`, `slug`, `content`, `published`, `views`) VALUES
(1, 'أهلاً بك في ZFast', 'welcome-to-zfast', 'هذا أول منشور تجريبي على إطار ZFast Framework.', 1, 0),
(1, 'دليل البدء السريع',  'quick-start-guide', 'دليل سريع للبدء مع ZFast Framework على InfinityFree.', 1, 5),
(2, 'أفضل ممارسات الأداء', 'performance-best-practices', 'كيف تحافظ على أفضل أداء للاستضافة المشتركة.', 1, 12);

-- تسجيل الترحيلات كمنفّذة (لتفادي إعادة تشغيلها)
INSERT INTO `migrations` (`migration`, `batch`, `executed_at`) VALUES
('2024_01_01_000001_create_users_table', 1, NOW()),
('2024_01_01_000002_create_posts_table', 1, NOW()),
('2024_01_01_000003_create_sessions_table', 1, NOW()),
('2024_01_01_000004_create_notifications_table', 1, NOW()),
('2024_01_01_000005_add_remember_token_to_users', 1, NOW());

SET FOREIGN_KEY_CHECKS = 1;
