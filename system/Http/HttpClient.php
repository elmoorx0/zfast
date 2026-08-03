<?php
/**
 * HttpClient - عميل HTTP خفيف (بدون cURL dependency قوية)
 *
 * ميزات:
 * - GET, POST, PUT, DELETE, PATCH, HEAD, OPTIONS
 * - دعم JSON body, form data, multipart
 * - دعم headers مخصصة
 * - دعم timeout
 * - دعم basic auth و bearer token
 * - دعم cookies
 * - يعتمد على cURL إن وُجد، وإلا stream context
 * - دعم retry على الفشل
 * - دعم async-ish (عبر Promise-like pattern)
 *
 * @package ZFast\System\Http
 */

namespace ZFast\System\Http;

use Exception;
use RuntimeException;

final class HttpClient
{
    private string $baseUrl = '';
    private array  $headers = [];
    private int    $timeout = 30;
    private ?string $basicAuth = null;
    private ?string $bearerToken = null;
    private bool   $verifySsl = true;
    private ?string $userAgent = 'ZFast-HttpClient/1.1';
    private int    $maxRedirects = 5;
    private ?string $cookieFile = null;
    private array  $retryConfig = ['times' => 0, 'delay' => 100];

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
    public function withToken(string $token, string $type = 'Bearer'): self
    {
        $this->bearerToken = $type . ' ' . $token;
        return $this;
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
        $this->timeout = max(1, $seconds);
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
     * تعيين max redirects
     */
    public function maxRedirects(int $max): self
    {
        $this->maxRedirects = max(0, $max);
        return $this;
    }

    /**
     * تفعيل cookies (file-based)
     */
    public function withCookies(string $cookieFile): self
    {
        $this->cookieFile = $cookieFile;
        return $this;
    }

    /**
     * تفعيل retry على الفشل
     *
     * @param int $times    عدد المحاولات
     * @param int $delayMs  التأخير بين المحاولات (milliseconds)
     */
    public function retry(int $times, int $delayMs = 100): self
    {
        $this->retryConfig = ['times' => max(0, $times), 'delay' => max(0, $delayMs)];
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
     *
     * @param string $endpoint
     * @param mixed  $data     array (form/json), string (raw)
     * @param array  $query
     * @return HttpClientResponse
     */
    public function post(string $endpoint, mixed $data = null, array $query = []): HttpClientResponse
    {
        $url = $this->buildUrl($endpoint, $query);
        return $this->request('POST', $url, $data);
    }

    /**
     * POST JSON request
     */
    public function postJson(string $endpoint, mixed $data = null, array $query = []): HttpClientResponse
    {
        return $this->withHeader('Content-Type', 'application/json')
            ->post($endpoint, $data !== null ? json_encode($data, JSON_UNESCAPED_UNICODE) : null, $query);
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
     * PUT JSON request
     */
    public function putJson(string $endpoint, mixed $data = null, array $query = []): HttpClientResponse
    {
        return $this->withHeader('Content-Type', 'application/json')
            ->put($endpoint, $data !== null ? json_encode($data, JSON_UNESCAPED_UNICODE) : null, $query);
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
     * HEAD request
     */
    public function head(string $endpoint, array $query = []): HttpClientResponse
    {
        $url = $this->buildUrl($endpoint, $query);
        return $this->request('HEAD', $url);
    }

    /**
     * OPTIONS request
     */
    public function options(string $endpoint, array $query = []): HttpClientResponse
    {
        $url = $this->buildUrl($endpoint, $query);
        return $this->request('OPTIONS', $url);
    }

    /**
     * تنفيذ الطلب (مع retry)
     */
    private function request(string $method, string $url, mixed $data = null): HttpClientResponse
    {
        $attempts = 0;
        $maxAttempts = $this->retryConfig['times'] + 1;
        $delay = $this->retryConfig['delay'];

        while (true) {
            $attempts++;
            try {
                return $this->executeRequest($method, $url, $data);
            } catch (Exception $e) {
                if ($attempts >= $maxAttempts) {
                    throw $e;
                }
                // انتظار قبل المحاولة التالية
                if ($delay > 0) {
                    usleep($delay * 1000);
                }
            }
        }
    }

    /**
     * تنفيذ طلب HTTP واحد
     */
    private function executeRequest(string $method, string $url, mixed $data = null): HttpClientResponse
    {
        $headers = $this->headers;

        if ($this->userAgent) {
            $headers['User-Agent'] = $this->userAgent;
        }

        if ($this->bearerToken) {
            $headers['Authorization'] = $this->bearerToken;
        } elseif ($this->basicAuth) {
            $headers['Authorization'] = 'Basic ' . $this->basicAuth;
        }

        $body = null;
        $contentType = $headers['Content-Type'] ?? null;

        if ($data !== null) {
            if (is_string($data)) {
                // raw string
                $body = $data;
                if (!isset($headers['Content-Type'])) {
                    $headers['Content-Type'] = 'text/plain';
                }
            } elseif (is_array($data)) {
                // إذا كان Content-Type هو application/json، نحوّل لـ JSON
                if ($contentType && stripos($contentType, 'application/json') !== false) {
                    $body = json_encode($data, JSON_UNESCAPED_UNICODE);
                } elseif (isset($data[0]) || array_is_list($data)) {
                    // array غير ترابطية = JSON افتراضياً
                    $body = json_encode($data, JSON_UNESCAPED_UNICODE);
                    $headers['Content-Type'] = 'application/json';
                } else {
                    // array ترابطية = form data
                    $body = http_build_query($data);
                    $headers['Content-Type'] = 'application/x-www-form-urlencoded';
                }
            } elseif (is_object($data) && method_exists($data, '__toString')) {
                $body = (string)$data;
            } else {
                $body = json_encode($data, JSON_UNESCAPED_UNICODE);
                $headers['Content-Type'] = 'application/json';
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

        $options = [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $this->formatHeadersArray($headers),
            CURLOPT_FOLLOWLOCATION => $this->maxRedirects > 0,
            CURLOPT_MAXREDIRS      => $this->maxRedirects,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
            CURLOPT_HEADER         => true,  // نريد headers في الاستجابة
        ];

        if ($this->cookieFile) {
            $options[CURLOPT_COOKIEJAR]  = $this->cookieFile;
            $options[CURLOPT_COOKIEFILE] = $this->cookieFile;
        }

        if ($body !== null && in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        // HEAD requests يجب ألا تحتوي body
        if ($method === 'HEAD') {
            $options[CURLOPT_NOBODY] = true;
            $options[CURLOPT_HEADER] = true;
        }

        curl_setopt_array($ch, $options);

        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException("HTTP request failed: {$error}");
        }

        // فصل headers عن body
        $responseHeaders = $this->parseResponseHeaders(substr($response, 0, $headerSize));
        $responseBody = substr($response, $headerSize);

        return new HttpClientResponse($statusCode, $responseBody, $responseHeaders);
    }

    /**
     * طلب عبر stream context (fallback)
     */
    private function streamRequest(string $method, string $url, array $headers, ?string $body): HttpClientResponse
    {
        $contextOptions = [
            'http' => [
                'method'        => $method,
                'header'        => implode("\r\n", $this->formatHeadersArray($headers)),
                'timeout'       => $this->timeout,
                'ignore_errors' => true,
                'follow_location' => $this->maxRedirects > 0 ? 1 : 0,
                'max_redirects' => $this->maxRedirects + 1,
            ],
            'ssl' => [
                'verify_peer'      => $this->verifySsl,
                'verify_peer_name' => $this->verifySsl,
            ],
        ];

        if ($body !== null && in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $contextOptions['http']['content'] = $body;
        }

        $context = stream_context_create($contextOptions);
        $response = @file_get_contents($url, false, $context);

        // استخراج status code و response headers من $http_response_header
        $statusCode = 0;
        $responseHeaders = [];

        if (isset($http_response_header) && is_array($http_response_header)) {
            // أول سطر يحوي status line
            if (preg_match('/HTTP\/[\d.]+\s+(\d+)/', $http_response_header[0] ?? '', $matches)) {
                $statusCode = (int)$matches[1];
            }

            // باقي الأسطر هي headers
            for ($i = 1; $i < count($http_response_header); $i++) {
                $line = $http_response_header[$i];
                if (str_contains($line, ':')) {
                    [$key, $value] = explode(':', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    if (isset($responseHeaders[$key])) {
                        // header متكرر (مثل Set-Cookie)
                        if (!is_array($responseHeaders[$key])) {
                            $responseHeaders[$key] = [$responseHeaders[$key]];
                        }
                        $responseHeaders[$key][] = $value;
                    } else {
                        $responseHeaders[$key] = $value;
                    }
                }
            }
        }

        if ($response === false && $statusCode === 0) {
            $error = error_get_last();
            $errorMsg = $error['message'] ?? 'Unknown error';
            throw new RuntimeException("HTTP request failed: {$errorMsg}");
        }

        return new HttpClientResponse($statusCode, $response ?: '', $responseHeaders);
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
     * تنسيق headers لمصفوفة نصية (لـ cURL)
     *
     * @return array<int, string>
     */
    private function formatHeadersArray(array $headers): array
    {
        $formatted = [];
        foreach ($headers as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $v) {
                    $formatted[] = "{$key}: {$v}";
                }
            } else {
                $formatted[] = "{$key}: {$value}";
            }
        }
        return $formatted;
    }

    /**
     * تحليل headers الخام من cURL response
     *
     * @return array<string, string|array>
     */
    private function parseResponseHeaders(string $rawHeaders): array
    {
        $headers = [];
        $lines = explode("\r\n", $rawHeaders);

        foreach ($lines as $line) {
            if (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $key = trim($key);
                $value = trim($value);

                if (isset($headers[$key])) {
                    // header متكرر
                    if (!is_array($headers[$key])) {
                        $headers[$key] = [$headers[$key]];
                    }
                    $headers[$key][] = $value;
                } else {
                    $headers[$key] = $value;
                }
            }
        }

        return $headers;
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
     * هل هو redirect؟ (3xx)
     */
    public function redirect(): bool
    {
        return $this->statusCode >= 300 && $this->statusCode < 400;
    }

    /**
     * هل هو خطأ عميل؟ (4xx)
     */
    public function clientError(): bool
    {
        return $this->statusCode >= 400 && $this->statusCode < 500;
    }

    /**
     * هل هو خطأ خادم؟ (5xx)
     */
    public function serverError(): bool
    {
        return $this->statusCode >= 500;
    }

    /**
     * هل status code يساوي القيمة المعطاة؟
     */
    public function status(int $code): bool
    {
        return $this->statusCode === $code;
    }

    /**
     * هل status code ضمن القائمة؟
     */
    public function statusIn(array $codes): bool
    {
        return in_array($this->statusCode, $codes, true);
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
     * الحصول على قيمة من JSON (dot notation)
     *
     * @param string $key     مثل 'data.user.id' أو 'user.name'
     * @param mixed  $default
     * @return mixed
     */
    public function jsonGet(string $key, mixed $default = null): mixed
    {
        $json = $this->json();
        if ($json === null) return $default;

        // dot notation
        if (str_contains($key, '.')) {
            $keys = explode('.', $key);
            $value = $json;
            foreach ($keys as $k) {
                if (!is_array($value) || !array_key_exists($k, $value)) {
                    return $default;
                }
                $value = $value[$k];
            }
            return $value;
        }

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

    /**
     * الحصول على header من الاستجابة
     */
    public function header(string $key, ?string $default = null): ?string
    {
        // case-insensitive search
        foreach ($this->headers as $name => $value) {
            if (strcasecmp($name, $key) === 0) {
                return is_array($value) ? ($value[0] ?? null) : $value;
            }
        }
        return $default;
    }

    /**
     * الحصول على content type
     */
    public function contentType(): ?string
    {
        return $this->header('Content-Type');
    }

    /**
     * هل الاستجابة JSON؟
     */
    public function isJson(): bool
    {
        $ct = $this->contentType() ?? '';
        return str_contains(strtolower($ct), 'application/json');
    }

    /**
     * هل الاستجابة HTML؟
     */
    public function isHtml(): bool
    {
        $ct = $this->contentType() ?? '';
        return str_contains(strtolower($ct), 'text/html');
    }

    /**
     * تحويل إلى نص (لـ debugging)
     */
    public function __toString(): string
    {
        return "HTTP {$this->statusCode}\n\n" . substr($this->body, 0, 500);
    }

    /**
     * Throw exception إذا فشل الطلب
     *
     * @throws RuntimeException
     */
    public function throw(): self
    {
        if ($this->failed()) {
            throw new RuntimeException(
                "HTTP request failed with status {$this->statusCode}: " . substr($this->body, 0, 200)
            );
        }
        return $this;
    }

    /**
     * تنفيذ callback إذا نجح الطلب
     */
    public function onSuccess(callable $callback): self
    {
        if ($this->successful()) {
            $callback($this);
        }
        return $this;
    }

    /**
     * تنفيذ callback إذا فشل الطلب
     */
    public function onFailure(callable $callback): self
    {
        if ($this->failed()) {
            $callback($this);
        }
        return $this;
    }
}
