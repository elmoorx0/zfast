<?php
/**
 * Migration - نظام ترحيل قواعد البيانات
 *
 * - خفيف، بدون تبعيات
 * - يسجل الترحيلات في جدول migrations
 * - يدعم up و down (rollback)
 * - يدعم seeding للبيانات الأولية
 *
 * @package ZFast\System\Database
 */

namespace ZFast\System\Database;

use PDO;
use Exception;

final class Migration
{
    private string $migrationsPath;
    private string $tableName = 'migrations';

    public function __construct(string $migrationsPath)
    {
        $this->migrationsPath = rtrim($migrationsPath, '/\\');

        if (!is_dir($this->migrationsPath)) {
            @mkdir($this->migrationsPath, 0755, true);
        }
    }

    /**
     * إنشاء جدول migrations إن لم يوجد
     */
    public function ensureTable(): void
    {
        $pdo = Connection::getPdo();
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->tableName}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `migration` VARCHAR(255) NOT NULL,
            `batch` INT UNSIGNED NOT NULL DEFAULT 0,
            `executed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `migration_unique` (`migration`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $pdo->exec($sql);
    }

    /**
     * تنفيذ الترحيلات المعلّقة
     *
     * @return array<string>  أسماء الترحيلات المنفّذة
     */
    public function migrate(): array
    {
        $this->ensureTable();
        $pdo = Connection::getPdo();

        // الحصول على آخر batch number
        $stmt = $pdo->query("SELECT MAX(batch) AS max_batch FROM `{$this->tableName}`");
        $row  = $stmt->fetch();
        $batch = ((int)($row['max_batch'] ?? 0)) + 1;

        // الحصول على الترحيلات المنفّذة
        $executed = $pdo->query("SELECT migration FROM `{$this->tableName}`")
                        ->fetchAll(PDO::FETCH_COLUMN);

        $executedSet = array_flip($executed);

        // قراءة ملفات الترحيل
        $files = glob($this->migrationsPath . '/*.php');
        sort($files);

        $ran = [];
        foreach ($files as $file) {
            $name = basename($file, '.php');

            if (isset($executedSet[$name])) {
                continue; // تم تنفيذه
            }

            $migration = require $file;
            if (!is_object($migration) || !method_exists($migration, 'up')) {
                throw new Exception("Migration [{$name}] must return an object with up() method");
            }

            // تنفيذ
            $migration->up($pdo);

            // تسجيل
            $stmt = $pdo->prepare("INSERT INTO `{$this->tableName}` (migration, batch) VALUES (?, ?)");
            $stmt->execute([$name, $batch]);

            $ran[] = $name;
        }

        return $ran;
    }

    /**
     * التراجع عن آخر batch
     *
     * @param int $steps  عدد الترحيلات للتراجع
     * @return array<string>
     */
    public function rollback(int $steps = 1): array
    {
        $this->ensureTable();
        $pdo = Connection::getPdo();

        // الحصول على آخر batch
        $stmt = $pdo->query("SELECT MAX(batch) AS max_batch FROM `{$this->tableName}`");
        $row  = $stmt->fetch();
        $lastBatch = (int)($row['max_batch'] ?? 0);

        if ($lastBatch === 0) {
            return [];
        }

        // الحصول على ترحيلات هذا الـ batch
        $stmt = $pdo->prepare(
            "SELECT migration FROM `{$this->tableName}` WHERE batch = ? ORDER BY id DESC LIMIT ?"
        );
        $stmt->bindValue(1, $lastBatch, PDO::PARAM_INT);
        $stmt->bindValue(2, $steps, PDO::PARAM_INT);
        $stmt->execute();

        $migrations = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $rolled = [];

        foreach ($migrations as $name) {
            $file = $this->migrationsPath . '/' . $name . '.php';

            if (!is_file($file)) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                $migration->down($pdo);
            }

            // حذف من السجل
            $stmt = $pdo->prepare("DELETE FROM `{$this->tableName}` WHERE migration = ?");
            $stmt->execute([$name]);

            $rolled[] = $name;
        }

        return $rolled;
    }

    /**
     * التراجع عن كل الترحيلات
     */
    public function reset(): array
    {
        $this->ensureTable();
        $pdo = Connection::getPdo();

        $migrations = $pdo->query("SELECT migration FROM `{$this->tableName}` ORDER BY id DESC")
                          ->fetchAll(PDO::FETCH_COLUMN);

        $reset = [];
        foreach ($migrations as $name) {
            $file = $this->migrationsPath . '/' . $name . '.php';
            if (!is_file($file)) continue;

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                $migration->down($pdo);
            }
            $reset[] = $name;
        }

        // تفريغ الجدول
        $pdo->exec("TRUNCATE TABLE `{$this->tableName}`");

        return $reset;
    }

    /**
     * حالة الترحيلات
     */
    public function status(): array
    {
        $this->ensureTable();
        $pdo = Connection::getPdo();

        $executed = $pdo->query("SELECT migration, batch, executed_at FROM `{$this->tableName}` ORDER BY id")
                        ->fetchAll();

        $executedMap = [];
        foreach ($executed as $row) {
            $executedMap[$row['migration']] = $row;
        }

        $files = glob($this->migrationsPath . '/*.php');
        sort($files);

        $status = [];
        foreach ($files as $file) {
            $name = basename($file, '.php');
            $status[] = [
                'migration'    => $name,
                'executed'     => isset($executedMap[$name]),
                'batch'        => $executedMap[$name]['batch'] ?? null,
                'executed_at'  => $executedMap[$name]['executed_at'] ?? null,
            ];
        }

        return $status;
    }

    /**
     * إنشاء ترحيل جديد
     *
     * @param string $name
     * @return string  مسار الملف المُنشأ
     */
    public function create(string $name): string
    {
        // تحويل الاسم إلى snake_case
        $name = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($name));
        $filename = date('Y_m_d_His') . '_' . $name . '.php';
        $path = $this->migrationsPath . '/' . $filename;

        $template = $this->getMigrationTemplate($name);

        file_put_contents($path, $template);

        return $path;
    }

    /**
     * قالب ترحيل جديد
     */
    private function getMigrationTemplate(string $name): string
    {
        $className = str_replace('_', '', ucwords($name, '_'));

        return <<<PHP
<?php
/**
 * Migration: {$name}
 * Generated: " . date('Y-m-d H:i:s') . "
 */

return new class {

    /**
     * تنفيذ الترحيل
     */
    public function up(PDO \$pdo): void
    {
        // مثال:
        // \$pdo->exec("CREATE TABLE `{$name}` (
        //     `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        //     `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        //     PRIMARY KEY (`id`)
        // ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * التراجع عن الترحيل
     */
    public function down(PDO \$pdo): void
    {
        // \$pdo->exec("DROP TABLE IF EXISTS `{$name}`");
    }
};

PHP;
    }
}
