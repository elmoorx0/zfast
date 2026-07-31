<?php
/**
 * HttpClient - عميل HTTP خفيف (بدون cURL dependency قوية)
 *
 * ميزات:
 * - GET, POST, PUT, DELETE, PATCH
 * - دعم JSON body
 * - دعم form data
 * - دعم headers مخصصة
 * - دعم timeout
 * - دعم basic auth
 * - يعتمد على cURL إن وُجد، وإلا stream context
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

use Exception;

final class HttpClient
{
    private string $baseUrl = '';
    private array  $headers = [];
    private int    $timeout = 30;
    private ?string $basicAuth = null;
    private bool   $verifySsl = true;
    private ?string $userAgent = 'ZFast-HttpClient/1.0';

    public function __construct(string $baseUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * تعيين base URL
     */
    public function baseUrl(string $url): self
    {
        $this->baseUrl = rtrim($url, '/');
        return $this;
    }

    /**
     * تعيين header
     */
    public function withHeader(string $key, string $value): self
    {
        $this->headers[$key] = $value;
        return $this;
    }

    /**
     * تعيين عدة headers
     */
    public function withHeaders(array $headers): self
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    /**
     * تعيين Bearer token
     */
    public function withToken(string $token): self
    {
        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    /**
     * تعيين Basic Auth
     */
    public function withBasicAuth(string $username, string $password): self
    {
        $this->basicAuth = base64_encode("{$username}:{$password}");
        return $this;
    }

    /**
     * تعيين timeout بالثواني
     */
    public function timeout(int $seconds): self
    {
        $this->timeout = $seconds;
        return $this;
    }

    /**
     * تعطيل/تفعيل SSL verification
     */
    public function withoutSslVerification(): self
    {
        $this->verifySsl = false;
        return $this;
    }

    /**
     * تعيين User-Agent
     */
    public function userAgent(string $ua): self
    {
        $this->userAgent = $ua;
        return $this;
    }

    /**
     * GET request
     */
    public function get(string $endpoint, array $query = []): HttpClientResponse
    {
        $url = $this->buildUrl($endpoint, $query);
        return $this->request('GET', $url);
    }

    /**
     * POST request
     */
    public function post(string $endpoint, mixed $data = null, array $query = []): HttpClientResponse
    {
        $url = $this->buildUrl($endpoint, $query);
        return $this->request('POST', $url, $data);
    }

    /**
     * PUT request
     */
    public function put(string $endpoint, mixed $data = null, array $query = []): HttpClientResponse
    {
        $url = $this->buildUrl($endpoint, $query);
        return $this->request('PUT', $url, $data);
    }

    /**
     * PATCH request
     */
    public function patch(string $endpoint, mixed $data = null, array $query = []): HttpClientResponse
    {
        $url = $this->buildUrl($endpoint, $query);
        return $this->request('PATCH', $url, $data);
    }

    /**
     * DELETE request
     */
    public function delete(string $endpoint, array $query = []): HttpClientResponse
    {
        $url = $this->buildUrl($endpoint, $query);
        return $this->request('DELETE', $url);
    }

    /**
     * تنفيذ الطلب
     */
    private function request(string $method, string $url, mixed $data = null): HttpClientResponse
    {
        $headers = $this->headers;

        if ($this->userAgent) {
            $headers['User-Agent'] = $this->userAgent;
        }

        if ($this->basicAuth) {
            $headers['Authorization'] = 'Basic ' . $this->basicAuth;
        }

        $body = null;

        if ($data !== null) {
            if (is_array($data) && isset($data[0])) {
                // array غير ترابطية = JSON
                $body = json_encode($data, JSON_UNESCAPED_UNICODE);
                $headers['Content-Type'] = 'application/json';
            } elseif (is_array($data)) {
                // array ترابطية = form data (إذا لم يحدد Content-Type)
                if (!isset($headers['Content-Type'])) {
                    $body = http_build_query($data);
                    $headers['Content-Type'] = 'application/x-www-form-urlencoded';
                } else {
                    $body = json_encode($data, JSON_UNESCAPED_UNICODE);
                }
            } else {
                $body = (string)$data;
            }
        }

        // تنفيذ عبر cURL أو stream
        if (function_exists('curl_init')) {
            return $this->curlRequest($method, $url, $headers, $body);
        }

        return $this->streamRequest($method, $url, $headers, $body);
    }

    /**
     * طلب عبر cURL
     */
    private function curlRequest(string $method, string $url, array $headers, ?string $body): HttpClientResponse
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $this->formatHeaders($headers),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception("HTTP request failed: {$error}");
        }

        return new HttpClientResponse($statusCode, $response, $headers);
    }

    /**
     * طلب عبر stream context (fallback)
     */
    private function streamRequest(string $method, string $url, array $headers, ?string $body): HttpClientResponse
    {
        $contextOptions = [
            'http' => [
                'method'        => $method,
                'header'        => $this->formatHeaders($headers, "\r\n"),
                'timeout'       => $this->timeout,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer'      => $this->verifySsl,
                'verify_peer_name' => $this->verifySsl,
            ],
        ];

        if ($body !== null) {
            $contextOptions['http']['content'] = $body;
        }

        $context = stream_context_create($contextOptions);
        $response = @file_get_contents($url, false, $context);

        // استخراج status code من $http_response_header
        $statusCode = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            if (preg_match('/HTTP\/[\d.]+\s+(\d+)/', $http_response_header[0], $matches)) {
                $statusCode = (int)$matches[1];
            }
        }

        if ($response === false && $statusCode === 0) {
            throw new Exception("HTTP request failed: " . error_get_last()['message'] ?? 'Unknown error');
        }

        return new HttpClientResponse($statusCode, $response ?: '', $headers);
    }

    /**
     * بناء URL مع query params
     */
    private function buildUrl(string $endpoint, array $query = []): string
    {
        $url = $this->baseUrl
            ? $this->baseUrl . '/' . ltrim($endpoint, '/')
            : $endpoint;

        if (!empty($query)) {
            $queryString = http_build_query($query);
            $url .= (str_contains($url, '?') ? '&' : '?') . $queryString;
        }

        return $url;
    }

    /**
     * تنسيق headers لمصفوفة نصية
     */
    private function formatHeaders(array $headers, string $glue = "\n"): array
    {
        $formatted = [];
        foreach ($headers as $key => $value) {
            $formatted[] = "{$key}: {$value}";
        }
        return $formatted;
    }
}

