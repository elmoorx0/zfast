<?php
/**
 * Seeder - ملء قاعدة البيانات ببيانات أولية
 *
 * الاستخدام:
 *   php zfast seed              - تشغيل كل الـ seeders
 *   php zfast seed UsersSeeder  - تشغيل seeder محدد
 *
 * @package ZFast\System\Database
 */

namespace ZFast\System\Database;

use PDO;
use Exception;

final class Seeder
{
    private string $seedersPath;

    public function __construct(string $seedersPath)
    {
        $this->seedersPath = rtrim($seedersPath, '/\\');

        if (!is_dir($this->seedersPath)) {
            @mkdir($this->seedersPath, 0755, true);
        }
    }

    /**
     * تشغيل كل الـ seeders أو seeder محدد
     *
     * @param string|null $specific  اسم seeder محدد (بدون .php)
     * @return array<string>
     */
    public function run(?string $specific = null): array
    {
        $pdo = Connection::getPdo();
        $files = glob($this->seedersPath . '/*.php');
        sort($files);

        $ran = [];
        foreach ($files as $file) {
            $name = basename($file, '.php');

            if ($specific !== null && $specific !== $name) {
                continue;
            }

            $seeder = require $file;
            if (!is_object($seeder) || !method_exists($seeder, 'run')) {
                throw new Exception("Seeder [{$name}] must return an object with run() method");
            }

            $seeder->run($pdo);
            $ran[] = $name;
        }

        return $ran;
    }

    /**
     * إنشاء seeder جديد
     */
    public function create(string $name): string
    {
        $name = preg_replace('/[^a-zA-Z0-9_]/', '', $name);
        if (!str_ends_with($name, 'Seeder')) {
            $name .= 'Seeder';
        }

        $filename = $name . '.php';
        $path = $this->seedersPath . '/' . $filename;

        $template = <<<PHP
<?php
/**
 * Seeder: {$name}
 */

return new class {

    public function run(PDO \$pdo): void
    {
        // مثال:
        // \$pdo->exec("INSERT INTO users (name, email, password) VALUES (?, ?, ?)", [
        //     'Admin',
        //     'admin@example.com',
        //     password_hash('password', PASSWORD_BCRYPT),
        // ]);
    }
};

PHP;

        file_put_contents($path, $template);
        return $path;
    }
}
