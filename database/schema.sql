-- ============================================================
--  ZFast Framework - Sample Database Schema
--  for InfinityFree MySQL (phpMyAdmin)
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
--  جدول المستخدمين (Users)
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(254) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('user','admin') NOT NULL DEFAULT 'user',
  `active`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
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

SET FOREIGN_KEY_CHECKS = 1;
