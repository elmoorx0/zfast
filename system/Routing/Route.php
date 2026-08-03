<?php
/**
 * Route - تعريف مسار واحد
 *
 * يمثل مساراً واحداً في نظام التوجيه. يحتوي على:
 * - methods:    طرق HTTP المدعومة (GET, POST, ...)
 * - uri:        نمط URI مع parameters
 * - handler:    المعالج (Closure أو [Controller::class, 'method'])
 * - name:       اسم المسار (للتوليد)
 * - middleware: قائمة الوسطاء
 * - defaults:   قيم افتراضية للـ parameters
 * - where:      قيود regex إضافية على الـ parameters
 * - domain:     نطاق اختياري للمسار (للـ subdomain routing)
 * - schemes:    schemes مدعومة (http/https)
 *
 * @package ZFast\System\Routing
 */

namespace ZFast\System\Routing;

final class Route
{
    /**
     * طرق HTTP المدعومة لهذا المسار
     * @var array<int, string>
     */
    public array $methods;

    /**
     * نمط URI (مع parameters)
     */
    public string $uri;

    /**
     * المعالج: Closure أو [ControllerClass, 'method']
     * @var callable|array{0:class-string, 1:string}|callable
     */
    public mixed $handler;

    /**
     * اسم المسار (للتوليد)
     */
    public string $name = '';

    /**
     * قائمة الوسطاء
     * @var array<int, class-string|callable>
     */
    public array $middleware = [];

    /**
     * قيم افتراضية للـ parameters
     * @var array<string, mixed>
     */
    public array $defaults = [];

    /**
     * قيود regex إضافية على الـ parameters
     * @var array<string, string>
     */
    public array $wheres = [];

    /**
     * النطاق المطلوب (إن وُجد) - لدعم domain routing
     * @var string|null
     */
    public ?string $domain = null;

    /**
     * Schemes المسموح بها (http, https) - null يعني أي
     * @var array<int, string>|null
     */
    public ?array $schemes = null;

    /**
     * هل هذا مسار redirect؟
     */
    public bool $isRedirect = false;

    /**
     * وجهة redirect (إن كان redirect route)
     */
    public ?string $redirectTarget = null;

    /**
     * كود حالة redirect (301, 302, 307, 308)
     */
    public int $redirectStatus = 302;

    /**
     * هل هذا مسار fallback (يُطابَق فقط عند فشل كل المسارات)؟
     */
    public bool $isFallback = false;

    /**
     * المُنشئ
     *
     * @param string|array<int, string> $methods
     * @param string                    $uri
     * @param callable|array{0:class-string, 1:string} $handler
     */
    public function __construct(string|array $methods, string $uri, mixed $handler)
    {
        $this->methods = array_map('strtoupper', (array)$methods);
        $this->uri     = $uri;
        $this->handler = $handler;
    }

    /**
     * تعيين اسم المسار
     */
    public function name(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    /**
     * إضافة middleware(s)
     *
     * @param string|array<int, string>|callable $middleware
     */
    public function middleware(string|array|callable $middleware): self
    {
        $middleware = (array)$middleware;
        $this->middleware = array_merge($this->middleware, $middleware);
        return $this;
    }

    /**
     * تعيين قيم افتراضية للـ parameters (يدعم merge)
     */
    public function defaults(array $defaults): self
    {
        $this->defaults = array_merge($this->defaults, $defaults);
        return $this;
    }

    /**
     * تعيين قيد regex على parameter
     * مثال: ->where('id', '[0-9]+')
     *
     * @param string|array<string, string> $name
     * @param string|null $pattern
     */
    public function where(string|array $name, ?string $pattern = null): self
    {
        if (is_array($name)) {
            $this->wheres = array_merge($this->wheres, $name);
        } else {
            $this->wheres[$name] = $pattern;
        }
        return $this;
    }

    /**
     * تعيين النطاق المطلوب للمسار
     */
    public function domain(string $domain): self
    {
        $this->domain = $domain;
        return $this;
    }

    /**
     * تقييد المسار بـ scheme معين
     */
    public function scheme(string $scheme): self
    {
        $this->schemes = [strtolower($scheme)];
        return $this;
    }

    /**
     * إجبار HTTPS لهذا المسار
     */
    public function secure(): self
    {
        return $this->scheme('https');
    }

    /**
     * تحويل المسار إلى redirect route
     */
    public function redirectTo(string $target, int $status = 302): self
    {
        $this->isRedirect      = true;
        $this->redirectTarget  = $target;
        $this->redirectStatus  = $status;
        return $this;
    }

    /**
     * تعليم المسار كـ fallback (يُطابَق فقط عند فشل كل المسارات الأخرى)
     */
    public function fallback(): self
    {
        $this->isFallback = true;
        return $this;
    }

    /**
     * هل المسار يدعم طريقة HTTP معينة؟
     */
    public function acceptsMethod(string $method): bool
    {
        return in_array(strtoupper($method), $this->methods, true);
    }

    /**
     * هل المسار يدعم أي من الطرق المعطاة؟
     *
     * @param array<int, string> $methods
     */
    public function acceptsAnyOf(array $methods): bool
    {
        foreach ($methods as $m) {
            if ($this->acceptsMethod($m)) {
                return true;
            }
        }
        return false;
    }

    /**
     * تحويل methods إلى نص للعرض
     */
    public function methodsAsString(): string
    {
        return implode('|', $this->methods);
    }
}
