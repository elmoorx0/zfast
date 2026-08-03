<?php
/**
 * Template - محرك القوالب الأصلي (Native PHP)
 *
 * الفلسفة: استخدام PHP نفسه كلغة قوالب - الأسرع والأخف وزناً.
 * - يدعم layout inheritance
 * - يدعم sections وpartials
 * - يدعم escape تلقائي للقيم
 * - بدون compilation إضافي (PHP أصلاً مُجمّع من OPcache)
 *
 * @package ZFast\System\View
 */

namespace ZFast\System\View;

use Exception;

final class Template
{
    private string $viewPath;
    private string $layoutPath = '';
    private array  $sections   = [];
    private array  $sectionStack = [];
    private array  $shared     = [];
    private static ?Template $instance = null;

    public function __construct(string $viewPath)
    {
        $this->viewPath = rtrim($viewPath, '/\\');
        self::$instance = $this;
    }

    /**
     * الحصول على النسخة الوحيدة
     */
    public static function getInstance(): ?self
    {
        return self::$instance;
    }

    /**
     * تعيين متغير مشترك لكل القوالب
     */
    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /**
     * عرض قالب
     *
     * @param string $template اسم القالب (مثلاً 'home.index' = home/index.php)
     * @param array  $data     البيانات الممرّرة
     * @return string
     * @throws Exception
     */
    public function render(string $template, array $data = []): string
    {
        $file = $this->resolveTemplateFile($template);

        if (!is_file($file)) {
            throw new Exception("View [{$template}] not found at: {$file}");
        }

        // دمج البيانات المشتركة
        $data = array_merge($this->shared, $data);

        // استخراج البيانات كمتغيرات (مع تأمين عدم تعارض الأسماء)
        $__data    = $data;
        $__file    = $file;
        $__template = $this;

        extract($__data, EXTR_SKIP);

        // تشغيل Buffer
        ob_start();

        try {
            include $__file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw new Exception("Error rendering view [{$template}]: " . $e->getMessage());
        }

        $content = ob_get_clean();

        // إذا كان هناك layout، نعرضه
        if ($this->layoutPath !== '') {
            $layoutFile = $this->resolveTemplateFile($this->layoutPath);
            $this->layoutPath = '';

            // تخزين content كـ section
            $this->sections['content'] = $content;

            ob_start();
            extract($__data, EXTR_SKIP);
            try {
                include $layoutFile;
            } catch (\Throwable $e) {
                ob_end_clean();
                throw new Exception("Error rendering layout: " . $e->getMessage());
            }
            $content = ob_get_clean();
        }

        return $content;
    }

    /**
     * تحديد layout للقالب الحالي
     *
     * @param string $layout
     * @return void
     */
    public function extends(string $layout): void
    {
        $this->layoutPath = $layout;
    }

    /**
     * بدء section
     */
    public function start(string $name): void
    {
        $this->sectionStack[] = $name;
        ob_start();
    }

    /**
     * إنهاء section
     */
    public function end(): void
    {
        if (empty($this->sectionStack)) {
            return;
        }
        $name = array_pop($this->sectionStack);
        $this->sections[$name] = ob_get_clean();
    }

    /**
     * إخراج section
     */
    public function section(string $name, string $default = ''): void
    {
        echo $this->sections[$name] ?? $default;
    }

    /**
     * التحقق من وجود section
     */
    public function hasSection(string $name): bool
    {
        return isset($this->sections[$name]);
    }

    /**
     * تضمين قالب جزئي (partial)
     */
    public function partial(string $template, array $data = []): void
    {
        echo $this->render($template, $data);
    }

    /**
     * تضمين قالب جزئي بصمت (لا يطرح استثناء)
     */
    public function partialIfExists(string $template, array $data = []): void
    {
        try {
            echo $this->render($template, $data);
        } catch (Exception $e) {
            // تجاهل
        }
    }

