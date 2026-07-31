<?php
/**
 * AssetManager - إدارة الأصول (CSS/JS) مع cache busting
 *
 * ميزات:
 * - توليد URLs للأصول مع version hash
 * - تجميع عدة ملفات في ملف واحد (concatenation)
 * - دعم manifest (للأصول المبنية)
 * - Cache busting عبر query string
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class AssetManager
{
    private string $assetsPath;
    private string $publicPath;
    private ?array $manifest = null;
    private array $bundles = [];

    public function __construct(?string $basePath = null)
    {
        $basePath = $basePath ?: (defined('ZFAST_BASE_PATH') ? ZFAST_BASE_PATH : dirname(__DIR__, 3));
        $this->assetsPath = $basePath . '/public/assets';
        $this->publicPath = $basePath . '/public';

        // تحميل manifest إن وُجد
        $manifestFile = $this->publicPath . '/manifest.json';
        if (is_file($manifestFile)) {
            $this->manifest = json_decode(file_get_contents($manifestFile), true) ?: [];
        }
    }

    /**
     * الحصول على URL لأصل مع cache busting
     *
     * @param string $path  مثل 'css/style.css' أو 'js/app.js'
     * @return string
     */
    public function url(string $path): string
    {
        $path = ltrim($path, '/');

        // استخدام manifest إن وُجد (للأصول المبنية)
        if ($this->manifest && isset($this->manifest[$path])) {
            return '/assets/' . ltrim($this->manifest[$path], '/');
        }

        $fullPath = $this->assetsPath . '/' . $path;

        // إضافة version hash كـ query string
        if (is_file($fullPath)) {
            $version = filemtime($fullPath) ?: '1';
            return '/assets/' . $path . '?v=' . $version;
        }

        return '/assets/' . $path;
    }

    /**
     * توليد <link> tag لـ CSS
     */
    public function css(string $path, array $attrs = []): string
    {
        $url = $this->url($path);
        $attrsHtml = '';
        foreach ($attrs as $key => $value) {
            $attrsHtml .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
        }
        return '<link rel="stylesheet" href="' . $url . '"' . $attrsHtml . '>';
    }

    /**
     * توليد <script> tag لـ JS
     */
    public function js(string $path, array $attrs = []): string
    {
        $url = $this->url($path);
        $attrsHtml = '';
        foreach ($attrs as $key => $value) {
            $attrsHtml .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
        }
        return '<script src="' . $url . '"' . $attrsHtml . '></script>';
    }

    /**
     * توليد <img> tag
     */
    public function image(string $path, array $attrs = []): string
    {
        $url = $this->url($path);
        $attrsHtml = '';
        foreach ($attrs as $key => $value) {
            $attrsHtml .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
        }
        return '<img src="' . $url . '"' . $attrsHtml . '>';
    }

    /**
     * تعريف bundle (مجموعة ملفات)
     *
     * @param string $name
     * @param array $files  ['css/file1.css', 'css/file2.css']
     */
    public function defineBundle(string $name, array $files): self
    {
        $this->bundles[$name] = $files;
        return $this;
    }

    /**
     * عرض bundle كـ HTML tags
     *
     * @param string $name
     * @return string
     */
    public function bundle(string $name): string
    {
        if (!isset($this->bundles[$name])) {
            return '';
        }

        $html = '';
        foreach ($this->bundles[$name] as $file) {
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            if ($ext === 'css') {
                $html .= $this->css($file) . "\n";
            } elseif ($ext === 'js') {
                $html .= $this->js($file) . "\n";
            }
        }
        return $html;
    }

    /**
     * تجميع ملفات في ملف واحد
     *
     * @param array $files
     * @param string $outputFile
     * @return bool
     */
    public function concat(array $files, string $outputFile): bool
    {
        $output = '';
        foreach ($files as $file) {
            $fullPath = $this->assetsPath . '/' . ltrim($file, '/');
            if (is_file($fullPath)) {
                $content = file_get_contents($fullPath);
                if ($content !== false) {
                    $output .= "/* {$file} */\n" . $content . "\n\n";
                }
            }
        }

        $outputFull = $this->assetsPath . '/' . ltrim($outputFile, '/');
        $dir = dirname($outputFull);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return file_put_contents($outputFull, $output, LOCK_EX) !== false;
    }

    /**
     * توليد manifest.json للأصول المبنية
     *
     * @param string $buildDir  مجلد الإصدار (مثل 'build/v1')
     * @return bool
     */
    public function generateManifest(string $buildDir = 'build'): bool
    {
        $manifest = [];
        $buildPath = $this->assetsPath . '/' . $buildDir;

        if (!is_dir($buildPath)) {
            return false;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($buildPath, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) continue;
            $ext = $file->getExtension();
            if (!in_array($ext, ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'woff', 'woff2'])) {
                continue;
            }

            $relativePath = str_replace($this->assetsPath . '/', '', $file->getRealPath());
            $originalName = str_replace($buildDir . '/', '', $relativePath);

            // إضافة hash للمحتوى
            $hash = substr(md5_file($file->getRealPath()), 0, 8);
            $pathInfo = pathinfo($relativePath);
            $hashedName = $pathInfo['filename'] . '.' . $hash . '.' . $pathInfo['extension'];

            $manifest[$originalName] = $buildDir . '/' . $hashedName;
        }

        $manifestFile = $this->publicPath . '/manifest.json';
        return file_put_contents($manifestFile, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
    }
}

/**
 * Helpers
 */
if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return (new AssetManager())->url($path);
    }
}

if (!function_exists('css')) {
    function css(string $path, array $attrs = []): string
    {
        return (new AssetManager())->css($path, $attrs);
    }
}

if (!function_exists('js')) {
    function js(string $path, array $attrs = []): string
    {
        return (new AssetManager())->js($path, $attrs);
    }
}
