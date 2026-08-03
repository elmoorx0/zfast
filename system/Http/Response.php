<?php
/**
 * Response - تمثيل استجابة HTTP الصادرة
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

final class Response
{
    private string $content;
    private int    $status;
    private array  $headers;
    private bool   $sent = false;

    /**
     * هل الاستجابة stream؟
     */
    private bool $isStream = false;

    /**
     * callback للاستجابة stream
     * @var callable|null
     */
    private $streamCallback = null;

    /**
     * رموز الحالة الشائعة
     */
    private const STATUS_TEXTS = [
        100 => 'Continue', 101 => 'Switching Protocols',
        200 => 'OK', 201 => 'Created', 202 => 'Accepted', 203 => 'Non-Authoritative Information',
        204 => 'No Content', 205 => 'Reset Content', 206 => 'Partial Content',
        300 => 'Multiple Choices', 301 => 'Moved Permanently', 302 => 'Found',
        303 => 'See Other', 304 => 'Not Modified', 307 => 'Temporary Redirect', 308 => 'Permanent Redirect',
        400 => 'Bad Request', 401 => 'Unauthorized', 402 => 'Payment Required', 403 => 'Forbidden',
        404 => 'Not Found', 405 => 'Method Not Allowed', 406 => 'Not Acceptable',
        409 => 'Conflict', 410 => 'Gone', 418 => 'I\'m a teapot',
        419 => 'Authentication Timeout', 422 => 'Unprocessable Entity',
        429 => 'Too Many Requests',
        500 => 'Internal Server Error', 501 => 'Not Implemented',
        502 => 'Bad Gateway', 503 => 'Service Unavailable', 504 => 'Gateway Timeout',
    ];

    public function __construct(string $content = '', int $status = 200, array $headers = [])
    {
        $this->content = $content;
        $this->status  = $status;
        $this->headers = $headers;
    }

    public static function json(mixed $data, int $status = 200, array $headers = []): self
    {
        $headers['Content-Type'] = 'application/json; charset=UTF-8';
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // التحقق من فشل json_encode
        if ($json === false) {
            return new self(
                json_encode(['error' => 'JSON encoding failed', 'message' => json_last_error_msg()]),
                500,
                ['Content-Type' => 'application/json; charset=UTF-8']
            );
        }

        return new self($json, $status, $headers);
    }

    public static function html(string $html, int $status = 200, array $headers = []): self
    {
        $headers['Content-Type'] = 'text/html; charset=UTF-8';
        return new self($html, $status, $headers);
    }

    public static function text(string $text, int $status = 200, array $headers = []): self
    {
        $headers['Content-Type'] = 'text/plain; charset=UTF-8';
        return new self($text, $status, $headers);
    }

    public static function redirect(string $url, int $status = 302): self
    {
        return new self('', $status, ['Location' => $url]);
    }

    /**
     * redirect دائم (301)
     */
    public static function redirectPermanent(string $url): self
    {
        return self::redirect($url, 301);
    }

    /**
     * redirect مع طريقة HTTP محفوظة (307 / 308)
     */
    public static function redirectWithMethod(string $url, int $status = 307): self
    {
        return self::redirect($url, $status);
    }

    public static function notFound(string $message = 'Not Found'): self
    {
        return new self($message, 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * تنزيل ملف (File Download)
     *
     * @param string $filePath  مسار الملف
     * @param string|null $downloadName  اسم الملف عند التنزيل (null = الاسم الأصلي)
     * @param array $headers  headers إضافية
     * @return self
     */
    public static function download(string $filePath, ?string $downloadName = null, array $headers = []): self
    {
        if (!is_file($filePath)) {
            return self::notFound('File not found');
        }

        $filename = $downloadName ?? basename($filePath);
        $content = file_get_contents($filePath);

        $headers['Content-Type'] = mime_content_type($filePath) ?: 'application/octet-stream';
        $headers['Content-Disposition'] = 'attachment; filename="' . $filename . '"';
        $headers['Content-Length'] = (string)filesize($filePath);
        $headers['Cache-Control'] = 'no-store, no-cache, must-revalidate';
        $headers['Pragma'] = 'no-cache';

        return new self($content ?: '', 200, $headers);
    }

    /**
     * تنزيل inline (عرض في المتصفح)
     */
    public static function inline(string $filePath, array $headers = []): self
    {
        if (!is_file($filePath)) {
            return self::notFound('File not found');
        }

        $filename = basename($filePath);
        $content = file_get_contents($filePath);

        $headers['Content-Type'] = mime_content_type($filePath) ?: 'application/octet-stream';
        $headers['Content-Disposition'] = 'inline; filename="' . $filename . '"';
        $headers['Content-Length'] = (string)filesize($filePath);

        return new self($content ?: '', 200, $headers);
    }

    /**
     * استجابة Stream (للملفات الكبيرة أو الـ SSE)
     *
     * @param callable $callback  دالة تُخرج المحتوى
     * @param int $status
     * @param array $headers
     * @return self
     */
    public static function stream(callable $callback, int $status = 200, array $headers = []): self
    {
        // للـ stream نحتاج لتجاوز الـ send العادي
        // نبني Response فارغ ونضيف flag للـ stream
        $response = new self('', $status, $headers);
        $response->isStream = true;
        $response->streamCallback = $callback;
        return $response;
    }

    /**
     * استجابة CSV
     *
     * @param array $data  بيانات CSV
     * @param string $filename
     * @return self
     */
    public static function csv(array $data, string $filename = 'export.csv'): self
    {
        $output = fopen('php://temp', 'r+');

        foreach ($data as $row) {
            fputcsv($output, (array)$row);
        }

        rewind($output);
        $content = stream_get_contents($output);
        fclose($output);

        return new self($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string)strlen($content),
        ]);
    }

    /**
     * استجابة XML
     */
    public static function xml(string $xml, int $status = 200, array $headers = []): self
    {
        $headers['Content-Type'] = 'application/xml; charset=UTF-8';
        return new self($xml, $status, $headers);
    }

    /**
     * استجابة View (HTML من template)
     *
     * @param string $template
     * @param array $data
     * @param int $status
     * @return self
     */
    public static function view(string $template, array $data = [], int $status = 200): self
    {
        // استخدام helper view()
        if (function_exists('view')) {
            return view($template, $data, $status);
        }
        return self::html('View not found: ' . htmlspecialchars($template), 500);
    }

    /**
     * استجابة No Content (204)
     */
    public static function noContent(): self
    {
        return new self('', 204);
    }

    /**
     * استجابة "Method Not Allowed" مع Allow header
     *
     * @param array<int, string> $allowedMethods
     */
    public static function methodNotAllowed(array $allowedMethods): self
    {
        return new self(
            'Method Not Allowed',
            405,
            [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Allow'        => implode(', ', $allowedMethods),
            ]
        );
    }

    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * الحصول على headers
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function header(string $key, string $value): self
    {
        $this->headers[$key] = $value;
        return $this;
    }

    public function withHeader(string $key, string $value): self
    {
        return $this->header($key, $value);
    }

    public function withHeaders(array $headers): self
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    public function withStatus(int $status): self
    {
        $this->status = $status;
        return $this;
    }

    /**
     * إضافة cookie لللاستجابة
     *
     * @param string      $name
     * @param string      $value
     * @param int         $expires   timestamp
     * @param string      $path
     * @param string      $domain
     * @param bool        $secure
     * @param bool        $httpOnly
     * @param string|null $sameSite  'Lax', 'Strict', 'None'
     */
    public function withCookie(
        string $name,
        string $value,
        int $expires = 0,
        string $path = '/',
        string $domain = '',
        bool $secure = false,
        bool $httpOnly = true,
        ?string $sameSite = 'Lax'
    ): self {
        $cookieStr = "{$name}={$value}";
        if ($expires > 0) $cookieStr .= "; Expires=" . gmdate('D, d M Y H:i:s T', $expires);
        if ($path !== '') $cookieStr .= "; Path={$path}";
        if ($domain !== '') $cookieStr .= "; Domain={$domain}";
        if ($secure) $cookieStr .= "; Secure";
        if ($httpOnly) $cookieStr .= "; HttpOnly";
        if ($sameSite !== null) $cookieStr .= "; SameSite={$sameSite}";

        $this->headers['Set-Cookie'] = $cookieStr;
        return $this;
    }

    /**
     * إرسال الاستجابة للعميل
     */
    public function send(): void
    {
        if ($this->sent) {
            return;
        }

        if (!headers_sent()) {
            // إرسال status code
            $text = self::STATUS_TEXTS[$this->status] ?? 'Unknown';

            // دعم HTTP/2
            $protocol = $_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1';
            if (str_starts_with($protocol, 'HTTP/2')) {
                header("{$protocol} {$this->status} {$text}", true, $this->status);
            } else {
                header("HTTP/1.1 {$this->status} {$text}", true, $this->status);
            }

            // إرسال headers
            foreach ($this->headers as $key => $value) {
                // دعم headers متعددة بنفس الاسم (مثل Set-Cookie)
                if (is_array($value)) {
                    foreach ($value as $v) {
                        header("{$key}: {$v}", false);
                    }
                } else {
                    header("{$key}: {$value}", true);
                }
            }
        }

        // HEAD requests لا يجب أن تحتوي body
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        if ($method === 'HEAD' || $this->status === 204 || $this->status === 304) {
            // لا body
        } elseif ($this->isStream && $this->streamCallback !== null) {
            // Stream response - تنفيذ callback التي تُخرج المحتوى تدريجياً
            ($this->streamCallback)();
        } else {
            echo $this->content;
        }

        $this->sent = true;
    }

    /**
     * إرسال استجابة فارغة (للعمليات الخفيفة)
     */
    public static function empty(int $status = 204): self
    {
        return new self('', $status);
    }

    /**
     * هل تم إرسال الاستجابة؟
     */
    public function isSent(): bool
    {
        return $this->sent;
    }

    /**
     * الحصول على نص رمز الحالة
     */
    public static function statusText(int $status): string
    {
        return self::STATUS_TEXTS[$status] ?? 'Unknown';
    }
}