/**
 * HttpClientResponse - استجابة HTTP
 */
final class HttpClientResponse
{
    public readonly int $statusCode;
    public readonly string $body;
    public readonly array $headers;
    private ?array $jsonCache = null;

    public function __construct(int $statusCode, string $body, array $headers = [])
    {
        $this->statusCode = $statusCode;
        $this->body       = $body;
        $this->headers    = $headers;
    }

    /**
     * هل الطلب ناجح؟ (2xx)
     */
    public function successful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    /**
     * هل فشل؟
     */
    public function failed(): bool
    {
        return !$this->successful();
    }

    /**
     * تحويل body إلى JSON
     */
    public function json(): ?array
    {
        if ($this->jsonCache !== null) return $this->jsonCache;
        $data = json_decode($this->body, true);
        return $this->jsonCache = is_array($data) ? $data : null;
    }

    /**
     * الحصول على قيمة من JSON
     */
    public function jsonGet(string $key, mixed $default = null): mixed
    {
        $json = $this->json();
        return $json[$key] ?? $default;
    }

    /**
     * التحويل إلى نص
     */
    public function text(): string
    {
        return $this->body;
    }

    /**
     * التحقق من وجود نص في body
     */
    public function contains(string $needle): bool
    {
        return str_contains($this->body, $needle);
    }
}
