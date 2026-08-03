<?php
/**
 * FileCache - نظام كاش ملفات خفيف (لا يعتمد على Redis)
 *
 * مُحسّن:
 * - يستخدم serialize (أسرع من JSON للبيانات الكبيرة)
 * - يدعم TTL و tags
 * - يكتب atomically مع LOCK_EX لتفادي التعارض
 * - لا يستخدم flock في القراءة (الـ kernel يكفي)
 *
 * @package ZFast\System\Cache
 */

namespace ZFast\System\Cache;

final class FileCache
{
    private string $cachePath;
    private int    $defaultTtl;

    public function __construct(string $cachePath, int $defaultTtl = 3600)
    {
        $this->cachePath = rtrim($cachePath, '/\\');
        $this->defaultTtl = $defaultTtl;

        if (!is_dir($this->cachePath)) {
            @mkdir($this->cachePath, 0755, true);
        }
    }

    /**
     * قراءة قيمة من الكاش
     *
     * @param string     $key
     * @param mixed|null $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->fileForKey($key);

        if (!is_file($file)) {
            return $default;
        }

        // قراءة سريعة - بدون flock
        $content = @file_get_contents($file);
        if ($content === false) {
            return $default;
        }

        $data = @unserialize($content);
        if ($data === false || !isset($data['expires_at'], $data['value'])) {
            // ملف تالف - احذفه
            @unlink($file);
            return $default;
        }

        // التحقق من الانتهاء
        if ($data['expires_at'] > 0 && $data['expires_at'] < time()) {
            @unlink($file);
            return $default;
        }

        return $data['value'];
    }

    /**
     * هل المفتاح موجود؟
     */
    public function has(string $key): bool
    {
        return $this->get($key, $this) !== $this;
    }

    /**
     * كتابة قيمة في الكاش
     *
     * @param string $key
     * @param mixed  $value
     * @param int|null $ttl  بالثواني، null = افتراضي، 0 = لا ينتهي
     * @return bool
     */
    public function put(string $key, mixed $value, ?int $ttl = null): bool
    {
        $file = $this->fileForKey($key);

        $ttl = $ttl ?? $this->defaultTtl;

        $data = [
            'value'      => $value,
            'expires_at' => $ttl > 0 ? time() + $ttl : 0,
            'created_at' => time(),
        ];

        $content = serialize($data);

        // كتابة atomically إلى ملف مؤقت ثم rename
        $temp = $file . '.' . substr(md5(uniqid('', true)), 0, 8) . '.tmp';

        $written = @file_put_contents($temp, $content, LOCK_EX);
        if ($written === false) {
            @unlink($temp);
            return false;
        }

        // rename atomic على نفس الـ filesystem
        if (!@rename($temp, $file)) {
            @unlink($temp);
            return false;
        }

        return true;
    }

    /**
     * زيادة قيمة عددية في الكاش
     */
    public function increment(string $key, int $by = 1, ?int $ttl = null): int
    {
        $current = (int)$this->get($key, 0);
        $new     = $current + $by;
        $this->put($key, $new, $ttl);
        return $new;
    }

    /**
     * حذف مفتاح من الكاش
     */
    public function forget(string $key): bool
    {
        $file = $this->fileForKey($key);
        if (is_file($file)) {
            return @unlink($file);
        }
        return true;
    }

    /**
     * remember - جلب من الكاش أو تنفيذ closure وتخزينه
     *
     * @param string   $key
     * @param callable $callback
     * @param int|null $ttl
     * @return mixed
     */
    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        $value = $this->get($key);
        if ($value !== null) {
            return $value;
        }

        $value = $callback();
        $this->put($key, $value, $ttl);
        return $value;
    }

    /**
     * تفريغ الكاش بالكامل
     */
    public function flush(): void
    {
        $files = glob($this->cachePath . '/*.cache');
        if ($files === false) return;

        foreach ($files as $file) {
            @unlink($file);
        }
    }

    /**
     * تفريغ العناصر المنتهية فقط (لتنظيف دوري)
     */
    public function gc(): int
    {
        $files = glob($this->cachePath . '/*.cache');
        if ($files === false) return 0;

        $deleted = 0;
        $now     = time();

        foreach ($files as $file) {
            $content = @file_get_contents($file);
            if ($content === false) continue;

            $data = @unserialize($content);
            if ($data === false) {
                @unlink($file);
                $deleted++;
                continue;
            }

            if (isset($data['expires_at']) && $data['expires_at'] > 0 && $data['expires_at'] < $now) {
                @unlink($file);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * الحصول على حجم الكاش بالبايت
     */
    public function size(): int
    {
        $files = glob($this->cachePath . '/*.cache');
        if ($files === false) return 0;

        $size = 0;
        foreach ($files as $file) {
            $size += filesize($file) ?: 0;
        }
        return $size;
    }

    /**
     * تحويل مفتاح إلى مسار ملف آمن
     */
    private function fileForKey(string $key): string
    {
        // تنظيف المفتاح: الأحرف غير الآمنة → _
        $safe = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $key);

        // تجنب الأسماء الطويلة جداً بـ hash
        if (strlen($safe) > 200) {
            $safe = md5($key);
        }

        return $this->cachePath . '/' . $safe . '.cache';
    }
}
