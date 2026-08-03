<?php
/**
 * EventDispatcher - نظام أحداث بسيط
 *
 * ميزات:
 * - تسجيل listeners
 * - إطلاق أحداث
 * - First-class callable
 * - Lazy loading للـ listeners
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class EventDispatcher
{
    /**
     * الـ listeners المسجّلون
     * @var array<string, array<int, callable>>
     */
    private array $listeners = [];

    /**
     * الـ subscribers (classes تحتوي على listen method)
     * @var array<int, string>
     */
    private array $subscribers = [];

    private static ?EventDispatcher $instance = null;

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * تسجيل listener لحدث
     *
     * @param string   $event
     * @param callable $listener
     * @return void
     */
    public function listen(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    /**
     * تسجيل subscriber class
     *
     * @param string $subscriber  فئة تحتوي على method subscribe(EventDispatcher $events)
     */
    public function subscribe(string $subscriber): void
    {
        $this->subscribers[] = $subscriber;
    }

    /**
     * إطلاق حدث
     *
     * @param string $event
     * @param mixed  $payload
     * @return array  نتائج كل الـ listeners
     */
    public function dispatch(string $event, mixed $payload = null): array
    {
        $results = [];

        // تنفيذ subscribers المسجّلين لاحقاً
        $this->loadSubscribers();

        // تنفيذ الـ listeners المباشرين
        foreach ($this->listeners[$event] ?? [] as $listener) {
            $results[] = $listener($payload);
        }

        // تنفيذ wildcard listeners (event.*)
        foreach ($this->listeners as $pattern => $listeners) {
            if (str_contains($pattern, '*')) {
                $regex = '/^' . str_replace('\\*', '.*', preg_quote($pattern, '/')) . '$/';
                if (preg_match($regex, $event)) {
                    foreach ($listeners as $listener) {
                        $results[] = $listener($payload);
                    }
                }
            }
        }

        return $results;
    }

    /**
     * هل يوجد listeners لحدث؟
     */
    public function hasListeners(string $event): bool
    {
        return !empty($this->listeners[$event]);
    }

    /**
     * الحصول على كل الأحداث المسجّلة
     *
     * @return array<string>
     */
    public function getEvents(): array
    {
        return array_keys($this->listeners);
    }

    /**
     * مسح listeners لحدث معين أو الكل
     *
     * @param string|null $event
     */
    public function flush(?string $event = null): void
    {
        if ($event === null) {
            $this->listeners = [];
        } else {
            unset($this->listeners[$event]);
        }
    }

    /**
     * تحميل subscribers
     */
    private function loadSubscribers(): void
    {
        if (empty($this->subscribers)) return;

        $subscribers = $this->subscribers;
        $this->subscribers = []; // لتجنب التكرار

        foreach ($subscribers as $subscriber) {
            if (class_exists($subscriber) && method_exists($subscriber, 'subscribe')) {
                $subscriber::subscribe($this);
            }
        }
    }
}

/**
 * Helper functions
 */
if (!function_exists('event')) {
    /**
     * إطلاق حدث أو الحصول على Dispatcher
     *
     * @param string|null $event
     * @param mixed       $payload
     * @return EventDispatcher|array
     */
    function event(?string $event = null, mixed $payload = null): EventDispatcher|array
    {
        $dispatcher = EventDispatcher::getInstance();
        if ($event === null) return $dispatcher;
        return $dispatcher->dispatch($event, $payload);
    }
}

if (!function_exists('listen')) {
    /**
     * تسجيل listener
     */
    function listen(string $event, callable $listener): void
    {
        EventDispatcher::getInstance()->listen($event, $listener);
    }
}
