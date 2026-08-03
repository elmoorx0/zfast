<?php
/**
 * Build Command - أمر البناء (Compile First)
 *
 * الفلسفة: تجميع كل ما يمكن تجميعه أثناء الـ Build، وليس أثناء كل طلب HTTP.
 *
 * العمليات:
 * 1. تجميع المسارات (Routes) → /storage/cache/routes.php
 * 2. تجميع الإعدادات (Config) → /storage/cache/config.php
 * 3. توليد ClassMap → /storage/cache/classmap.php
 * 4. نسخ القوالب إلى storage/views (اختياري)
 *
 * الاستخدام:
 *   php build.php             # تطوير → إنتاج
 *   php build.php --dev       # إنتاج → تطوير (إزالة الكاش)
 *   php build.php --status    # عرض حالة الكاش
 *
 * @package ZFast\Build
 */

// ============================================================
//  إعداد البيئة
// ============================================================

$basePath   = dirname(__FILE__);
$startTime  = microtime(true);
$memoryBefore = memory_get_usage();

// الوضع: build (افتراضي) أو dev أو status
$mode = $argv[1] ?? 'build';

echo "========================================\n";
echo "  ZFast Framework Build Tool\n";
echo "  Mode: {$mode}\n";
echo "========================================\n\n";

// ============================================================
//  Mode: STATUS - عرض حالة الكاش
// ============================================================
if ($mode === '--status' || $mode === 'status') {
    $files = [
        'Routes'    => $basePath . '/storage/cache/routes.php',
        'Config'    => $basePath . '/storage/cache/config.php',
        'ClassMap'  => $basePath . '/storage/cache/classmap.php',
    ];

    echo "Cache Status:\n";
    echo str_pad('File', 30) . str_pad('Exists', 10) . str_pad('Size', 12) . "Modified\n";
    echo str_repeat('-', 70) . "\n";

    foreach ($files as $name => $file) {
        $exists  = is_file($file) ? 'YES' : 'NO';
        $size    = is_file($file) ? formatBytes(filesize($file)) : '-';
        $modified = is_file($file) ? date('Y-m-d H:i:s', filemtime($file)) : '-';
        echo str_pad($name, 30) . str_pad($exists, 10) . str_pad($size, 12) . $modified . "\n";
    }

    // عرض تفاصيل المسارات إن وُجدت
    $routesFile = $basePath . '/storage/cache/routes.php';
    if (is_file($routesFile)) {
        $data = require $routesFile;
        if (is_array($data) && isset($data['routes'])) {
            $routeCount   = count($data['routes']);
            $namedCount   = count($data['named'] ?? []);
            $methodCount  = count($data['byMethod'] ?? []);

            echo "\nRoute Details:\n";
            echo "  Routes:    {$routeCount}\n";
            echo "  Named:     {$namedCount}\n";
            echo "  Methods:   {$methodCount}\n";

            if (!empty($data['byMethod'])) {
                echo "  Breakdown:\n";
                foreach ($data['byMethod'] as $method => $indices) {
                    echo "    {$method}: " . count($indices) . " routes\n";
                }
            }
        }
    }

    exit(0);
}

// ============================================================
//  Mode: DEV - إزالة الكاش (العودة للتطوير)
// ============================================================
if ($mode === '--dev' || $mode === 'dev') {
    echo "Removing compiled caches...\n";

    $files = [
        $basePath . '/storage/cache/routes.php',
        $basePath . '/storage/cache/config.php',
        $basePath . '/storage/cache/classmap.php',
    ];

    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
            echo "  [DELETED] " . basename($file) . "\n";
        }
    }

    echo "\n✓ Development mode active. Caches cleared.\n";
    exit(0);
}

// ============================================================
//  Mode: BUILD - تجميع للإنتاج
// ============================================================
echo "Starting production build...\n\n";

// ============================================================
//  1. تجميع المسارات (Routes Cache)
// ============================================================
echo "[1/4] Compiling routes...\n";

