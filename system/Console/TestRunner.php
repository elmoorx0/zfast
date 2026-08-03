<?php
/**
 * TestRunner - مُشغّل اختبارات خفيف (بدون Composer/PHPUnit)
 *
 * ميزات:
 * - تشغيل اختبارات من مجلد tests/
 * - assertions بسيطة (assertTrue, assertEquals, etc.)
 * - تقرير ملوّن
 * - قياس الزمن
 *
 * الاستخدام:
 *   php zfast test
 *   php zfast test Unit/StrTest
 *
 * @package ZFast\System\Console
 */

namespace ZFast\System\Console;

final class TestRunner
{
    private string $testsPath;
    private int $passed = 0;
    private int $failed = 0;
    private int $skipped = 0;
    private array $failures = [];

    public function __construct(string $basePath)
    {
        $this->testsPath = $basePath . '/tests';
    }

    /**
     * تشغيل الاختبارات
     *
     * @param string|null $filter  تصفية بالاسم
     * @return int  exit code (0 = نجاح)
     */
    public function run(?string $filter = null): int
    {
        if (!is_dir($this->testsPath)) {
            echo "No tests directory found.\n";
            return 0;
        }

        echo "\n";
        echo "========================================\n";
        echo "  ZFast Test Runner\n";
        echo "========================================\n\n";

        $startTime = microtime(true);

        // جمع كل ملفات الاختبار
        $testFiles = [];
        $this->collectTests($this->testsPath, $testFiles);

        if (empty($testFiles)) {
            echo "No test files found in {$this->testsPath}\n";
            return 0;
        }

        foreach ($testFiles as $file) {
            $this->runTestFile($file, $filter);
        }

        $elapsed = round((microtime(true) - $startTime) * 1000, 2);

        // التقرير النهائي
        echo "\n========================================\n";
        echo "  Results\n";
        echo "========================================\n";

        $total = $this->passed + $this->failed + $this->skipped;
        echo "  Total:    {$total}\n";
        echo "  \033[32mPassed:   {$this->passed}\033[0m\n";

        if ($this->failed > 0) {
            echo "  \033[31mFailed:   {$this->failed}\033[0m\n";
        } else {
            echo "  Failed:   {$this->failed}\n";
        }

        if ($this->skipped > 0) {
            echo "  \033[33mSkipped:  {$this->skipped}\033[0m\n";
        }

        echo "  Time:     {$elapsed} ms\n";

        if (!empty($this->failures)) {
            echo "\n========================================\n";
            echo "  Failures\n";
            echo "========================================\n";
            foreach ($this->failures as $failure) {
                echo "\n  \033[31m✗ {$failure['test']}\033[0m\n";
                echo "    {$failure['message']}\n";
            }
        }

        echo "\n";

        return $this->failed > 0 ? 1 : 0;
    }

    /**
     * جمع ملفات الاختبار
     */
    private function collectTests(string $dir, array &$files): void
    {
        $items = glob($dir . '/*');
        if ($items === false) return;

        foreach ($items as $item) {
            if (is_dir($item)) {
                $this->collectTests($item, $files);
            } elseif (str_ends_with($item, 'Test.php')) {
                $files[] = $item;
            }
        }
    }

    /**
     * تشغيل ملف اختبار
     */
    private function runTestFile(string $file, ?string $filter): void
    {
        $relativePath = str_replace($this->testsPath . '/', '', $file);
        echo "  \033[36m{$relativePath}\033[0m\n";

        // تحميل ملف الاختبار
        require_once $file;

        // استخراج اسم الفئة من اسم الملف
        $className = basename($file, '.php');

        if (!class_exists($className)) {
            echo "    \033[33m⚠ Class {$className} not found\033[0m\n";
            return;
        }

        // إنشاء instance
        $test = new $className();

        // الحصول على كل methods التي تبدأ بـ test
        $methods = get_class_methods($className);
        $testMethods = array_filter($methods ?: [], fn($m) => str_starts_with($m, 'test'));

        foreach ($testMethods as $method) {
            // تطبيق الفلتر
            if ($filter && !str_contains(strtolower($method), strtolower($filter))) {
                continue;
            }

            $this->runTestMethod($test, $method, $className);
        }

        echo "\n";
    }