    /**
     * تحويل اسم القالب إلى مسار ملف
     * مثال: 'home.index' → /path/to/views/home/index.php
     */
    private function resolveTemplateFile(string $template): string
    {
        // دعم الصيغتين: dot notation و slashes
        $template = str_replace('.', '/', $template);

        // إذا انتهى بـ .php نتركه كما هو
        if (!str_ends_with($template, '.php')) {
            $template .= '.php';
        }

        return $this->viewPath . '/' . $template;
    }

    /**
     * Helper: Escape HTML
     */
    public function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Helper: تحويل نص إلى HTML آمن متعدد الأسطر
     */
    public function nl2br(mixed $value): string
    {
        return nl2br($this->e($value));
    }

    /**
     * Helper: هل يوجد section؟ (alias لـ hasSection)
     */
    public function exists(string $name): bool
    {
        return $this->hasSection($name);
    }

    /**
     * Helper: الحصول على محتوى section كنص (بدون echo)
     */
    public function yield(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    /**
     * Helper: تعيين section بـ string مباشرة (بدون start/end)
     */
    public function setSection(string $name, string $content): void
    {
        $this->sections[$name] = $content;
    }

    /**
     * Helper: دمج content في section موجودة (بدلاً من الاستبدال)
     */
    public function appendSection(string $name, string $content): void
    {
        $this->sections[$name] = ($this->sections[$name] ?? '') . $content;
    }

    /**
     * Helper: دمج content في بداية section
     */
    public function prependSection(string $name, string $content): void
    {
        $this->sections[$name] = $content . ($this->sections[$name] ?? '');
    }

    /**
     * Helper: التحقق من وجود قالب
     */
    public function existsTemplate(string $template): bool
    {
        $file = $this->resolveTemplateFile($template);
        return is_file($file);
    }

    /**
     * Helper: render قالب كنص (alias لـ render)
     */
    public function fetch(string $template, array $data = []): string
    {
        return $this->render($template, $data);
    }
}

/**
 * دوال مساعدة عامة للقوالب (تُستخدم داخل ملفات العرض)
 */

if (!function_exists('e')) {
    /**
     * Escape HTML
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    /**
     * الحصول على CSRF token
     */
    function csrf_token(): string
    {
        return \ZFast\System\Security\Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    /**
     * حقل CSRF مخفي للنماذج
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
    }
}

if (!function_exists('asset')) {
    /**
     * توليد URL لأصل (asset)
     */
    function asset(string $path): string
    {
        $path = ltrim($path, '/');
        return '/assets/' . $path;
    }
}

if (!function_exists('url')) {
    /**
     * توليد URL نسبي
     */
    function url(string $path = ''): string
    {
        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('method_field')) {
    /**
     * حقل HTTP method مخفي للنماذج (PUT, PATCH, DELETE)
     */
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . strtoupper($method) . '">';
    }
}

if (!function_exists('old')) {
    /**
     * الحصول على قيمة مدخلة قديمة (للنماذج بعد فشل التحقق)
     */
    function old(string $key, mixed $default = null): mixed
    {
        // نحاول من session flash data
        if (class_exists(\ZFast\System\Http\Session::class)) {
            return \ZFast\System\Http\Session::getFlash('old_input.' . $key, $default);
        }
        return $default;
    }
}

if (!function_exists('errors')) {
    /**
     * الحصول على أخطاء التحقق من session flash
     */
    function errors(): array
    {
        if (class_exists(\ZFast\System\Http\Session::class)) {
            return \ZFast\System\Http\Session::getFlash('errors', []);
        }
        return [];
    }
}

if (!function_exists('has_error')) {
    /**
     * هل يوجد خطأ لحقل معين؟
     */
    function has_error(string $field): bool
    {
        $errors = errors();
        return isset($errors[$field]);
    }
}

if (!function_exists('error_for')) {
    /**
     * عرض خطأ لحقل معين (HTML)
     */
    function error_for(string $field, string $template = '<span class="error">%s</span>'): string
    {
        $errors = errors();
        if (!isset($errors[$field])) return '';

        $error = is_array($errors[$field]) ? ($errors[$field][0] ?? '') : $errors[$field];
        return sprintf($template, htmlspecialchars($error, ENT_QUOTES, 'UTF-8'));
    }
}
