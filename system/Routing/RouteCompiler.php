<?php
/**
 * RouteCompiler - مُجمّع المسارات (Compile First)
 *
 * الفلسفة: يتم تحويل المسارات إلى regex مُجمّع مسبقاً أثناء أمر Build،
 * لتفادي إعادة بنائها في كل طلب HTTP. الناتج ملف PHP واحد يحتوي
 * جدول dispatch جاهز.
 *
 * @package ZFast\System\Routing
 */

namespace ZFast\System\Routing;

final class RouteCompiler
{
    /**
     * تجميع المسارات إلى ملف كاش
     *
     * @param array<Route> $routes
     * @param string       $outputFile
     * @return int عدد المسارات المُجمّعة
     */
    public function compile(array $routes, string $outputFile): int
    {
        $compiled = [];

        foreach ($routes as $route) {
            [$regex, $paramNames] = $this->compileUri($route->uri);

            $handler = $route->handler;

            // تحويل Closure إلى تمثيل نصي
            if ($handler instanceof \Closure) {
                $handlerRepr = [
                    'type'   => 'closure',
                    'file'   => (new \ReflectionFunction($handler))->getFileName(),
                    'line'   => (new \ReflectionFunction($handler))->getStartLine(),
                ];
            } elseif (is_array($handler) && count($handler) === 2) {
                $handlerRepr = [
                    'type'       => 'controller',
                    'class'      => $handler[0],
                    'method'     => $handler[1],
                ];
            } else {
                continue; // تجاهل المعالجات غير المدعومة
            }

            $compiled[] = [
                'method'      => $route->method,
                'uri'         => $route->uri,
                'regex'       => $regex,
                'params'      => $paramNames,
                'handler'     => $handlerRepr,
                'name'        => $route->name,
                'middleware'  => $route->middleware,
                'defaults'    => $route->defaults,
            ];
        }

        // كتابة ملف PHP مُحسّن (flat array - أسرع للقراءة من serialize)
        $content  = "<?php\n";
        $content .= "/**\n * Compiled Routes - DO NOT EDIT\n";
        $content .= " * Generated at: " . date('Y-m-d H:i:s') . "\n";
        $content .= " * Routes count: " . count($compiled) . "\n */\n";
        $content .= "return " . var_export($compiled, true) . ";\n";

        $this->ensureDir($outputFile);
        file_put_contents($outputFile, $content, LOCK_EX);

        return count($compiled);
    }

    /**
     * تحويل URI مع parameters إلى regex
     * مثال: /users/{id} → /^\/users\/(?P<id>[^\/]+)$/
     *
     * @param string $uri
     * @return array{0:string, 1:array<string>}
     */
    public function compileUri(string $uri): array
    {
        $paramNames = [];

        // ابحث عن {param} و {param?} و {param:[0-9]+}
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(\?)?(?::([^}]+))?\}/',
            function ($matches) use (&$paramNames) {
                $name      = $matches[1];
                $optional  = !empty($matches[2]);
                $pattern   = $matches[3] ?? '[^/]+';

                $paramNames[] = $name;

                if ($optional) {
                    return '(?:/(?P<' . $name . '>' . $pattern . '))?';
                }
                return '(?P<' . $name . '>' . $pattern . ')';
            },
            $uri
        );

        // تأمين الأحرف الخاصة + إضافة ^ و $
        $regex = '/^' . str_replace('/', '\/', $regex) . '$/';

        return [$regex, $paramNames];
    }

    /**
     * التأكد من وجود المجلد
     */
    private function ensureDir(string $file): void
    {
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
}