    /**
     * تنفيذ method اختبار
     */
    private function runTestMethod(object $test, string $method, string $className): void
    {
        try {
            // إعادة تعيين assertions
            TestCase::reset();

            $startTime = microtime(true);

            // تنفيذ setUp إن وُجد
            if (method_exists($test, 'setUp')) {
                $test->setUp();
            }

            // تنفيذ الاختبار
            $test->$method();

            // تنفيذ tearDown إن وُجد
            if (method_exists($test, 'tearDown')) {
                $test->tearDown();
            }

            $elapsed = round((microtime(true) - $startTime) * 1000, 2);

            $this->passed++;
            echo "    \033[32m✓\033[0m {$method} ({$elapsed}ms)\n";

        } catch (\Throwable $e) {
            $this->failed++;
            $this->failures[] = [
                'test'    => "{$className}::{$method}",
                'message' => $e->getMessage(),
            ];
            echo "    \033[31m✗\033[0m {$method}\n";
            echo "      \033[31m{$e->getMessage()}\033[0m\n";
        }
    }
}

/**
 * TestCase - الفئة الأساسية للاختبارات
 */
class TestCase
{
    private static array $assertions = [];

    public static function reset(): void
    {
        self::$assertions = [];
    }

    /**
     * تأكيد أن القيمة true
     */
    public function assertTrue(mixed $condition, string $message = ''): void
    {
        if ($condition !== true) {
            throw new \AssertionError($message ?: "Expected true, got " . gettype($condition));
        }
    }

    /**
     * تأكيد أن القيمة false
     */
    public function assertFalse(mixed $condition, string $message = ''): void
    {
        if ($condition !== false) {
            throw new \AssertionError($message ?: "Expected false, got " . gettype($condition));
        }
    }

    /**
     * تأكيد المساواة
     */
    public function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $exp = var_export($expected, true);
            $act = var_export($actual, true);
            throw new \AssertionError($message ?: "Expected {$exp}, got {$act}");
        }
    }

    /**
     * تأكيد عدم المساواة
     */
    public function assertNotEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected === $actual) {
            throw new \AssertionError($message ?: "Values should not be equal");
        }
    }

    /**
     * تأكيد وجود قيمة في array
     */
    public function assertContains(mixed $needle, array $haystack, string $message = ''): void
    {
        if (!in_array($needle, $haystack, true)) {
            throw new \AssertionError($message ?: "Value not found in array");
        }
    }

    /**
     * تأكيد وجود مفتاح في array
     */
    public function assertArrayHasKey(string $key, array $array, string $message = ''): void
    {
        if (!array_key_exists($key, $array)) {
            throw new \AssertionError($message ?: "Key '{$key}' not found in array");
        }
    }

    /**
     * تأكيد أن القيمة null
     */
    public function assertNull(mixed $value, string $message = ''): void
    {
        if ($value !== null) {
            throw new \AssertionError($message ?: "Expected null, got " . gettype($value));
        }
    }

    /**
     * تأكيد أن القيمة ليست null
     */
    public function assertNotNull(mixed $value, string $message = ''): void
    {
        if ($value === null) {
            throw new \AssertionError($message ?: "Expected non-null value");
        }
    }

    /**
     * تأكيد أن string يحتوي على substring
     */
    public function assertStringContains(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new \AssertionError($message ?: "String does not contain '{$needle}'");
        }
    }

    /**
     * تأكيد أن string يبدأ بـ
     */
    public function assertStringStartsWith(string $prefix, string $string, string $message = ''): void
    {
        if (!str_starts_with($string, $prefix)) {
            throw new \AssertionError($message ?: "String does not start with '{$prefix}'");
        }
    }

    /**
     * تأكيد عدد عناصر array
     */
    public functionassertCount(int $expected, array $array, string $message = ''): void
    {
        $actual = count($array);
        if ($actual !== $expected) {
            throw new \AssertionError($message ?: "Expected {$expected} items, got {$actual}");
        }
    }

    /**
     * تأكيد أن قيمة أكبر من
     */
    public function assertGreaterThan(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($actual <= $expected) {
            throw new \AssertionError($message ?: "Expected {$actual} > {$expected}");
        }
    }

    /**
     * تخطي الاختبار
     */
    public function markTestSkipped(string $message = ''): void
    {
        throw new \RuntimeException("SKIPPED: {$message}");
    }

    /**
     * methods قبل وبعد كل اختبار (يمكن override)
     */
    protected function setUp(): void {}
    protected function tearDown(): void {}
}
