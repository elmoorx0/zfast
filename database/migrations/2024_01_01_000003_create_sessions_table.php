<?php
/**
 * Migration: 2024_01_01_000003_create_sessions_table
 */

return new class {

    public function up(\PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sessions` (
                `id`         VARCHAR(128) NOT NULL,
                `user_id`    INT UNSIGNED NULL,
                `ip_address` VARCHAR(45) NULL,
                `user_agent` TEXT NULL,
                `payload`    TEXT NOT NULL,
                `last_activity` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id`),
                KEY `sessions_user_id_foreign` (`user_id`),
                KEY `sessions_last_activity_index` (`last_activity`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(\PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `sessions`");
    }
};
