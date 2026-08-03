<?php
/**
 * Migration: 2024_01_01_000005_add_remember_token_to_users
 *
 * يضيف أعمدة:
 * - remember_token: لتذكرني (Remember Me)
 * - last_login: آخر تسجيل دخول
 * - permissions: صلاحيات إضافية (comma-separated)
 */

return new class {

    public function up(\PDO $pdo): void
    {
        // إضافة حقل remember_token إن لم يوجد
        try {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `remember_token` VARCHAR(100) NULL DEFAULT NULL AFTER `password`");
        } catch (\PDOException $e) {
            // الحقل قد يكون موجوداً
        }

        try {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `last_login` TIMESTAMP NULL DEFAULT NULL AFTER `remember_token`");
        } catch (\PDOException $e) {
            // الحقل قد يكون موجوداً
        }

        try {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `permissions` VARCHAR(500) NULL DEFAULT NULL AFTER `role`");
        } catch (\PDOException $e) {
            // الحقل قد يكون موجوداً
        }

        // إضافة index على remember_token لتحسين الأداء
        try {
            $pdo->exec("ALTER TABLE `users` ADD INDEX `users_remember_token_index` (`remember_token`)");
        } catch (\PDOException $e) {
            // الـ index قد يكون موجوداً
        }
    }

    public function down(\PDO $pdo): void
    {
        try {
            $pdo->exec("ALTER TABLE `users` DROP INDEX `users_remember_token_index`");
        } catch (\PDOException $e) {
            // تجاهل
        }

        try {
            $pdo->exec("ALTER TABLE `users` DROP COLUMN `permissions`");
        } catch (\PDOException $e) {}

        try {
            $pdo->exec("ALTER TABLE `users` DROP COLUMN `remember_token`");
        } catch (\PDOException $e) {}

        try {
            $pdo->exec("ALTER TABLE `users` DROP COLUMN `last_login`");
        } catch (\PDOException $e) {}
    }
};