// تسجيل PSR-4 مؤقتاً لتحميل الفئات الأساسية
require_once $basePath . '/system/Core/ClassLoader.php';
$loader = new \ZFast\System\Core\ClassLoader($basePath);
$loader->addNamespace('ZFast\\System\\', $basePath . '/system');
$loader->addNamespace('App\\',          $basePath . '/app');
$loader->register();

// تسجيل فئات النظام المطلوبة
require_once $basePath . '/system/Core/Container.php';
require_once $basePath . '/system/Core/Application.php';
require_once $basePath . '/system/Routing/Route.php';
require_once $basePath . '/system/Routing/RouteCompiler.php';
require_once $basePath . '/system/Routing/Router.php';
require_once $basePath . '/system/Http/Request.php';
require_once $basePath . '/system/Http/Response.php';
require_once $basePath . '/system/Http/Middleware.php';
require_once $basePath . '/system/Support/Config.php';

// إنشاء Router (في وضع التطوير)
$router = new \ZFast\System\Routing\Router($basePath, false);

// تحميل ملف المسارات
$routesFile = $basePath . '/config/routes.php';
if (is_file($routesFile)) {
    $router->loadFromFile($routesFile);
}

$routes = $router->getRoutes();
$compiler = new \ZFast\System\Routing\RouteCompiler();
$routesCacheFile = $basePath . '/storage/cache/routes.php';

$count = $compiler->compile($routes, $routesCacheFile);

// إحصائيات المسارات
$namedCount   = count($router->getNamedRoutes());
$fallback     = $router->getFallbackRoute() !== null;
echo "  ✓ Compiled {$count} routes → storage/cache/routes.php\n";
echo "    - Named routes: {$namedCount}\n";
echo "    - Fallback route: " . ($fallback ? 'Yes' : 'No') . "\n";

// تحذير عن الـ closures في الإنتاج
$closureCount = 0;
foreach ($routes as $route) {
    if ($route->handler instanceof \Closure) {
        $closureCount++;
    }
}
if ($closureCount > 0) {
    echo "  ⚠ Warning: {$closureCount} route(s) use Closure handlers.\n";
    echo "    Closure handlers work in production but require re-loading the routes file (slower).\n";
    echo "    For best performance, use Controller-based handlers.\n";
}

// ============================================================
//  2. تجميع الإعدادات (Config Cache)
// ============================================================
echo "\n[2/4] Compiling configuration...\n";

$config = \ZFast\System\Support\Config::loadFromDirectory($basePath . '/config');
$configArray = $config->all();

$configCacheFile = $basePath . '/storage/cache/config.php';
$configContent  = "<?php\n";
$configContent .= "/**\n * Compiled Configuration - DO NOT EDIT\n";
$configContent .= " * Generated at: " . date('Y-m-d H:i:s') . "\n";
$configContent .= " */\n";
$configContent .= "return " . var_export($configArray, true) . ";\n";

ensureDir($configCacheFile);
file_put_contents($configCacheFile, $configContent, LOCK_EX);

echo "  ✓ Compiled " . count($configArray) . " config sections → storage/cache/config.php\n";

// ============================================================
//  3. توليد ClassMap
// ============================================================
echo "\n[3/4] Generating ClassMap...\n";

$classMap = [];

// فئات النظام
scanClasses($basePath . '/system', 'ZFast\\', $basePath, $classMap);

// فئات التطبيق
scanClasses($basePath . '/app', 'App\\', $basePath, $classMap);

$classMapFile = $basePath . '/storage/cache/classmap.php';
$classMapContent = "<?php\n";
$classMapContent .= "/**\n * ClassMap - Compiled\n";
$classMapContent .= " * Generated at: " . date('Y-m-d H:i:s') . "\n";
$classMapContent .= " * Classes: " . count($classMap) . "\n */\n";
$classMapContent .= "return " . var_export($classMap, true) . ";\n";

