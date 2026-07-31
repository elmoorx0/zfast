<?php
/**
 * Route - تعريف مسار واحد
 *
 * @package ZFast\System\Routing
 */

namespace ZFast\System\Routing;

final class Route
{
    public string $method;
    public string $uri;
    public mixed  $handler;       // Closure أو [Controller::class, 'method']
    public string $name = '';
    public array  $middleware = [];
    public ?array $compiledRegex = null;  // يُملأ بواسطة Compiler
    public array  $defaults = [];

    public function __construct(string $method, string $uri, mixed $handler)
    {
        $this->method  = strtoupper($method);
        $this->uri     = $uri;
        $this->handler = $handler;
    }

    public function name(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function middleware(string|array $middleware): self
    {
        $middleware = (array)$middleware;
        $this->middleware = array_merge($this->middleware, $middleware);
        return $this;
    }

    public function defaults(array $defaults): self
    {
        $this->defaults = $defaults;
        return $this;
    }
}
