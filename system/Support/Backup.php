<?php
/**
 * Backup - نظام النسخ الاحتياطي (DB + Files)
 *
 * ميزات:
 * - نسخ احتياطي لقاعدة البيانات (SQL dump)
 * - نسخ احتياطي للملفات (tar.gz)
 * - جدولة النسخ (يومي/أسبوعي)
 * - تنظيف النسخ القديمة
 * - استعادة النسخ
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

use ZFast\System\Database\Connection;
use Exception;

final class Backup
{
    private string $backupPath;
    private int $maxBackups;
    private bool $compressDb;

    public function __construct(string $backupPath = '', int $maxBackups = 7, bool $compressDb = true)
    {
        $this->backupPath = $backupPath ?: dirname(__DIR__, 3) . '/storage/backups';
        $this->maxBackups = $maxBackups;
        $this->compressDb = $compressDb;

        if (!is_dir($this->backupPath)) {
            @mkdir($this->backupPath, 0755, true);
        }
    }

    /**
     * نسخة احتياطية كاملة (DB + Files)
     *
     * @param string $type  'db' | 'files' | 'all'
     * @return array  معلومات النسخة
     * @throws Exception
     */
    public function create(string $type = 'all'): array
    {
        $timestamp = date('Y-m-d_His');
        $results = [
            'timestamp' => $timestamp,
            'type'      => $type,
            'files'     => [],
            'size'      => 0,
        ];

        if ($type === 'db' || $type === 'all') {
            $dbFile = $this->backupPath . "/db_{$timestamp}.sql";
            if ($this->compressDb) {
                $dbFile .= '.gz';
            }

            $this->backupDatabase($dbFile);
            $results['files']['database'] = $dbFile;
            $results['size'] += filesize($dbFile) ?: 0;
        }

        if ($type === 'files' || $type === 'all') {
            $filesBackup = $this->backupPath . "/files_{$timestamp}.tar.gz";
            $this->backupFiles($filesBackup);
            $results['files']['files'] = $filesBackup;
            $results['size'] += filesize($filesBackup) ?: 0;
        }

        // تنظيف النسخ القديمة
        $this->cleanupOldBackups();

        return $results;
    }

    /**
     * نسخ احتياطي لقاعدة البيانات
     *
     * @param string $outputFile
     * @throws Exception
     */
    private function backupDatabase(string $outputFile): void
    {
        $pdo = Connection::getPdo();

        $sql = "-- ZFast Framework Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- Database: " . (getenv('DB_NAME') ?: 'unknown') . "\n\n";

        // الحصول على كل الجداول
        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            $sql .= "\n-- Table: {$table}\n";
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";

            // هيكل الجدول
            $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
            $sql .= $createStmt['Create Table'] . ";\n\n";

            // البيانات
            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(\PDO::FETCH_ASSOC);

            if (!empty($rows)) {
                $sql .= "INSERT INTO `{$table}` VALUES ";

                $valuesList = [];
                foreach ($rows as $row) {
                    $values = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                        } else {
                            $values[] = $pdo->quote((string)$value);
                        }
                    }
                    $valuesList[] = '(' . implode(', ', $values) . ')';
                }

                $sql .= implode(",\n", $valuesList) . ";\n";
            }

            $sql .= "\n";
        }

        // كتابة (مع ضغط إن لزم)
        if ($this->compressDb && function_exists('gzopen')) {
            $gz = gzopen($outputFile, 'w9');
            if ($gz === false) {
                throw new Exception("Cannot create backup file: {$outputFile}");
            }
            gzwrite($gz, $sql);
            gzclose($gz);
        } else {
            file_put_contents($outputFile, $sql, LOCK_EX);
        }
    }

    /**
     * نسخ احتياطي للملفات (app/ + config/ + database/)
     *
     * @param string $outputFile
     * @throws Exception
     */
    private function backupFiles(string $outputFile): void
    {
        $basePath = dirname(__DIR__, 3);
        $dirs = ['app', 'config', 'database', 'public'];

        $tempFile = $outputFile . '.tmp';
        $tar = new \PharData($tempFile);

        foreach ($dirs as $dir) {
            $fullPath = $basePath . '/' . $dir;
            if (is_dir($fullPath)) {
                $tar->buildFromDirectory($fullPath, '/.*/');
            }
        }

        // ضغط بـ gzip
        $tar->compress(\Phar::GZ);

        // إعادة تسمية
        @rename($tempFile . '.gz', $outputFile);
        @unlink($tempFile);
    }

    /**
     * استعادة قاعدة البيانات من نسخة
     *
     * @param string $backupFile
     * @return int  عدد الاستعلامات المنفذة
     * @throws Exception
     */
    public function restoreDatabase(string $backupFile): int
    {
        if (!is_file($backupFile)) {
            throw new Exception("Backup file not found: {$backupFile}");
        }

        // قراءة المحتوى
        if (str_ends_with($backupFile, '.gz') && function_exists('gzopen')) {
            $gz = gzopen($backupFile, 'r');
            $sql = '';
            while (!gzeof($gz)) {
                $sql .= gzread($gz, 8192);
            }
            gzclose($gz);
        } else {
            $sql = file_get_contents($backupFile);
        }

        if ($sql === false || $sql === '') {
            throw new Exception("Failed to read backup file");
        }

        // تنفيذ الاستعلامات
        $pdo = Connection::getPdo();

        // تعطيل foreign key checks مؤقتاً
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        try {
            // تقسيم الـ SQL بـ ; (مع تجاهل التعليقات)
            $statements = $this->splitSqlStatements($sql);

            $count = 0;
            foreach ($statements as $stmt) {
                $stmt = trim($stmt);
                if ($stmt === '' || str_starts_with($stmt, '--')) continue;

                $pdo->exec($stmt);
                $count++;
            }

            return $count;
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    /**
     * تقسيم SQL إلى استعلامات منفصلة
     */
    private function splitSqlStatements(string $sql): array
    {
        // إزالة التعليقات
        $sql = preg_replace('/--.*$/m', '', $sql);

        // تقسيم بـ ;
        return array_filter(explode(";\n", $sql), fn($s) => trim($s) !== '');
    }

    /**
     * تنظيف النسخ القديمة
     *
     * @return int  عدد الملفات المحذوفة
     */
    public function cleanupOldBackups(): int
    {
        $files = glob($this->backupPath . '/*.{sql,sql.gz,tar.gz}', GLOB_BRACE);
        if ($files === false) return 0;

        // فرز بالتاريخ (الأحدث أولاً)
        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));

        $deleted = 0;
        if (count($files) > $this->maxBackups) {
            $toDelete = array_slice($files, $this->maxBackups);
            foreach ($toDelete as $file) {
                if (@unlink($file)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    /**
     * عرض كل النسخ الاحتياطية
     *
     * @return array<int, array{name: string, size: int, date: string, type: string}>
     */
    public function list(): array
    {
        $files = glob($this->backupPath . '/*.{sql,sql.gz,tar.gz}', GLOB_BRACE);
        if ($files === false) return [];

        $backups = [];
        foreach ($files as $file) {
            $backups[] = [
                'name' => basename($file),
                'size' => filesize($file) ?: 0,
                'date' => date('Y-m-d H:i:s', filemtime($file) ?: 0),
                'type' => str_starts_with(basename($file), 'db_') ? 'database' : 'files',
            ];
        }

        // فرز بالتاريخ (الأحدث أولاً)
        usort($backups, fn($a, $b) => strcmp($b['date'], $a['date']));

        return $backups;
    }

    /**
     * حذف نسخة احتياطية
     */
    public function delete(string $filename): bool
    {
        $file = $this->backupPath . '/' . basename($filename);

        // منع path traversal
        $realFile = realpath($file);
        $realBase = realpath($this->backupPath);

        if ($realFile === false || $realBase === false || !str_starts_with($realFile, $realBase)) {
            return false;
        }

        return @unlink($realFile);
    }

    /**
     * الحجم الإجمالي للنسخ الاحتياطية
     */
    public function totalSize(): int
    {
        $files = glob($this->backupPath . '/*.{sql,sql.gz,tar.gz}', GLOB_BRACE);
        if ($files === false) return 0;

        $size = 0;
        foreach ($files as $file) {
            $size += filesize($file) ?: 0;
        }
        return $size;
    }
}
