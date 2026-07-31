<?php
/**
 * Migration: 2024_01_01_000004_create_notifications_table
 */

return new class {

    public function up(\PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `notifications` (
                `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id`    INT UNSIGNED NULL,
                `type`       VARCHAR(20) NOT NULL DEFAULT 'info',
                `title`      VARCHAR(255) NOT NULL,
                `message`    TEXT NOT NULL,
                `data`       TEXT NULL,
                `read_at`    TIMESTAMP NULL DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `notifications_user_id_index` (`user_id`),
                KEY `notifications_read_at_index` (`read_at`),
                KEY `notifications_type_index` (`type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(\PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `notifications`");
    }
};
