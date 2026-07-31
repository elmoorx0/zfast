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
     * رموز الحالة الشائعة
     */
    private const STATUS_TEXTS = [
        100 => 'Continue', 101 => 'Switching Protocols',
        200 => 'OK', 201 => 'Created', 202 => 'Accepted', 204 => 'No Content',
        301 => 'Moved Permanently', 302 => 'Found', 304 => 'Not Modified',
        400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden',
        404 => 'Not Found', 405 => 'Method Not Allowed', 419 => 'Authentication Timeout',
        422 => 'Unprocessable Entity', 429 => 'Too Many Requests',
        500 => 'Internal Server Error', 502 => 'Bad Gateway', 503 => 'Service Unavailable',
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
        return new self(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $status, $headers);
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

    public static function notFound(string $message = 'Not Found'): self
    {
        return new self($message, 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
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
            header("HTTP/1.1 {$this->status} {$text}", true, $this->status);

            // إرسال headers
            foreach ($this->headers as $key => $value) {
                header("{$key}: {$value}", true);
            }
        }

        echo $this->content;

        $this->sent = true;
    }

    /**
     * إرسال استجابة فارغة (للعمليات الخفيفة)
     */
    public static function empty(int $status = 204): self
    {
        return new self('', $status);
    }
}
