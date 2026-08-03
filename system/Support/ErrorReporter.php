<?php
/**
 * ErrorReporter - مُبلغ الأخطاء للإنتاج
 *
 * ميزات:
 * - التقاط كل الأخطاء غير المعالجة
 * - إرسال تنبيهات للبريد (اختياري)
 * - تسجيل في ملف منفصل
 * - دمج مع Application::handleException
 * - تجاهل بعض الأخطاء (404, deprecations)
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

use ZFast\System\Mail\Mailer;

final class ErrorReporter
{
    private static ?ErrorReporter $instance = null;
    private array $ignorePatterns = [];
    private array $notifyEmails = [];
    private bool $enabled = true;
    private Logger $logger;

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function __construct()
    {
        $this->logger = new Logger(dirname(__DIR__, 3) . '/storage/logs', true);
        $this->ignorePatterns = [
            '/^(404|Not Found)/i',
            '/CSRF token/i',
            '/deprecated/i',
        ];
    }

    /**
     * تفعيل/تعطيل
     */
    public function enable(bool $state = true): self
    {
        $this->enabled = $state;
        return $this;
    }

    /**
     * إضافة بريد للاستقبال
     */
    public function notifyEmail(string $email): self
    {
        $this->notifyEmails[] = $email;
        return $this;
    }

    /**
     * إضافة pattern للتجاهل
     */
    public function ignorePattern(string $pattern): self
    {
        $this->ignorePatterns[] = $pattern;
        return $this;
    }

    /**
     * الإبلاغ عن خطأ
     */
    public function report(\Throwable $e, array $context = []): void
    {
        if (!$this->enabled) return;

        // التحقق من التجاهل
        foreach ($this->ignorePatterns as $pattern) {
            if (preg_match($pattern, $e->getMessage())) {
                return;
            }
        }

        // تسجيل في ملف
        $this->logger->error($e->getMessage(), array_merge([
            'exception' => get_class($e),
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
            'url'       => $_SERVER['REQUEST_URI'] ?? '',
            'method'    => $_SERVER['REQUEST_METHOD'] ?? '',
            'ip'        => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent'=> $_SERVER['HTTP_USER_AGENT'] ?? '',
        ], $context));

        // إرسال بريد تنبيه
        if (!empty($this->notifyEmails)) {
            $this->sendEmailAlert($e, $context);
        }
    }

    /**
     * إرسال بريد تنبيه
     */
    private function sendEmailAlert(\Throwable $e, array $context): void
    {
        try {
            $mailer = new Mailer();

            $subject = '[' . (getenv('APP_NAME') ?: 'ZFast') . '] Error: ' . substr($e->getMessage(), 0, 50);

            $body = '<html><body dir="rtl" style="font-family: Tahoma, Arial; padding: 20px;">';
            $body .= '<h2 style="color: #dc3545;">🚨 خطأ غير معالج</h2>';
            $body .= '<table style="border-collapse: collapse; width: 100%;">';

            $rows = [
                'النوع'      => get_class($e),
                'الرسالة'    => $e->getMessage(),
                'الملف'      => $e->getFile() . ':' . $e->getLine(),
                'URL'        => $_SERVER['REQUEST_URI'] ?? '',
                'الطريقة'    => $_SERVER['REQUEST_METHOD'] ?? '',
                'IP'         => $_SERVER['REMOTE_ADDR'] ?? '',
                'User Agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'الوقت'      => date('Y-m-d H:i:s'),
            ];

            foreach ($rows as $key => $value) {
                $body .= '<tr><td style="border: 1px solid #ddd; padding: 8px; background: #f8f9fa; font-weight: bold; width: 150px;">' . $key . '</td>';
                $body .= '<td style="border: 1px solid #ddd; padding: 8px;">' . htmlspecialchars($value) . '</td></tr>';
            }

            $body .= '</table>';

            // Stack trace
            $body .= '<h3 style="margin-top: 20px;">Stack Trace</h3>';
            $body .= '<pre style="background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; font-size: 12px;">' . htmlspecialchars($e->getTraceAsString()) . '</pre>';

            // Context
            if (!empty($context)) {
                $body .= '<h3 style="margin-top: 20px;">Context</h3>';
                $body .= '<pre style="background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; font-size: 12px;">' . htmlspecialchars(json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>';
            }

            $body .= '</body></html>';

            foreach ($this->notifyEmails as $email) {
                $mailer->send($email, $subject, $body);
            }
        } catch (\Throwable $mailError) {
            // تجاهل أخطاء البريد
            $this->logger->warning('Failed to send error alert email: ' . $mailError->getMessage());
        }
    }

    /**
     * تسجيل كـ global handler
     */
    public function register(): void
    {
        set_exception_handler(function (\Throwable $e) {
            $this->report($e);
            // عرض صفحة خطأ عامة
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=UTF-8');
            }
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>خطأ</title></head><body>'
               . '<h1>حدث خطأ غير متوقع</h1>'
               . '<p>نعتذر عن هذا الخطأ. تم إبلاغ الفريق.</p>'
               . '</body></html>';
        });

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            $this->report(new \ErrorException($message, 0, $severity, $file, $line));
            return false;
        });
    }
}
