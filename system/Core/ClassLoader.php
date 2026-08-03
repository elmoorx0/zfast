<?php
/**
 * ClassLoader - محمّل الفئات PSR-4 مع دعم ClassMap
 *
 * الفلسفة: في بيئة الإنتاج نستخدم ClassMap المُجمّع مسبقاً (Compiled) لتفادي
 * عمليات filesystem lookup. في بيئة التطوير نستخدم PSR-4 التقليدي.
 *
 * @package ZFast\System\Core
 */

namespace ZFast\System\Core;

final class ClassLoader
{
    /**
     * المسار الأساسي للمشروع
     */
    private string $basePath;

    /**
     * ClassMap المُجمّع (إن وُجد)
     * @var array<string, string>|null
     */
    private ?array $classMap = null;

    /**
     * Prefixes لـ PSR-4 (تُستخدم فقط في وضع التطوير)
     * @var array<string, array<string>>
     */
    private array $prefixes = [];

    /**
     * هل نحن في وضع الإنتاج (ClassMap مفعّل)؟
     */
    private bool $compiled = false;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');

        // تحميل ClassMap المُجمّع إن وُجد (Compile First)
        $classmapFile = $this->basePath . '/storage/cache/classmap.php';

        if (is_file($classmapFile)) {
            $this->classMap = require $classmapFile;
            $this->compiled = true;
        }
    }

    /**
     * تسجيل prefix لـ PSR-4 (يُستخدم في وضع التطوير فقط)
     *
     * @param string $prefix
     * @param string $baseDir
     * @return void
     */
    public function addNamespace(string $prefix, string $baseDir): void
    {
        if ($this->compiled) {
            return; // في وضع الإنتاج لا نحتاج PSR-4
        }

        $prefix = trim($prefix, '\\') . '\\';
        $baseDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;

        $this->prefixes[$prefix][] = $baseDir;
    }

    /**
     * تسجيل الـ autoloader
     */
    public function register(): void
    {
        spl_autoload_register([$this, 'loadClass']);
    }

    /**
     * تحميل فئة حسب اسمها
     *
     * @param string $class
     * @return bool
     */
    public function loadClass(string $class): bool
    {
        // 1. في وضع الإنتاج: ابحث في ClassMap مباشرة (O(1) lookup)
        if ($this->classMap !== null && isset($this->classMap[$class])) {
            $file = $this->basePath . '/' . $this->classMap[$class];
            if (is_file($file)) {
                require_once $file;
                return true;
            }
            // إذا لم يوجد الملف، الكاش قديم - نسقط إلى PSR-4
        }

        // 2. في وضع التطوير: ابحث باستخدام PSR-4
        return $this->loadUsingPsr4($class);
    }

    /**
     * تحميل فئة باستخدام PSR-4 (وضع التطوير)
     *
     * المنطق مع prefix 'ZFast\\System\\' و dir '/path/system/':
     * - الفئة ZFast\System\Http\Request
     * - الجزء بعد prefix: Http\Request
     * - المسار: /path/system/Http/Request.php ✓
     */
    private function loadUsingPsr4(string $class): bool
    {
        foreach ($this->prefixes as $prefix => $dirs) {
            if (strpos($class, $prefix) !== 0) {
                continue;
            }

            $relative = substr($class, strlen($prefix));
            $relativePath = strtr($relative, '\\', DIRECTORY_SEPARATOR) . '.php';

            foreach ($dirs as $dir) {
                $file = $dir . $relativePath;
                if (is_file($file)) {
                    require_once $file;
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * هل نحن في وضع الإنتاج (ClassMap)؟
     */
    public function isCompiled(): bool
    {
        return $this->compiled;
    }

    /**
     * الحصول على ClassMap الحالي
     */
    public function getClassMap(): ?array
    {
        return $this->classMap;
    }
}
