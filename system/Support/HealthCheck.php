<?php
/**
 * HealthCheck - فحص صحة شامل مع dependencies
 *
 * ميزات:
 * - فحص DB connection
 * - فحص storage permissions
 * - فحص cache status
 * - فحص queue status
 * - فحص PHP extensions
 * - فحص memory usage
 * - تقرير JSON مفصل
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

use ZFast\System\Database\Connection;
use ZFast\System\Database\QueryBuilder;
use Exception;

final class HealthCheck
{
    private array $checks = [];
    private array $results = [];
    private bool $verbose = false;

    /**
     * تشغيل كل الفحوصات
     *
     * @param bool $verbose  تفاصيل أكثر
     * @return array
     */
    public function run(bool $verbose = false): array
    {
        $this->verbose = $verbose;
        $this->results = [];

        // 1. PHP Environment
        $this->checkPhp();

        // 2. Extensions
        $this->checkExtensions();

        // 3. Database
        $this->checkDatabase();

        // 4. Storage
        $this->checkStorage();

        // 5. Cache
        $this->checkCache();

        // 6. Queue
        $this->checkQueue();

        // 7. Memory & Performance
        $this->checkMemory();

        // 8. Security
        $this->checkSecurity();

        // 9. Configuration
        $this->checkConfiguration();

        // الحالة الإجمالية
        $allHealthy = true;
        foreach ($this->results as $check) {
            if ($check['status'] !== 'healthy') {
                $allHealthy = false;
                break;
            }
        }

        return [
            'status'       => $allHealthy ? 'healthy' : 'unhealthy',
            'timestamp'    => date('c'),
            'duration_ms'  => round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2),
            'checks'       => $this->results,
            'summary'      => $this->getSummary(),
        ];
    }

    /**
     * فحص PHP
     */
    private function checkPhp(): void
    {
        $version = PHP_VERSION;
        $minVersion = '8.1.0';

        $healthy = version_compare($version, $minVersion, '>=');

        $this->results['php'] = [
            'status'  => $healthy ? 'healthy' : 'unhealthy',
            'version' => $version,
            'min_required' => $minVersion,
            'sapi'    => php_sapi_name(),
            'os'      => PHP_OS,
        ];
    }

    /**
     * فحص الإضافات
     */
    private function checkExtensions(): void
    {
        $required = ['pdo_mysql', 'mbstring', 'json', 'openssl'];
        $recommended = ['gd', 'curl', 'zip', 'intl', 'opcache'];

        $missing = [];
        foreach ($required as $ext) {
            if (!extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }

        $recommendedStatus = [];
        foreach ($recommended as $ext) {
            $recommendedStatus[$ext] = extension_loaded($ext);
        }

        $this->results['extensions'] = [
            'status'      => empty($missing) ? 'healthy' : 'unhealthy',
            'required'    => array_fill_keys($required, true),
            'missing'     => $missing,
            'recommended' => $recommendedStatus,
        ];
    }

    /**
     * فحص قاعدة البيانات
     */
    private function checkDatabase(): void
    {
        try {
            $start = microtime(true);
            $pdo = Connection::getPdo();

            // تنفيذ استعلام بسيط
            $pdo->query('SELECT 1');
            $latency = round((microtime(true) - $start) * 1000, 2);

            $this->results['database'] = [
                'status'   => 'healthy',
                'latency'  => $latency . ' ms',
                'driver'   => $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME),
                'version'  => $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION),
            ];
        } catch (Exception $e) {
            $this->results['database'] = [
                'status'  => 'unhealthy',
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * فحص التخزين
     */
    private function checkStorage(): void
    {
        $basePath = dirname(__DIR__, 3);
        $dirs = [
            'cache'      => $basePath . '/storage/cache',
            'logs'       => $basePath . '/storage/logs',
            'sessions'   => $basePath . '/storage/sessions',
            'queue'      => $basePath . '/storage/queue',
            'backups'    => $basePath . '/storage/backups',
            'framework'  => $basePath . '/storage/framework',
        ];

        $status = [];
        $allWritable = true;

        foreach ($dirs as $name => $path) {
            $exists = is_dir($path);
            $writable = $exists && is_writable($path);
            $status[$name] = [
                'path'      => str_replace($basePath, '', $path),
                'exists'    => $exists,
                'writable'  => $writable,
                'size'      => $exists ? $this->dirSize($path) : 0,
            ];
            if (!$writable) $allWritable = false;
        }

        $this->results['storage'] = [
            'status' => $allWritable ? 'healthy' : 'unhealthy',
            'dirs'   => $status,
        ];
    }

    /**
     * فحص الكاش
     */
    private function checkCache(): void
    {
        $basePath = dirname(__DIR__, 3);
        $cacheDir = $basePath . '/storage/cache';

        $compiledFiles = [
            'routes'   => $cacheDir . '/routes.php',
            'config'   => $cacheDir . '/config.php',
            'classmap' => $cacheDir . '/classmap.php',
        ];

        $status = [];
        foreach ($compiledFiles as $name => $file) {
            $status[$name] = [
                'compiled' => is_file($file),
                'size'     => is_file($file) ? filesize($file) : 0,
                'modified' => is_file($file) ? date('Y-m-d H:i:s', filemtime($file)) : null,
            ];
        }

        $cacheFiles = glob($cacheDir . '/*.cache');
        $cacheCount = $cacheFiles === false ? 0 : count($cacheFiles);

        $this->results['cache'] = [
            'status'       => 'healthy',
            'compiled'     => $status,
            'runtime_cache' => $cacheCount . ' files',
        ];
    }

    /**
     * فحص Queue
     */
    private function checkQueue(): void
    {
        $basePath = dirname(__DIR__, 3);
        $queuePath = $basePath . '/storage/queue';

        $queues = ['high', 'default', 'low'];
        $status = [];
        $totalPending = 0;

        foreach ($queues as $queue) {
            $files = glob($queuePath . '/' . $queue . '/*.json');
            $count = $files === false ? 0 : count($files);
            $status[$queue] = $count;
            $totalPending += $count;
        }

        $failedFiles = glob($queuePath . '/failed/*.json');
        $failedCount = $failedFiles === false ? 0 : count($failedFiles);

        $this->results['queue'] = [
            'status'       => 'healthy',
            'pending'      => $status,
            'total_pending' => $totalPending,
            'failed'       => $failedCount,
        ];
    }

    /**
     * فحص الذاكرة
     */
    private function checkMemory(): void
    {
        $used = memory_get_usage(true);
        $peak = memory_get_peak_usage(true);
        $limit = $this->parseMemoryLimit(ini_get('memory_limit'));

        $usedPercent = $limit > 0 ? ($used / $limit) * 100 : 0;

        $status = 'healthy';
        if ($usedPercent > 90) {
            $status = 'critical';
        } elseif ($usedPercent > 75) {
            $status = 'warning';
        }

        $this->results['memory'] = [
            'status'       => $status,
            'used'         => $this->formatBytes($used),
            'peak'         => $this->formatBytes($peak),
            'limit'        => ini_get('memory_limit'),
            'used_percent' => round($usedPercent, 1) . '%',
        ];
    }

    /**
     * فحص الأمان
     */
    private function checkSecurity(): void
    {
        $checks = [
            'app_key_set'     => !empty(getenv('APP_KEY')) && getenv('APP_KEY') !== 'change-this-to-a-random-secret-key',
            'display_errors'  => ini_get('display_errors') === '0' || ini_get('display_errors') === '',
            'https'           => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'env_production'  => getenv('APP_ENV') === 'production',
        ];

        $allSecure = $checks['app_key_set'] && !$checks['display_errors'];

        $this->results['security'] = [
            'status' => $allSecure ? 'healthy' : 'warning',
            'checks' => $checks,
        ];
    }

    /**
     * فحص الإعدادات
     */
    private function checkConfiguration(): void
    {
        $basePath = dirname(__DIR__, 3);
        $files = [
            '.env'           => $basePath . '/.env',
            'config/app.php' => $basePath . '/config/app.php',
            'config/routes.php' => $basePath . '/config/routes.php',
            'config/database.php' => $basePath . '/config/database.php',
        ];

        $status = [];
        foreach ($files as $name => $path) {
            $status[$name] = is_file($path);
        }

        $this->results['configuration'] = [
            'status' => 'healthy',
            'files'  => $status,
        ];
    }

    /**
     * ملخص الحالة
     */
    private function getSummary(): array
    {
        $healthy = 0;
        $unhealthy = 0;
        $warnings = 0;

        foreach ($this->results as $check) {
            switch ($check['status']) {
                case 'healthy':
                    $healthy++;
                    break;
                case 'unhealthy':
                case 'critical':
                    $unhealthy++;
                    break;
                case 'warning':
                    $warnings++;
                    break;
            }
        }

        return [
            'total'     => count($this->results),
            'healthy'   => $healthy,
            'unhealthy' => $unhealthy,
            'warnings'  => $warnings,
        ];
    }

    /**
     * حجم مجلد
     */
    private function dirSize(string $dir): int
    {
        $size = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $size += $file->getSize();
        }
        return $size;
    }

    /**
     * تحويل memory_limit لـ bytes
     */
    private function parseMemoryLimit(string $limit): int
    {
        if ($limit === '-1') return 0;
        $value = (int)$limit;
        $unit = strtolower(substr($limit, -1));
        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };
    }

    /**
     * تنسيق البايتات
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB'];
        $pow = floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
