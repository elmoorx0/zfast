<?php
/**
 * MaintenanceMode - وضع الصيانة (Middleware)
 *
 * يسمح بالوصول فقط للمستخدمين المخوّلينين خلال فترة الصيانة.
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

use ZFast\System\Core\Container;

final class MaintenanceMode implements Middleware
{
    /**
     * مسار ملف الإشارة بوجود صيانة
     */
    private string $flagFile;

    /**
     * IPs المسموح لها بالتجاوز
     */
    private array $allowedIps = [];

    /**
     * رسالة الصيانة
     */
    private string $message = 'الموقع تحت الصيانة، نرجو المحاولة لاحقاً.';

    /**
     * @param array $config
     */
    public function __construct(array $config = [])
    {
        $this->flagFile = $config['flag_file'] ?? dirname(__DIR__, 3) . '/storage/framework/maintenance';
        $this->allowedIps = $config['allowed_ips'] ?? [];
        $this->message = $config['message'] ?? $this->message;
    }

    /**
     * تنفيذ الـ middleware
     */
    public function handle(Request $request, callable $next, Container $container): ?Response
    {
        // إذا لم توجد صيانة، نتابع
        if (!$this->isMaintenanceMode()) {
            return $next($request);
        }

        // التحقق من IP المسموح
        if (!empty($this->allowedIps) && in_array($request->ip(), $this->allowedIps, true)) {
            return $next($request);
        }

        // التحقق من secret token (؟maintenance_token=xxx)
        $token = $request->query('maintenance_bypass');
        $secretToken = getenv('MAINTENANCE_BYPASS_TOKEN');
        if ($secretToken && $token === $secretToken) {
            return $next($request);
        }

        // عرض صفحة الصيانة
        $accept = $request->header('Accept', '');

        // JSON response للـ API
        if (str_contains($accept, 'application/json') || $request->isAjax()) {
            return Response::json([
                'success'  => false,
                'message'  => $this->message,
                'status'   => 'maintenance',
                'retry_after' => 3600,
            ], 503);
        }

        // HTML response
        return new Response(
            $this->renderHtmlPage(),
            503,
            [
                'Content-Type'  => 'text/html; charset=UTF-8',
                'Retry-After'   => '3600',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]
        );
    }

    /**
     * هل الموقع في وضع الصيانة؟
     */
    public function isMaintenanceMode(): bool
    {
        return is_file($this->flagFile);
    }

    /**
     * تفعيل وضع الصيانة
     */
    public function enable(): bool
    {
        $dir = dirname($this->flagFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $data = json_encode([
            'enabled_at' => date('c'),
            'message'    => $this->message,
        ]);

        return file_put_contents($this->flagFile, $data, LOCK_EX) !== false;
    }

    /**
     * تعطيل وضع الصيانة
     */
    public function disable(): bool
    {
        if (!is_file($this->flagFile)) {
            return true;
        }
        return @unlink($this->flagFile);
    }

    /**
     * عرض صفحة HTML للصيانة
     */
    private function renderHtmlPage(): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>صيانة - {$this->escape($this->message)}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: #e0e0e0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .container {
            max-width: 600px;
            text-align: center;
            background: rgba(255,255,255,0.05);
            padding: 3rem 2rem;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .icon {
            font-size: 5rem;
            margin-bottom: 1rem;
            display: inline-block;
            animation: rotate 4s linear infinite;
        }
        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        h1 {
            color: #00d4ff;
            margin-bottom: 1rem;
            font-size: 2rem;
        }
        p {
            color: #b0b0b0;
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        .footer {
            margin-top: 2rem;
            color: #666;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">🔧</div>
        <h1>الموقع تحت الصيانة</h1>
        <p>{$this->escape($this->message)}</p>
        <p>سنرجع قريباً بإذن الله!</p>
        <div class="footer">
            &copy; {$this->escape(date('Y'))} ZFast App
        </div>
    </div>
</body>
</html>
HTML;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
