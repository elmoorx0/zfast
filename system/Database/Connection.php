<?php
/**
 * Connection - إدارة اتصال PDO مع Lazy Loading
 *
 * لا يتم الاتصال بقاعدة البيانات إلا عند أول استعلام فعلي.
 *
 * @package ZFast\System\Database
 */

namespace ZFast\System\Database;

use PDO;
use PDOException;
use Exception;

final class Connection
{
    private static ?PDO $pdo = null;
    private static array $config = [];
    private static int  $queryCount = 0;

    /**
     * تعيين إعدادات الاتصال
     */
    public static function configure(array $config): void
    {
        self::$config = $config;
    }

    /**
     * الحصول على نسخة PDO (Lazy)
     *
     * @return PDO
     * @throws Exception
     */
    public static function getPdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $cfg = self::$config;

        if (empty($cfg['host']) || empty($cfg['database'])) {
            throw new Exception('Database configuration missing: host or database');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'] ?? 3306,
            $cfg['database'],
            $cfg['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // Prepared statements حقيقية
            PDO::ATTR_PERSISTENT         => false, // مهم: false في الاستضافات المشتركة
        ];

        try {
            self::$pdo = new PDO($dsn, $cfg['username'] ?? '', $cfg['password'] ?? '', $options);
        } catch (PDOException $e) {
            throw new Exception('Database connection failed: ' . $e->getMessage());
        }

        return self::$pdo;
    }

    /**
     * هل تم الاتصال فعلاً؟
     */
    public static function isConnected(): bool
    {
        return self::$pdo !== null;
    }

    /**
     * عدد الاستعلامات المنفذة (للـ profiling)
     */
    public static function getQueryCount(): int
    {
        return self::$queryCount;
    }

    /**
     * زيادة عداد الاستعلامات
     */
    public static function incrementQueryCount(): void
    {
        self::$queryCount++;
    }

    /**
     * إغلاق الاتصال (مهم للاستضافات المشتركة)
     */
    public static function disconnect(): void
    {
        self::$pdo = null;
    }
}
