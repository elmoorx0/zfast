<?php
/**
 * Container - حاوية الخدمات مع التحميل الكسول (Lazy Loading)
 *
 * الفلسفة: لا تتم تهيئة أي خدمة إلا عند أول طلب فعلي لها.
 * يتم تسجيل الخدمات كـ closures، ولا تُستدعى إلا مرة واحدة (Singleton by default).
 *
 * @package ZFast\System\Core
 */

namespace ZFast\System\Core;

use Closure;
use Exception;

final class Container
{
    /**
     * الخدمات المسجّلة (bindings)
     * @var array<string, Closure>
     */
    private array $bindings = [];

    /**
     * الخدمات الفعلية المُنشأة (instances cache)
     * @var array<string, mixed>
     */
    private array $instances = [];

    /**
     * الخدمات المُنشأة فعلياً (لتتبع الاستهلاك)
     * @var array<string, bool>
     */
    private array $resolved = [];

    /**
     * تسجيل خدمة كـ Singleton كسول
     *
     * @param string  $abstract اسم الخدمة
     * @param Closure $factory  دالة الإنشاء
     * @return void
     */
    public function singleton(string $abstract, Closure $factory): void
    {
        $this->bindings[$abstract] = $factory;
    }

    /**
     * تسجيل خدمة كنسخة فورية (مباشرة)
     *
     * @param string $abstract
     * @param mixed  $instance
     * @return void
     */
    public function instance(string $abstract, mixed $instance): void
    {
        $this->instances[$abstract] = $instance;
        $this->resolved[$abstract]  = true;
    }

    /**
     * التحقق من تسجيل خدمة
     */
    public function bound(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }

    /**
     * استرجاع خدمة (يتم إنشاؤها كسولاً عند أول استدعاء)
     *
     * @param string $abstract
     * @return mixed
     * @throws Exception
     */
    public function make(string $abstract): mixed
    {
        // 1. إذا كانت الخدمة مُنشأة مسبقاً، نعيدها مباشرة
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // 2. إذا لم تكن مسجّلة، نطرح استثناء
        if (!isset($this->bindings[$abstract])) {
            throw new Exception("Service [{$abstract}] not bound in container.");
        }

        // 3. إنشاء الخدمة لأول مرة وتخزينها (Singleton)
        $this->instances[$abstract] = ($this->bindings[$abstract])($this);
        $this->resolved[$abstract]  = true;

        return $this->instances[$abstract];
    }

    /**
     * استدعاء closure مع تمرير الحاوية
     *
     * @param Closure $closure
     * @return mixed
     */
    public function call(Closure $closure): mixed
    {
        return $closure($this);
    }

    /**
     * قائمة الخدمات التي تم تحميلها فعلياً (لأغراض الـ profiling)
     *
     * @return array<string>
     */
    public function getResolvedServices(): array
    {
        return array_keys($this->resolved);
    }

    /**
     * إعادة تعيين الحاوية (للاختبارات)
     */
    public function flush(): void
    {
        $this->bindings  = [];
        $this->instances = [];
        $this->resolved  = [];
    }
}
