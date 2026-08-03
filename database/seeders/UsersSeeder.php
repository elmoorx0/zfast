<?php
/**
 * UsersSeeder - بيانات أولية للمستخدمين
 */

return new class {

    public function run(\PDO $pdo): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO `users` (`name`, `email`, `password`, `role`, `active`, `created_at`)
             VALUES (?, ?, ?, ?, 1, NOW())"
        );

        // 4 placeholders: name, email, password, role (active=1, created_at=NOW())
        $users = [
            ['مدير الموقع', 'admin@example.com', password_hash('admin123', PASSWORD_BCRYPT), 'admin'],
            ['أحمد محمد',   'ahmed@example.com', password_hash('user123', PASSWORD_BCRYPT),  'user'],
            ['سارة علي',    'sara@example.com',  password_hash('user123', PASSWORD_BCRYPT),  'user'],
            ['محمد إبراهيم', 'mohamed@example.com', password_hash('user123', PASSWORD_BCRYPT), 'user'],
            ['فاطمة أحمد',  'fatima@example.com', password_hash('user123', PASSWORD_BCRYPT), 'user'],
        ];

        foreach ($users as $user) {
            // كل user array يحوي 4 عناصر (name, email, password, role)
            $stmt->execute($user);
        }
    }
};
