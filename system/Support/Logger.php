<?php
/**
 * Logger - نظام سجلات خفيف (File-based)
 *
 * مُحسّن:
 * - مستويات متعددة (emergency, alert, critical, error, warning, notice, info, debug)
 * - تدوير يومي تلقائي (daily log files)
 * - كتابة atomic مع LOCK_EX
 * - لا يعتمد على syslog أو error_log
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class Logger
{
    public const EMERGENCY = 'emergency';
    public const ALERT     = 'alert';
    public const CRITICAL  = 'critical';
    public const ERROR     = 'error';
    public const WARNING   = 'warning';
    public const NOTICE    = 'notice';
    public const INFO      = 'info';
    public const DEBUG     = 'debug';

    private string $logPath;
    private int    $maxFileSize; // bytes
    private bool   $enabled;

    public function __construct(string $logPath, bool $enabled = true, int $maxFileSize = 5_242_880)
    {
        $this->logPath      = rtrim($logPath, '/\\');
        $this->enabled      = $enabled;
        $this->maxFileSize  = $maxFileSize;

        if (!is_dir($this->logPath)) {
            @mkdir($this->logPath, 0755, true);
        }
    }

    /**
     * تسجيل رسالة طوارئ - النظام غير قابل للاستخدام
     */
    public function emergency(string $message, array $context = []): void
    {
        $this->log(self::EMERGENCY, $message, $context);
    }

    public function alert(string $message, array $context = []): void
    {
        $this->log(self::ALERT, $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log(self::CRITICAL, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log(self::ERROR, $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log(self::WARNING, $message, $context);
    }

    public function notice(string $message, array $context = []): void
    {
        $this->log(self::NOTICE, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log(self::INFO, $message, $context);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log(self::DEBUG, $message, $context);
    }

    /**
     * تسجيل رسالة بمستوى محدد
     */
    public function log(string $level, string $message, array $context = []): void
    {
        if (!$this->enabled) return;

        $file = $this->getLogFile();

        // استبدال context placeholders {key}
        if (!empty($context)) {
            foreach ($context as $key => $value) {
                if (is_scalar($value) || is_null($value)) {
                    $message = str_replace('{' . $key . '}', (string)$value, $message);
                }
            }
        }

        // تنسيق السجل
        $entry = sprintf(
            "[%s] %s.%s: %s %s\n",
            date('Y-m-d H:i:s'),
            'app',
            strtoupper($level),
            $message,
            !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''
        );

        // كتابة atomic
        @file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);

        // تدوير السجل إن تجاوز الحجم
        $this->rotateIfNeeded($file);
    }

    /**
     * الحصول على ملف السجل اليومي
     */
    private function getLogFile(): string
    {
        return $this->logPath . '/app-' . date('Y-m-d') . '.log';
    }

    /**
     * تدوير السجل إذا تجاوز الحجم الأقصى
     */
    private function rotateIfNeeded(string $file): void
    {
        if (!is_file($file)) return;

        $size = filesize($file);
        if ($size === false || $size < $this->maxFileSize) {
            return;
        }

        // إعادة تسمية بـ timestamp
        $rotated = $file . '.' . date('His');
        @rename($file, $rotated);

        // ضغط اختياري (إذا كان gzip متاح)
        if (function_exists('gzopen')) {
            $gz = gzopen($rotated . '.gz', 'w9');
            if ($gz) {
                $data = file_get_contents($rotated);
                if ($data !== false) {
                    gzwrite($gz, $data);
                }
                gzclose($gz);
                @unlink($rotated);
            }
        }
    }

    /**
     * تنظيف السجلات القديمة (أقدم من N أيام)
     *
     * @param int $days
     * @return int عدد الملفات المحذوفة
     */
    public function cleanup(int $days = 30): int
    {
        $deleted  = 0;
        $cutoff   = time() - ($days * 86400);
        $pattern  = $this->logPath . '/app-*.log*';

        $files = glob($pattern);
        if ($files === false) return 0;

        foreach ($files as $file) {
            if (filemtime($file) < $cutoff) {
                if (@unlink($file)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    /**
     * الحصول على حجم كل السجلات
     */
    public function getTotalSize(): int
    {
        $files = glob($this->logPath . '/*.log*');
        if ($files === false) return 0;

        $size = 0;
        foreach ($files as $file) {
            $size += filesize($file) ?: 0;
        }
        return $size;
    }

    /**
     * تعطيل/تمكين التسجيل
     */
    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }
}
