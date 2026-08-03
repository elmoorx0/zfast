<?php
/**
 * ViewComposer - مشاركة البيانات بين القوالب
 *
 * يسمح بحقن متغيرات تلقائياً في القوالب دون تمريرها يدوياً.
 *
 * @package ZFast\System\View
 */

namespace ZFast\System\View;

final class ViewComposer
{
    /**
     * المتغيرات المشتركة لكل القوالب
     * @var array<string, callable>
     */
    private array $shared = [];

    /**
     * الـ composers المسجّلون
     * @var array<string, array<callable>>
     */
    private array $composers = [];

    /**
     * الـ creators المسجّلون
     * @var array<string, array<callable>>
     */
    private array $creators = [];

    private static ?ViewComposer $instance = null;

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * مشاركة متغير لكل القوالب
     *
     * @param string|array $key
     * @param mixed $value
     * @return void
     */
    public function share(string|array $key, mixed $value = null): void
    {
        if (is_array($key)) {
            foreach ($key as $k => $v) {
                $this->shared[$k] = $v;
            }
        } else {
            $this->shared[$key] = $value;
        }
    }

    /**
     * الحصول على المتغيرات المشتركة
     */
    public function getShared(): array
    {
        $data = [];
        foreach ($this->shared as $key => $value) {
            $data[$key] = is_callable($value) && !is_string($value) ? $value() : $value;
        }
        return $data;
    }

    /**
     * تسجيل composer
     *
     * @param string|array $views  أسماء القوالب أو ['*'] للكل
     * @param callable $callback
     * @return void
     */
    public function composer(string|array $views, callable $callback): void
    {
        $views = (array)$views;

        foreach ($views as $view) {
            if (!isset($this->composers[$view])) {
                $this->composers[$view] = [];
            }
            $this->composers[$view][] = $callback;
        }
    }

    /**
     * تسجيل creator
     */
    public function creator(string|array $views, callable $callback): void
    {
        $views = (array)$views;

        foreach ($views as $view) {
            if (!isset($this->creators[$view])) {
                $this->creators[$view] = [];
            }
            $this->creators[$view][] = $callback;
        }
    }

    /**
     * تنفيذ الـ composers لقالب معين
     *
     * @param string $view
     * @param array $data
     * @return array  البيانات بعد إضافة الـ composers
     */
    public function call(string $view, array $data): array
    {
        // إضافة المتغيرات المشتركة
        $data = array_merge($this->getShared(), $data);

        // تنفيذ composers wildcard (*)
        foreach ($this->composers['*'] ?? [] as $callback) {
            $result = $callback($data);
            if (is_array($result)) {
                $data = array_merge($data, $result);
            }
        }

        // تنفيذ composers الخاصة بالقالب
        foreach ($this->composers[$view] ?? [] as $callback) {
            $result = $callback($data);
            if (is_array($result)) {
                $data = array_merge($data, $result);
            }
        }

        // تنفيذ creators
        foreach ($this->creators['*'] ?? [] as $callback) {
            $result = $callback($data);
            if (is_array($result)) {
                $data = array_merge($data, $result);
            }
        }

        foreach ($this->creators[$view] ?? [] as $callback) {
            $result = $callback($data);
            if (is_array($result)) {
                $data = array_merge($data, $result);
            }
        }

        return $data;
    }

    /**
     * مسح كل الـ composers
     */
    public function flush(): void
    {
        $this->shared    = [];
        $this->composers = [];
        $this->creators  = [];
    }
}

/**
 * Helper functions
 */
if (!function_exists('view_composer')) {
    function view_composer(string|array $views, callable $callback): void
    {
        ViewComposer::getInstance()->composer($views, $callback);
    }
}

if (!function_exists('view_share')) {
    function view_share(string|array $key, mixed $value = null): void
    {
        ViewComposer::getInstance()->share($key, $value);
    }
}
