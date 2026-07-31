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
        if ($this->method === 'POST' && isset($this->post['_method'])) {
            $this->method = strtoupper($this->post['_method']);
        }
    }

    /**
     * التقاط الطلب الحالي
     */
    public static function capture(): self
    {
        return new self();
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
    public function isAjax(): bool
    {
        return strtolower($this->server['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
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

    public function ip(): string
    {
        // InfinityFree غالباً يستخدم Cloudflare، ندعم CF-Connecting-IP
        if (!empty($this->server['HTTP_CF_CONNECTING_IP'])) {
            return $this->server['HTTP_CF_CONNECTING_IP'];
        }

        // X-Forwarded-For - قد يحوي عدة IPs، نأخذ الأول
        if (!empty($this->server['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $this->server['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }

        // الحصول على REMOTE_ADDR (الافتراضي)
        return $this->server['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function userAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? '';
    }

    public function header(string $key, string $default = ''): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $this->server[$key] ?? $default;
    }

    public function bearerToken(): ?string
    {
        $auth = $this->server['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(.+)/i', $auth, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    /**
     * الحصول على URL الكامل
     */
    public function url(): string
    {
        $scheme = (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $this->server['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . $this->server['REQUEST_URI'] ?? '/';
    }

    /**
     * الحصول على scheme الحالي
     */
    public function scheme(): string
    {
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off') ? 'https' : 'http';
    }

    /**
     * الحصول على host الحالي
     */
    public function host(): string
    {
        return $this->server['HTTP_HOST'] ?? 'localhost';
    }
}
