<?php
/**
 * Migration: 2024_01_01_000005_add_remember_token_to_users
 */

return new class {

    public function up(\PDO $pdo): void
    {
        // إضافة حقل remember_token إن لم يوجد
        try {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `remember_token` VARCHAR(100) NULL AFTER `password`");
        } catch (\PDOException $e) {
            // الحقل قد يكون موجوداً
        }

        try {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `last_login` TIMESTAMP NULL DEFAULT NULL AFTER `remember_token`");
        } catch (\PDOException $e) {
            // الحقل قد يكون موجوداً
        }
    }

    public function down(\PDO $pdo): void
    {
        try {
            $pdo->exec("ALTER TABLE `users` DROP COLUMN `remember_token`");
            $pdo->exec("ALTER TABLE `users` DROP COLUMN `last_login`");
        } catch (\PDOException $e) {
            // تجاهل
        }
    }
};
