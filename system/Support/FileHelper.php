<?php
/**
 * File - Helper للعمليات على الملفات
 *
 * ميزات:
 * - exists, read, write, append, delete
 * - copy, move, rename
 * - size, extension, mimeType
 * - directory operations
 * - download helper
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class FileHelper
{
    /**
     * هل الملف موجود؟
     */
    public static function exists(string $path): bool
    {
        return is_file($path);
    }

    /**
     * قراءة ملف
     */
    public static function read(string $path): ?string
    {
        if (!is_file($path)) return null;
        $content = @file_get_contents($path);
        return $content !== false ? $content : null;
    }

    /**
     * كتابة ملف
     */
    public static function write(string $path, string $content, bool $lock = true): bool
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $flags = $lock ? FILE_APPEND | LOCK_EX : 0;
        return file_put_contents($path, $content, $flags) !== false;
    }

    /**
     * إضافة لمحتوى ملف
     */
    public static function append(string $path, string $content): bool
    {
        return self::write($path, $content, true);
    }

    /**
     * حذف ملف
     */
    public static function delete(string $path): bool
    {
        if (!is_file($path)) return false;
        return @unlink($path);
    }

    /**
     * نسخ ملف
     */
    public static function copy(string $source, $destination): bool
    {
        if (!is_file($source)) return false;
        $dir = dirname($destination);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return @copy($source, $destination);
    }

    /**
     * نقل/إعادة تسمية ملف
     */
    public static function move(string $source, string $destination): bool
    {
        if (!is_file($source)) return false;
        $dir = dirname($destination);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return @rename($source, $destination);
    }

    /**
     * حجم الملف
     */
    public static function size(string $path): int
    {
        if (!is_file($path)) return 0;
        return filesize($path) ?: 0;
    }

    /**
     * امتداد الملف
     */
    public static function extension(string $path): string
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }

    /**
     * اسم الملف بدون امتداد
     */
    public static function name(string $path): string
    {
        return pathinfo($path, PATHINFO_FILENAME);
    }

    /**
     * اسم الملف الكامل
     */
    public static function basename(string $path): string
    {
        return basename($path);
    }

    /**
     * MIME type
     */
    public static function mimeType(string $path): ?string
    {
        if (!is_file($path)) return null;

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $path);
            finfo_close($finfo);
            return $mime !== false ? $mime : null;
        }

        if (function_exists('mime_content_type')) {
            return mime_content_type($path) ?: null;
        }

        return null;
    }

    /**
     * آخر تعديل
     */
    public static function lastModified(string $path): ?int
    {
        if (!is_file($path)) return null;
        $mtime = filemtime($path);
        return $mtime !== false ? $mtime : null;
    }

    /**
     * هل الملف قابل للكتابة؟
     */
    public static function writable(string $path): bool
    {
        return is_writable($path);
    }

    /**
     * هل الملف قابل للقراءة؟
     */
    public static function readable(string $path): bool
    {
        return is_readable($path);
    }

    /**
     * تنزيل ملف للمتصفح
     */
    public static function download(string $path, ?string $name = null, array $headers = []): void
    {
        if (!is_file($path)) {
            http_response_code(404);
            echo 'File not found';
            return;
        }

        $name = $name ?: basename($path);
        $size = filesize($path);
        $mime = self::mimeType($path) ?: 'application/octet-stream';

        // Headers
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $size);
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: private, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        foreach ($headers as $key => $value) {
            header("{$key}: {$value}");
        }

        // قراءة وإرسال
        $fp = fopen($path, 'rb');
        while (!feof($fp)) {
            echo fread($fp, 8192);
            ob_flush();
            flush();
        }
        fclose($fp);
    }

    /**
     * عرض ملف inline (للصور مثلاً)
     */
    public static function inline(string $path): void
    {
        if (!is_file($path)) {
            http_response_code(404);
            return;
        }

        $mime = self::mimeType($path) ?: 'application/octet-stream';
        $size = filesize($path);

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $size);
        header('Cache-Control: public, max-age=3600');

        readfile($path);
    }

    // ============================================================
    //  Directory operations
    // ============================================================

    /**
     * إنشاء مجلد
     */
    public static function makeDir(string $path, int $permissions = 0755): bool
    {
        if (is_dir($path)) return true;
        return @mkdir($path, $permissions, true);
    }

    /**
     * حذف مجلد (مع المحتوى)
     */
    public static function removeDir(string $path): bool
    {
        if (!is_dir($path)) return false;

        $items = array_diff(scandir($path) ?: [], ['.', '..']);

        foreach ($items as $item) {
            $itemPath = $path . '/' . $item;
            if (is_dir($itemPath)) {
                self::removeDir($itemPath);
            } else {
                @unlink($itemPath);
            }
        }

        return @rmdir($path);
    }

    /**
     * نسخ مجلد (recursive)
     */
    public static function copyDir(string $source, string $destination): bool
    {
        if (!is_dir($source)) return false;

        if (!is_dir($destination)) {
            @mkdir($destination, 0755, true);
        }

        $items = array_diff(scandir($source) ?: [], ['.', '..']);

        foreach ($items as $item) {
            $srcPath = $source . '/' . $item;
            $dstPath = $destination . '/' . $item;

            if (is_dir($srcPath)) {
                self::copyDir($srcPath, $dstPath);
            } else {
                @copy($srcPath, $dstPath);
            }
        }

        return true;
    }

    /**
     * سرد الملفات في مجلد
     */
    public static function files(string $directory, bool $recursive = false): array
    {
        if (!is_dir($directory)) return [];

        if ($recursive) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
            );
        } else {
            $iterator = new \DirectoryIterator($directory);
        }

        $files = [];
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    /**
     * حجم مجلد
     */
    public static function dirSize(string $directory): int
    {
        if (!is_dir($directory)) return 0;

        $size = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $size += $file->getSize();
        }
        return $size;
    }

    /**
     * تنسيق حجم البايتات
     */
    public static function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
