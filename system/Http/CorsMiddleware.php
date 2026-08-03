<?php
/**
 * CorsMiddleware - Cross-Origin Resource Sharing
 *
 * يسمح للـ frontends الخارجية بالوصول لـ API.
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

use ZFast\System\Core\Container;

final class CorsMiddleware implements Middleware
{
    /**
     * الأصول المسموح بها (الـ * تسمح للجميع)
     */
    private array $allowedOrigins = ['*'];

    /**
     * الطرق المسموح بها
     */
    private array $allowedMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    /**
     * الـ headers المسموح بها
     */
    private array $allowedHeaders = [
        'Content-Type',
        'Authorization',
        'X-Requested-With',
        'X-CSRF-Token',
        'Accept',
    ];

    /**
     * headers قابلة للكشف
     */
    private array $exposedHeaders = [];

    /**
     * مدة الكاش (بالثواني)
     */
    private int $maxAge = 86400;

    /**
     * السماح بالـ credentials
     */
    private bool $allowCredentials = false;

    /**
     * @param array $config  إعدادات CORS
     */
    public function __construct(array $config = [])
    {
        if (isset($config['allowed_origins'])) {
            $this->allowedOrigins = (array)$config['allowed_origins'];
        }
        if (isset($config['allowed_methods'])) {
            $this->allowedMethods = (array)$config['allowed_methods'];
        }
        if (isset($config['allowed_headers'])) {
            $this->allowedHeaders = (array)$config['allowed_headers'];
        }
        if (isset($config['exposed_headers'])) {
            $this->exposedHeaders = (array)$config['exposed_headers'];
        }
        if (isset($config['max_age'])) {
            $this->maxAge = (int)$config['max_age'];
        }
        if (isset($config['allow_credentials'])) {
            $this->allowCredentials = (bool)$config['allow_credentials'];
        }
    }

    /**
     * تنفيذ الـ middleware
     */
    public function handle(Request $request, callable $next, Container $container): ?Response
    {
        $origin = $request->header('Origin');

        // معالجة preflight request (OPTIONS) أولاً - قبل فحص الأصل
        if ($request->method() === 'OPTIONS') {
            return $this->handlePreflight($origin);
        }

        // إذا لم يوجد origin، نتجاهل
        if (!$origin) {
            return $next($request);
        }

        // التحقق من السماح بالأصل
        $allowedOrigin = $this->resolveAllowedOrigin($origin);

        if ($allowedOrigin === null) {
            // الأصل غير مسموح - نرفض الطلب
            return new Response('CORS: Origin not allowed', 403);
        }

        // تطبيق headers CORS
        header("Access-Control-Allow-Origin: {$allowedOrigin}");
        header('Access-Control-Allow-Methods: ' . implode(', ', $this->allowedMethods));
        header('Access-Control-Allow-Headers: ' . implode(', ', $this->allowedHeaders));
        header("Access-Control-Max-Age: {$this->maxAge}");

        if (!empty($this->exposedHeaders)) {
            header('Access-Control-Expose-Headers: ' . implode(', ', $this->exposedHeaders));
        }

        if ($this->allowCredentials) {
            header('Access-Control-Allow-Credentials: true');
        }

        return $next($request);
    }

    /**
     * معالجة preflight request (OPTIONS)
     */
    private function handlePreflight(?string $origin): Response
    {
        if ($origin) {
            $allowedOrigin = $this->resolveAllowedOrigin($origin);
            if ($allowedOrigin !== null) {
                header("Access-Control-Allow-Origin: {$allowedOrigin}");
                header('Access-Control-Allow-Methods: ' . implode(', ', $this->allowedMethods));
                header('Access-Control-Allow-Headers: ' . implode(', ', $this->allowedHeaders));
                header("Access-Control-Max-Age: {$this->maxAge}");

                if ($this->allowCredentials) {
                    header('Access-Control-Allow-Credentials: true');
                }
            }
        }

        return new Response('', 204);
    }

    /**
     * تحديد الأصل المسموح به
     */
    private function resolveAllowedOrigin(string $origin): ?string
    {
        // السماح للجميع
        if (in_array('*', $this->allowedOrigins, true)) {
            return '*';
        }

        // مطابقة مباشرة
        if (in_array($origin, $this->allowedOrigins, true)) {
            return $origin;
        }

        // مطابقة بالـ regex (للـ subdomains)
        foreach ($this->allowedOrigins as $allowed) {
            if (str_starts_with($allowed, 'regex:')) {
                $pattern = substr($allowed, 6);
                if (preg_match('/' . $pattern . '/i', $origin)) {
                    return $origin;
                }
            }

            // مطابقة wildcard
            if (str_contains($allowed, '*')) {
                $pattern = '/^' . str_replace('\*', '.+', preg_quote($allowed, '/')) . '$/i';
                if (preg_match($pattern, $origin)) {
                    return $origin;
                }
            }
        }

        return null;
    }

    /**
     * Helper: إنشاء middleware بـ default config
     */
    public static function api(): self
    {
        return new self([
            'allowed_origins' => ['*'],
            'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
            'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With', 'Accept'],
            'max_age'         => 86400,
        ]);
    }

    /**
     * Helper: middleware صارم للـ production
     */
    public static function strict(array $allowedOrigins): self
    {
        return new self([
            'allowed_origins'   => $allowedOrigins,
            'allowed_methods'   => ['GET', 'POST', 'PUT', 'DELETE'],
            'allowed_headers'   => ['Content-Type', 'Authorization'],
            'allow_credentials' => true,
            'max_age'           => 3600,
        ]);
    }

    /**
     * Set state magic method - للسماح بـ var_export / __set_state
     * يستخدم عند تجميع المسارات (build.php) حيث الـ middleware instances
     * تُخزَّن كـ var_export في كاش المسارات
     *
     * @param array $data
     */
    public static function __set_state(array $data): self
    {
        $config = [
            'allowed_origins'   => $data['allowedOrigins']   ?? ['*'],
            'allowed_methods'   => $data['allowedMethods']   ?? ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
            'allowed_headers'   => $data['allowedHeaders']   ?? ['Content-Type', 'Authorization'],
            'exposed_headers'   => $data['exposedHeaders']   ?? [],
            'max_age'           => $data['maxAge']           ?? 86400,
            'allow_credentials' => $data['allowCredentials'] ?? false,
        ];
        return new self($config);
    }
}
