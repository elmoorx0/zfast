<?php
/**
 * Request - تمثيل طلب HTTP الوارد
 *
 * مُحسّن: يقرأ البيانات مرة واحدة فقط، ولا يُنشأ unless necessary.
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

final class Request
{
    private string $method;
    private string $path;
    private array  $query;
    private array  $post;
    private array  $server;
    private array  $cookies;
    private array  $files;
    private ?array $jsonCache = null;
    private ?string $bodyCache = null;

    /**
     * IPs الموثوقة (للـ proxies) - تُقرأ من config
     * @var array<int, string>|null
     */
    private static ?array $trustedProxies = null;

    private function __construct()
    {
        // قراءة مرة واحدة فقط
        $this->method  = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->server  = $_SERVER;
        $this->query   = $_GET;
        $this->post    = $_POST;
        $this->cookies = $_COOKIE;
        $this->files   = $_FILES;

        // حساب الـ path مرة واحدة
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        // تطبيق base path إن وجد (للاستضافات الفرعية)
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $basePath   = str_replace('\\', '/', dirname($scriptName));

        if ($basePath !== '/' && $basePath !== '.' && strpos($path, $basePath) === 0) {
            $path = substr($path, strlen($basePath));
        }

        $this->path = '/' . ltrim($path, '/');

        // دعم method spoofing لـ forms HTML
        // 1) POST + _method field (Laravel style)
        if ($this->method === 'POST' && isset($this->post['_method'])) {
            $this->method = strtoupper($this->post['_method']);
        }
        // 2) X-HTTP-Method-Override header (REST clients)
        elseif (isset($this->server['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
            $override = strtoupper($this->server['HTTP_X_HTTP_METHOD_OVERRIDE']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $this->method = $override;
            }
        }
    }

    /**
     * التقاط الطلب الحالي
     */
    public static function capture(): self
    {
        return new self();
    }

    /**
     * تعيين IPs الموثوقة (للـ proxies)
     *
     * @param array<int, string> $proxies
     */
    public static function setTrustedProxies(array $proxies): void
    {
        self::$trustedProxies = $proxies;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function isGet(): bool { return $this->method === 'GET'; }
    public function isPost(): bool { return $this->method === 'POST'; }
    public function isPut(): bool { return $this->method === 'PUT'; }
    public function isDelete(): bool { return $this->method === 'DELETE'; }
    public function isPatch(): bool { return $this->method === 'PATCH'; }
    public function isHead(): bool { return $this->method === 'HEAD'; }
    public function isOptions(): bool { return $this->method === 'OPTIONS'; }

    /**
     * هل الطلب آمن (GET/HEAD/OPTIONS)؟
     */
    public function isSafe(): bool
    {
        return in_array($this->method, ['GET', 'HEAD', 'OPTIONS'], true);
    }

    public function isAjax(): bool
    {
        return strtolower($this->server['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    }

    /**
     * هل الطلب يتوقع JSON؟
     */
    public function expectsJson(): bool
    {
        $accept = $this->header('Accept', '');
        return str_contains($accept, 'application/json') || $this->isAjax();
    }

    /**
     * الحصول على جميع المدخلات (query + post + json body)
     */
    public function all(): array
    {
        return array_merge($this->query, $this->post, $this->json());
    }

    /**
     * الحصول على قيمة مدخلة (مع دعم default)
     */
    public function input(string $key, mixed $default = null): mixed
    {
        $all = $this->all();
        return $all[$key] ?? $default;
    }

    /**
     * الحصول على قيمة واحدة فقط (لتحسين الأداء بدلاً من all())
     *
     * @param string     $key
     * @param mixed|null $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if (isset($this->post[$key])) return $this->post[$key];
        if (isset($this->query[$key])) return $this->query[$key];
        $json = $this->json();
        if (isset($json[$key])) return $json[$key];
        return $default;
    }

    public function query(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) return $this->query;
        return $this->query[$key] ?? $default;
    }

    public function post(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) return $this->post;
        return $this->post[$key] ?? $default;
    }

    /**
     * هل المفتاح موجود؟
     */
    public function has(string $key): bool
    {
        return isset($this->post[$key]) || isset($this->query[$key]) || isset($this->json()[$key]);
    }

    /**
     * قراءة JSON body (مُخزّن مؤقتاً)
     */
    public function json(): array
    {
        if ($this->jsonCache !== null) {
            return $this->jsonCache;
        }

        $contentType = $this->server['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') === false) {
            return $this->jsonCache = [];
        }

        $body = $this->body();
        $decoded = json_decode($body, true);
        $this->jsonCache = is_array($decoded) ? $decoded : [];

        return $this->jsonCache;
    }

    /**
     * قراءة body الخام (مُخزّن مؤقتاً)
     */
    public function body(): string
    {
        if ($this->bodyCache !== null) {
            return $this->bodyCache;
        }
        return $this->bodyCache = file_get_contents('php://input') ?: '';
    }

    public function cookie(string $key, mixed $default = null): mixed
    {
        return $this->cookies[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function files(): array
    {
        return $this->files;
    }

    /**
     * الحصول على IP الحقيقي للعميل (مع دعم Proxies)
     *
     * يدعم:
     * - Cloudflare: CF-Connecting-IP
     * - Forwarded: X-Forwarded-For (فقط من proxies موثوقة)
     * - REMOTE_ADDR (الافتراضي)
     */
    public function ip(): string
    {
        $remoteAddr = $this->server['REMOTE_ADDR'] ?? '0.0.0.0';

        // إذا كنا خلف proxy موثوق، نستخدم headers forwarding
        if (self::$trustedProxies !== null && in_array($remoteAddr, self::$trustedProxies, true)) {
            // Cloudflare
            if (!empty($this->server['HTTP_CF_CONNECTING_IP'])) {
                return $this->server['HTTP_CF_CONNECTING_IP'];
            }

            // X-Forwarded-For - قد يحوي عدة IPs، نأخذ الأول
            if (!empty($this->server['HTTP_X_FORWARDED_FOR'])) {
                $ips = explode(',', $this->server['HTTP_X_FORWARDED_FOR']);
                return trim($ips[0]);
            }
        }

        return $remoteAddr;
    }

    public function userAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? '';
    }

    /**
     * الحصول على HTTP header (يدعم جميع الحالات)
     *
     * ملاحظة: Apache يخزن headers كـ HTTP_X_Y لكن Content-Type و Authorization
     * تُخزَّن كـ CONTENT_TYPE و AUTHORIZATION (بدون HTTP_ prefix).
     *
     * @param string $key     اسم الـ header (مثل 'Content-Type', 'X-Forwarded-For')
     * @param string $default
     * @return string
     */
    public function header(string $key, string $default = ''): string
    {
        // تحويل: 'Content-Type' → 'CONTENT_TYPE'
        $normalized = strtoupper(str_replace('-', '_', $key));

        // محاولة 1: HTTP_ prefix (الأكثر شيوعاً)
        $httpKey = 'HTTP_' . $normalized;
        if (isset($this->server[$httpKey])) {
            return $this->server[$httpKey];
        }

        // محاولة 2: بدون HTTP_ prefix (لـ Content-Type, Authorization, etc.)
        if (isset($this->server[$normalized])) {
            return $this->server[$normalized];
        }

        // محاولة 3: استخدام getallheaders() إن وُجد (Apache)
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                // case-insensitive search
                foreach ($headers as $name => $value) {
                    if (strcasecmp($name, $key) === 0) {
                        return $value;
                    }
                }
            }
        }

        return $default;
    }

    /**
     * الحصول على كل الـ headers
     *
     * @return array<string, string>
     */
    public function headers(): array
    {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers) && !empty($headers)) {
                return $headers;
            }
        }

        // fallback: نستخرج من $_SERVER
        $headers = [];
        foreach ($this->server as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $name = str_replace('_', '-', substr($key, 5));
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('-', ' ', $name))));
                $headers[$name] = $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH', 'AUTHORIZATION'], true)) {
                $name = str_replace('_', '-', $key);
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('-', ' ', $name))));
                $headers[$name] = $value;
            }
        }
        return $headers;
    }

    public function bearerToken(): ?string
    {
        $auth = $this->header('Authorization');
        if (preg_match('/Bearer\s+(.+)/i', $auth, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    /**
     * الحصول على Basic Auth credentials
     *
     * @return array{username: string, password: string}|null
     */
    public function basicAuth(): ?array
    {
        $auth = $this->header('Authorization');
        if (preg_match('/Basic\s+(.+)/i', $auth, $matches)) {
            $decoded = base64_decode(trim($matches[1]), true);
            if ($decoded !== false && str_contains($decoded, ':')) {
                [$username, $password] = explode(':', $decoded, 2);
                return ['username' => $username, 'password' => $password];
            }
        }
        return null;
    }

    /**
     * الحصول على URL الكامل
     */
    public function url(): string
    {
        $scheme = $this->scheme();
        $host   = $this->host();
        $uri    = $this->server['REQUEST_URI'] ?? '/';

        return $scheme . '://' . $host . $uri;
    }

    /**
     * الحصول على URL الكامل بدون query string
     */
    public function fullUrlWithoutQuery(): string
    {
        $scheme = $this->scheme();
        $host   = $this->host();
        $uri    = $this->server['REQUEST_URI'] ?? '/';
        $path   = parse_url($uri, PHP_URL_PATH) ?: '/';

        return $scheme . '://' . $host . $path;
    }

    /**
     * الحصول على scheme الحالي
     */
    public function scheme(): string
    {
        // عدة طرق للكشف عن HTTPS
        if (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off') {
            return 'https';
        }

        // خلف proxy
        if (!empty($this->server['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim($this->server['HTTP_X_FORWARDED_PROTO']));
            if (str_contains($proto, 'https')) {
                return 'https';
            }
        }

        return 'http';
    }

    /**
     * هل الطلب HTTPS؟
     */
    public function isSecure(): bool
    {
        return $this->scheme() === 'https';
    }

    /**
     * الحصول على host الحالي
     */
    public function host(): string
    {
        // خلف proxy
        if (!empty($this->server['HTTP_X_FORWARDED_HOST'])) {
            $hosts = explode(',', $this->server['HTTP_X_FORWARDED_HOST']);
            return trim($hosts[0]);
        }

        return $this->server['HTTP_HOST'] ?? 'localhost';
    }

    /**
     * الحصول على الـ path بدون query string
     */
    public function decodedPath(): string
    {
        return $this->path;
    }

    /**
     * هل الطلب من نفس الموقع (referer check)؟
     */
    public function isSameOrigin(): bool
    {
        $referer = $this->header('Referer');
        if (!$referer) return false;

        $refererHost = parse_url($referer, PHP_URL_HOST);
        $refererScheme = parse_url($referer, PHP_URL_SCHEME);

        if (!$refererHost) return false;

        return strcasecmp($refererHost, $this->host()) === 0
            && strcasecmp($refererScheme ?? 'http', $this->scheme()) === 0;
    }
}