file_put_contents($classMapFile, $classMapContent, LOCK_EX);

echo "  ✓ Mapped " . count($classMap) . " classes → storage/cache/classmap.php\n";

// ============================================================
//  4. التحقق من الـ assets والملفات الحساسة
// ============================================================
echo "\n[4/4] Verifying structure...\n";

// التأكد من وجود مجلدات أساسية
$requiredDirs = [
    $basePath . '/storage/cache',
    $basePath . '/storage/logs',
    $basePath . '/storage/framework',
    $basePath . '/storage/sessions',
];

foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
        echo "  [CREATED] " . str_replace($basePath, '', $dir) . "\n";
    }
}

// إنشاء ملف .gitignore في storage/logs
$gitignore = $basePath . '/storage/logs/.gitignore';
if (!is_file($gitignore)) {
    file_put_contents($gitignore, "*.log\n!.gitignore\n");
}

// التحقق من ملف .env
$envFile = $basePath . '/.env';
if (!is_file($envFile)) {
    $envExample = $basePath . '/.env.example';
    if (is_file($envExample)) {
        echo "  [WARNING] .env file not found. Copy .env.example to .env\n";
    } else {
        echo "  [WARNING] .env file not found.\n";
    }
}

echo "  ✓ Structure verified\n";

// ============================================================
//  تقرير الإحصائيات
// ============================================================
$endTime = microtime(true);
$memoryAfter = memory_get_usage();

echo "\n========================================\n";
echo "  BUILD COMPLETE\n";
echo "========================================\n";
echo "Time:    " . round(($endTime - $startTime) * 1000, 2) . " ms\n";
echo "Memory:  " . formatBytes($memoryAfter - $memoryBefore) . "\n";
echo "Routes:  {$count}\n";
echo "Classes: " . count($classMap) . "\n";
echo "Config:  " . count($configArray) . " sections\n";
echo "\nNext steps:\n";
echo "  1. Upload to your hosting (InfinityFree)\n";
echo "  2. Point domain to /public/\n";
echo "  3. Set APP_ENV=production in .htaccess or environment\n";
echo "========================================\n";

// ============================================================
//  الدوال المساعدة
// ============================================================

/**
 * مسح الفئات داخل مجلد وإنشاء ClassMap
 *
 * المنطق:
 * - ملف system/Core/Application.php → ZFast\System\Core\Application
 * - ملف app/Modules/Home/Controllers/HomeController.php → App\Modules\Home\Controllers\HomeController
 */
function scanClasses(string $directory, string $namespacePrefix, string $basePath, array &$classMap): void
{
    if (!is_dir($directory)) return;

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php') continue;

        $path = $file->getRealPath();
        if ($path === false) continue;

        // المسار النسبي من basePath
        $relativePath = str_replace($basePath . '/', '', $path);
        $relativePath = str_replace('\\', '/', $relativePath);

        // تحويل إلى namespace حسب نوع المجلد
        if (strpos($relativePath, 'system/') === 0) {
            // system/Core/Application.php → ZFast\System\Core\Application
            $classPath = 'ZFast\\System\\' . str_replace('/', '\\', substr($relativePath, 7, -4));
        } elseif (strpos($relativePath, 'app/') === 0) {
            // app/Modules/Home/Controllers/X.php → App\Modules\Home\Controllers\X
            $classPath = 'App\\' . str_replace('/', '\\', substr($relativePath, 4, -4));
        } else {
            // fallback - لا نضيفه
            continue;
        }

        $classMap[$classPath] = $relativePath;
    }
}

/**
 * التأكد من وجود المجلد
 */
function ensureDir(string $file): void
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

/**
 * تنسيق حجم البايتات
 */
function formatBytes(int $bytes, int $precision = 2): string
{
    if ($bytes <= 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB'];
    $pow   = floor(log($bytes, 1024));
    $pow   = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}
