<?php
/**
 * Config - إدارة الإعدادات مع دعم الكاش المُجمّع
 *
 * في الإنتاج: يُحمّل ملف واحد مُجمّع (compiled) - لا file scans.
 * في التطوير: يحمّل كل ملفات config/ على حدة.
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class Config
{
    private array $items = [];

    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    /**
     * تحميل الإعدادات من مجلد (وضع التطوير)
     *
     * @param string $directory
     * @return self
     */
    public static function loadFromDirectory(string $directory): self
    {
        $config = new self();
        $dir    = rtrim($directory, '/\\');

        if (!is_dir($dir)) {
            return $config;
        }

        $files = glob($dir . '/*.php');
        if ($files === false) return $config;

        foreach ($files as $file) {
            $key = basename($file, '.php');
            // تجاهل ملف routes.php (يُعالج منفصلاً)
            if ($key === 'routes') continue;

            $items = require $file;
            if (is_array($items)) {
                $config->items[$key] = $items;
            }
        }

        return $config;
    }

    /**
     * الحصول على قيمة بإستخدام dot notation
     *
     * @param string $key     مثال: 'app.name' أو 'database.connections.mysql.host'
     * @param mixed  $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $value = $this->items;

        foreach ($keys as $k) {
            if (!is_array($value) || !array_key_exists($k, $value)) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * تعيين قيمة
     */
    public function set(string $key, mixed $value): void
    {
        $keys = explode('.', $key);
        $current = &$this->items;

        foreach ($keys as $i => $k) {
            if ($i === count($keys) - 1) {
                $current[$k] = $value;
            } else {
                if (!isset($current[$k]) || !is_array($current[$k])) {
                    $current[$k] = [];
                }
                $current = &$current[$k];
            }
        }
    }

    /**
     * التحقق من وجود مفتاح
     */
    public function has(string $key): bool
    {
        $keys = explode('.', $key);
        $value = $this->items;

        foreach ($keys as $k) {
            if (!is_array($value) || !array_key_exists($k, $value)) {
                return false;
            }
            $value = $value[$k];
        }

        return true;
    }

    /**
     * الحصول على كل الإعدادات
     */
    public function all(): array
    {
        return $this->items;
    }
}
