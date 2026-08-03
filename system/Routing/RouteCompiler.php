<?php
/**
 * RouteCompiler - مُجمّع المسارات (Compile First)
 *
 * الفلسفة: يتم تحويل المسارات إلى regex مُجمّع مسبقاً أثناء أمر Build،
 * لتفادي إعادة بنائها في كل طلب HTTP. الناتج ملف PHP واحد يحتوي
 * جدول dispatch جاهز.
 *
 * الميزات:
 * - تجميع URI إلى regex مع escape صحيح للـ literals
 * - دعم {param}, {param?}, {param:[0-9]+}
 * - دعم where() constraints على الـ parameters
 * - دعم default values للـ optional parameters
 * - دعم domain routing
 * - دعم schemes
 * - فهرسة المسارات حسب HTTP method (لتسريع المطابقة)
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
        $compiled      = [];
        $byMethod      = [];  // فهرس سريع حسب HTTP method
        $namedRoutes   = [];

        foreach ($routes as $route) {
            $entry = $this->compileRoute($route);

            if ($entry === null) {
                continue;
            }

            $compiled[] = $entry;

            // فهرسة حسب method
            foreach ($route->methods as $method) {
                $byMethod[$method][] = count($compiled) - 1;
            }

            // فهرسة المسارات المسماة
            if (!empty($route->name)) {
                $namedRoutes[$route->name] = [
                    'uri'      => $route->uri,
                    'defaults' => $route->defaults,
                    'wheres'   => $route->wheres,
                ];
            }
        }

        // كتابة ملف PHP مُحسّن (flat array - أسرع للقراءة من serialize)
        $content  = "<?php\n";
        $content .= "/**\n * Compiled Routes - DO NOT EDIT\n";
        $content .= " * Generated at: " . date('Y-m-d H:i:s') . "\n";
        $content .= " * Routes count: " . count($compiled) . "\n";
        $content .= " * Named routes: " . count($namedRoutes) . "\n";
        $content .= " */\n";
        $content .= "return [\n";
        $content .= "    'routes'   => " . $this->varExport($compiled) . ",\n";
        $content .= "    'byMethod' => " . $this->varExport($byMethod) . ",\n";
        $content .= "    'named'    => " . $this->varExport($namedRoutes) . ",\n";
        $content .= "];\n";

        $this->ensureDir($outputFile);
        file_put_contents($outputFile, $content, LOCK_EX);

        return count($compiled);
    }

    /**
     * تجميع مسار واحد إلى تمثيل قابل للتخزين
     *
     * @return array<string, mixed>|null
     */
    private function compileRoute(Route $route): ?array
    {
        [$regex, $paramNames] = $this->compileUri($route->uri, $route->wheres);

        $handler = $route->handler;

        // تحويل المعالج إلى تمثيل قابل للتخزين
        if ($handler instanceof \Closure) {
            $handlerRepr = [
                'type' => 'closure',
                'file' => (new \ReflectionFunction($handler))->getFileName(),
                'line' => (new \ReflectionFunction($handler))->getStartLine(),
            ];
        } elseif (is_array($handler) && count($handler) === 2) {
            $handlerRepr = [
                'type'   => 'controller',
                'class'  => $handler[0],
                'method' => $handler[1],
            ];
        } else {
            return null; // تجاهل المعالجات غير المدعومة
        }

        return [
            'methods'    => $route->methods,
            'uri'        => $route->uri,
            'regex'      => $regex,
            'params'     => $paramNames,
            'handler'    => $handlerRepr,
            'name'       => $route->name,
            'middleware' => $route->middleware,
            'defaults'   => $route->defaults,
            'wheres'     => $route->wheres,
            'domain'     => $route->domain,
            'schemes'    => $route->schemes,
            'isRedirect' => $route->isRedirect,
            'redirectTarget'  => $route->redirectTarget,
            'redirectStatus'  => $route->redirectStatus,
            'isFallback' => $route->isFallback,
        ];
    }

    /**
     * تحويل URI مع parameters إلى regex
     *
     * مثال:
     *   /users/{id}            → /^\/users\/(?P<id>[^\/]+)$/
     *   /users/{id:[0-9]+}     → /^\/users\/(?P<id>[0-9]+)$/
     *   /posts/{slug?}         → /^\/posts(?:\/(?P<slug>[^\/]+))?$/
     *
     * @param string                 $uri
     * @param array<string, string>  $wheres
     * @return array{0:string, 1:array<int, string>}
     */
    public function compileUri(string $uri, array $wheres = []): array
    {
        $paramNames = [];

        // نمط مطابقة parameters: {name}, {name?}, {name:pattern}, {name?:pattern}
        $paramPattern = '/\{([a-zA-Z_][a-zA-Z0-9_]*)(\?)?(?::([^}]+))?\}/';

        // إيجاد كل الـ parameters مع مواقعها بدقة
        preg_match_all($paramPattern, $uri, $matches, PREG_SET_ORDER);

        $regexParts = [];
        $lastPos = 0;

        foreach ($matches as $m) {
            $fullMatch = $m[0];            // النص الكامل مثل {id} أو {slug?}
            $matchPos  = strpos($uri, $fullMatch, $lastPos);  // موضع بداية المطابقة
            if ($matchPos === false) continue;

            $name      = $m[1];            // اسم الـ parameter
            $optional  = !empty($m[2]);    // هل هو اختياري؟
            $pattern   = $m[3] ?? '';      // الـ inline pattern

            // إضافة الـ literal قبل هذا الـ parameter
            $literal = substr($uri, $lastPos, $matchPos - $lastPos);
            if ($literal !== '') {
                // إذا كان الـ parameter اختيارياً والـ literal ينتهي بـ /،
                // ننقل الـ / للمجموعة الاختيارية
                if ($optional && str_ends_with($literal, '/')) {
                    $literal = rtrim($literal, '/');
                }
                $regexParts[] = preg_quote($literal, '/');
            }

            // الأولوية: where() constraint > inline pattern > default
            if (isset($wheres[$name])) {
                $pattern = $wheres[$name];
            } elseif ($pattern === '') {
                $pattern = '[^/]+';
            }

            // هروب الـ delimiter '/' داخل الـ pattern
            $pattern = str_replace('/', '\\/', $pattern);

            $paramNames[] = $name;

            if ($optional) {
                $regexParts[] = '(?:\/(?P<' . $name . '>' . $pattern . '))?';
            } else {
                $regexParts[] = '(?P<' . $name . '>' . $pattern . ')';
            }

            $lastPos = $matchPos + strlen($fullMatch);
        }

        // إضافة الـ literal الأخير (بعد آخر parameter)
        if ($lastPos < strlen($uri)) {
            $literal = substr($uri, $lastPos);
            if ($literal !== '') {
                $regexParts[] = preg_quote($literal, '/');
            }
        }

        // إذا لم توجد parameters، الـ URI كله literal
        if (empty($regexParts)) {
            $regexParts[] = preg_quote($uri, '/');
        }

        $regex = '/^' . implode('', $regexParts) . '$/';

        return [$regex, $paramNames];
    }

    /**
     * تأمين المجلد
     */
    private function ensureDir(string $file): void
    {
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    /**
     * تصدير متغير مع تنسيق محسّن
     */
    private function varExport(mixed $var, int $indent = 4): string
    {
        $output = var_export($var, true);
        // تنسيق أفضل للقراءة
        $lines = explode("\n", $output);
        $result = '';
        $pad = str_repeat(' ', $indent);
        foreach ($lines as $line) {
            if ($line !== '') {
                $result .= $pad . $line . "\n";
            } else {
                $result .= "\n";
            }
        }
        return trim($result);
    }
}
