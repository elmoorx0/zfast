<?php
/**
 * LogViewer - عارض السجلات
 *
 * ميزات:
 * - عرض آخر N سطر من السجل
 * - فلترة بالمستوى (error, warning, info)
 * - بحث في السجلات
 * - إحصائيات
 * - عرض JSON payload
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class LogViewer
{
    private string $logPath;

    public function __construct(?string $logPath = null)
    {
        $this->logPath = $logPath ?: dirname(__DIR__, 3) . '/storage/logs';
    }

    /**
     * عرض ملفات السجلات المتاحة
     *
     * @return array<int, array{name: string, size: int, modified: string, lines: int}>
     */
    public function files(): array
    {
        $files = glob($this->logPath . '/*.log*');
        if ($files === false) return [];

        $result = [];
        foreach ($files as $file) {
            $lines = 0;
            $fp = @fopen($file, 'r');
            if ($fp) {
                while (!feof($fp)) {
                    $buffer = fgets($fp, 8192);
                    if ($buffer !== false) $lines++;
                }
                fclose($fp);
            }

            $result[] = [
                'name'     => basename($file),
                'size'     => filesize($file) ?: 0,
                'modified' => date('Y-m-d H:i:s', filemtime($file) ?: 0),
                'lines'    => $lines,
            ];
        }

        // ترتيب بالأحدث
        usort($result, fn($a, $b) => strcmp($b['modified'], $a['modified']));

        return $result;
    }

    /**
     * قراءة آخر N سطر من ملف
     *
     * @param string $filename
     * @param int $lines
     * @return array
     */
    public function tail(string $filename, int $lines = 100): array
    {
        $file = $this->logPath . '/' . basename($filename);

        // منع path traversal
        $realFile = realpath($file);
        $realBase = realpath($this->logPath);
        if ($realFile === false || $realBase === false || !str_starts_with($realFile, $realBase)) {
            return [];
        }

        if (!is_file($realFile)) return [];

        $content = file_get_contents($realFile);
        if ($content === false) return [];

        // إذا كان مضغوط
        if (str_ends_with($file, '.gz')) {
            $data = @file_get_contents('compress.zlib://' . $file);
            if ($data !== false) $content = $data;
        }

        $allLines = explode("\n", $content);
        $allLines = array_filter($allLines, fn($l) => trim($l) !== '');

        return array_slice(array_reverse($allLines), 0, $lines);
    }

    /**
     * فلترة السجلات بالمستوى
     *
     * @param string $filename
     * @param string $level  (emergency, alert, critical, error, warning, notice, info, debug)
     * @param int $limit
     * @return array
     */
    public function byLevel(string $filename, string $level, int $limit = 100): array
    {
        $lines = $this->tail($filename, 10000);

        return array_values(array_filter($lines, function ($line) use ($level) {
            return stripos($line, '.' . strtoupper($level) . ':') !== false;
        }));
    }

    /**
     * بحث في السجلات
     *
     * @param string $filename
     * @param string $query
     * @param int $limit
     * @return array
     */
    public function search(string $filename, string $query, int $limit = 100): array
    {
        $lines = $this->tail($filename, 10000);

        return array_values(array_filter($lines, function ($line) use ($query) {
            return stripos($line, $query) !== false;
        }));
    }

    /**
     * إحصائيات ملف سجل
     *
     * @param string $filename
     * @return array
     */
    public function stats(string $filename): array
    {
        $lines = $this->tail($filename, 10000);

        $stats = [
            'total'  => count($lines),
            'levels' => [
                'emergency' => 0,
                'alert'     => 0,
                'critical'  => 0,
                'error'     => 0,
                'warning'   => 0,
                'notice'    => 0,
                'info'      => 0,
                'debug'     => 0,
            ],
        ];

        foreach ($lines as $line) {
            foreach ($stats['levels'] as $level => &$count) {
                if (stripos($line, '.' . strtoupper($level) . ':') !== false) {
                    $count++;
                    break;
                }
            }
        }

        return $stats;
    }

    /**
     * حذف ملف سجل
     */
    public function delete(string $filename): bool
    {
        $file = $this->logPath . '/' . basename($filename);
        $realFile = realpath($file);
        $realBase = realpath($this->logPath);
        if ($realFile === false || $realBase === false || !str_starts_with($realFile, $realBase)) {
            return false;
        }
        return @unlink($realFile);
    }

    /**
     * تفريغ ملف سجل (مع الاحتفاظ بالملف)
     */
    public function clear(string $filename): bool
    {
        $file = $this->logPath . '/' . basename($filename);
        $realFile = realpath($file);
        $realBase = realpath($this->logPath);
        if ($realFile === false || $realBase === false || !str_starts_with($realFile, $realBase)) {
            return false;
        }
        return file_put_contents($realFile, '') !== false;
    }
}
