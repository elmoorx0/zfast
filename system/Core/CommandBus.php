<?php
/**
 * CommandBus - نمط Command Bus (CQRS-like خفيف)
 *
 * يفصل بين منطق الأعمال (commands) والـ handlers.
 * مفيد للعمليات المعقدة (إنشاء طلب، معالجة دفع، إلخ).
 *
 * الاستخدام:
 *   $bus->register(CreateOrderCommand::class, CreateOrderHandler::class);
 *   $result = $bus->dispatch(new CreateOrderCommand($data));
 *
 * @package ZFast\System\Core
 */

namespace ZFast\System\Core;

use Exception;

final class CommandBus
{
    /**
     * الـ handlers المسجّلون
     * @var array<string, string|callable>
     */
    private array $handlers = [];

    /**
     * Middlewares تُنفّذ قبل أي command
     * @var array<int, callable>
     */
    private array $middlewares = [];

    private Container $container;
    private static ?CommandBus $instance = null;

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? (Application::getInstance()->getContainer() ?? new Container());
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * تسجيل handler لـ command
     *
     * @param string $commandClass
     * @param string|callable $handler  class name (with handle method) أو closure
     */
    public function register(string $commandClass, string|callable $handler): void
    {
        $this->handlers[$commandClass] = $handler;
    }

    /**
     * تسجيل middleware
     *
     * @param callable $middleware  function ($command, callable $next) { return $next($command); }
     */
    public function middleware(callable $middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    /**
     * تنفيذ command
     *
     * @param object $command
     * @return mixed
     * @throws Exception
     */
    public function dispatch(object $command): mixed
    {
        $commandClass = get_class($command);

        if (!isset($this->handlers[$commandClass])) {
            throw new Exception("No handler registered for command: {$commandClass}");
        }

        $handler = $this->handlers[$commandClass];

        // بناء pipeline مع middlewares
        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            fn(callable $next, callable $middleware) => fn($cmd) => $middleware($cmd, $next),
            fn($cmd) => $this->executeHandler($handler, $cmd)
        );

        return $pipeline($command);
    }

    /**
     * تنفيذ الـ handler
     */
    private function executeHandler(string|callable $handler, object $command): mixed
    {
        if (is_callable($handler) && !is_string($handler)) {
            return $handler($command);
        }

        // handler هو اسم class - نستخدم handle method
        if (is_string($handler)) {
            $instance = class_exists($handler) ? new $handler() : null;
            if ($instance === null) {
                throw new Exception("Handler class not found: {$handler}");
            }

            if (!method_exists($instance, 'handle')) {
                throw new Exception("Handler must have a 'handle' method: {$handler}");
            }

            return $instance->handle($command);
        }

        throw new Exception("Invalid handler");
    }

    /**
     * هل يوجد handler مسجّل؟
     */
    public function hasHandler(string $commandClass): bool
    {
        return isset($this->handlers[$commandClass]);
    }

    /**
     * الحصول على كل الـ handlers
     */
    public function getHandlers(): array
    {
        return $this->handlers;
    }
}

/**
 * Helper
 */
if (!function_exists('command_bus')) {
    function command_bus(): \ZFast\System\Core\CommandBus
    {
        return \ZFast\System\Core\CommandBus::getInstance();
    }
}

if (!function_exists('dispatch')) {
    /**
     * تنفيذ command عبر الـ bus
     */
    function dispatch(object $command): mixed
    {
        return \ZFast\System\Core\CommandBus::getInstance()->dispatch($command);
    }
}
