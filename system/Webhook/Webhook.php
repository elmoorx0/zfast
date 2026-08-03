<?php
/**
 * Webhook - نظام Webhooks (إرسال واستقبال)
 *
 * @package ZFast\System\Webhook
 */

namespace ZFast\System\Webhook;

use ZFast\System\Http\HttpClient;
use ZFast\System\Queue\Queue;
use ZFast\System\Support\EventDispatcher;
use Exception;

final class Webhook
{
    private string $signingSecret;
    private HttpClient $httpClient;
    private static ?Webhook $instance = null;

    public function __construct(?string $secret = null)
    {
        $this->signingSecret = $secret ?: (getenv('WEBHOOK_SECRET') ?: 'zfast-webhook-secret');
        $this->httpClient = new HttpClient();
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * إرسال webhook فوراً
     */
    public function send(string $url, string $event, array $payload): WebhookResponse
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $signature = $this->sign($body);

        $headers = [
            'Content-Type'        => 'application/json',
            'X-Webhook-Event'     => $event,
            'X-Webhook-Signature' => $signature,
            'X-Webhook-Timestamp' => (string)time(),
        ];

        try {
            $response = $this->httpClient
                ->withHeaders($headers)
                ->timeout(30)
                ->post($url, $payload);

            $this->log($url, $event, $payload, $response->statusCode, $response->body, true);

            return new WebhookResponse(
                $response->statusCode,
                $response->body,
                true,
                null
            );
        } catch (Exception $e) {
            $this->log($url, $event, $payload, 0, $e->getMessage(), false);

            return new WebhookResponse(0, $e->getMessage(), false, $e->getMessage());
        }
    }

    /**
     * إرسال webhook عبر Queue (غير متزامن)
     */
    public function sendAsync(string $url, string $event, array $payload): string
    {
        return Queue::getInstance()->push(SendWebhookJob::class, [
            'url'     => $url,
            'event'   => $event,
            'payload' => $payload,
            'secret'  => $this->signingSecret,
        ]);
    }

    /**
     * توقيع payload بـ HMAC-SHA256
     */
    public function sign(string $body): string
    {
        return 'sha256=' . hash_hmac('sha256', $body, $this->signingSecret);
    }

    /**
     * التحقق من توقيع webhook وارد
     */
    public function verify(string $body, string $signature): bool
    {
        $expected = $this->sign($body);
        return hash_equals($expected, $signature);
    }

    /**
     * معالجة webhook وارد
     */
    public function handleIncoming(string $body, string $signature, string $event): array
    {
        if (!$this->verify($body, $signature)) {
            return ['valid' => false, 'payload' => null, 'error' => 'Invalid signature'];
        }

        $payload = json_decode($body, true);
        if (!is_array($payload)) {
            return ['valid' => false, 'payload' => null, 'error' => 'Invalid JSON payload'];
        }

        EventDispatcher::getInstance()->dispatch('webhook.' . $event, $payload);

        return ['valid' => true, 'payload' => $payload, 'error' => null];
    }

    /**
     * تسجيل الـ webhook في ملف
     */
    private function log(string $url, string $event, array $payload, int $statusCode, string $response, bool $success): void
    {
        $logFile = dirname(__DIR__, 3) . '/storage/logs/webhooks.log';
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $entry = json_encode([
            'timestamp'  => date('Y-m-d H:i:s'),
            'url'        => $url,
            'event'      => $event,
            'payload'    => $payload,
            'status'     => $statusCode,
            'response'   => substr($response, 0, 1000),
            'success'    => $success,
        ], JSON_UNESCAPED_UNICODE) . "\n";

        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    /**
     * عرض آخر N webhook من السجل
     */
    public function recent(int $limit = 20): array
    {
        $logFile = dirname(__DIR__, 3) . '/storage/logs/webhooks.log';
        if (!is_file($logFile)) return [];

        $content = file_get_contents($logFile);
        if ($content === false) return [];

        $lines = array_filter(explode("\n", $content));
        $lines = array_slice(array_reverse($lines), 0, $limit);

        $result = [];
        foreach ($lines as $line) {
            $data = json_decode($line, true);
            if (is_array($data)) {
                $result[] = $data;
            }
        }

        return $result;
    }
}

/**
 * WebhookResponse - استجابة webhook
 */
final class WebhookResponse
{
    public readonly int $statusCode;
    public readonly string $body;
    public readonly bool $success;
    public readonly ?string $error;

    public function __construct(int $statusCode, string $body, bool $success, ?string $error)
    {
        $this->statusCode = $statusCode;
        $this->body       = $body;
        $this->success    = $success;
        $this->error      = $error;
    }
}

/**
 * SendWebhookJob - Job لإرسال webhook عبر Queue
 */
class SendWebhookJob
{
    public function handle(array $data): void
    {
        $webhook = new Webhook($data['secret'] ?? null);
        $webhook->send($data['url'], $data['event'], $data['payload']);
    }
}

if (!function_exists('webhook')) {
    function webhook(): Webhook
    {
        return Webhook::getInstance();
    }
}
