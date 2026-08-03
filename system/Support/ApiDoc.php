<?php
/**
 * ApiDoc - مولّد توثيق OpenAPI/Swagger
 *
 * ميزات:
 * - توليد مواصفات OpenAPI 3.0 من annotations
 * - صفحة Swagger UI جاهزة
 * - دعم authentication schemes
 * - دعم response schemas
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class ApiDoc
{
    private array $info = [];
    private array $servers = [];
    private array $paths = [];
    private array $components = [];
    private array $securitySchemes = [];

    public function __construct()
    {
        $this->info = [
            'title'       => getenv('APP_NAME') ?: 'ZFast API',
            'version'     => '1.0.0',
            'description' => 'REST API Documentation',
        ];
    }

    /**
     * تعيين معلومات الـ API
     */
    public function setInfo(string $title, string $version, string $description = ''): self
    {
        $this->info = [
            'title'       => $title,
            'version'     => $version,
            'description' => $description,
        ];
        return $this;
    }

    /**
     * إضافة server
     */
    public function addServer(string $url, string $description = ''): self
    {
        $this->servers[] = [
            'url'         => $url,
            'description' => $description,
        ];
        return $this;
    }

    /**
     * إضافة endpoint
     *
     * @param string $path  مثل '/api/v1/posts'
     * @param string $method  GET, POST, PUT, DELETE
     * @param array $config
     */
    public function addEndpoint(string $path, string $method, array $config): self
    {
        $method = strtolower($method);

        if (!isset($this->paths[$path])) {
            $this->paths[$path] = [];
        }

        $endpoint = [
            'summary'     => $config['summary'] ?? '',
            'description' => $config['description'] ?? '',
            'operationId' => $config['operationId'] ?? ($method . str_replace('/', '_', $path)),
            'tags'        => $config['tags'] ?? ['default'],
            'parameters'  => $config['parameters'] ?? [],
            'responses'   => $config['responses'] ?? $this->defaultResponses(),
        ];

        if (isset($config['requestBody'])) {
            $endpoint['requestBody'] = $config['requestBody'];
        }

        if (isset($config['security'])) {
            $endpoint['security'] = $config['security'];
        }

        $this->paths[$path][$method] = $endpoint;

        return $this;
    }

    /**
     * إضافة Bearer auth scheme
     */
    public function addBearerAuth(): self
    {
        $this->securitySchemes['bearerAuth'] = [
            'type'         => 'http',
            'scheme'       => 'bearer',
            'bearerFormat' => 'JWT',
        ];
        return $this;
    }

    /**
     * إضافة API key auth
     */
    public function addApiKeyAuth(string $name = 'X-API-Key', string $in = 'header'): self
    {
        $this->securitySchemes['apiKey'] = [
            'type' => 'apiKey',
            'name' => $name,
            'in'   => $in,
        ];
        return $this;
    }

    /**
     * الردود الافتراضية
     */
    private function defaultResponses(): array
    {
        return [
            '200' => [
                'description' => 'Successful operation',
                'content' => [
                    'application/json' => [
                        'schema' => [
                            'type' => 'object',
                            'properties' => [
                                'success' => ['type' => 'boolean'],
                                'message' => ['type' => 'string'],
                                'data'    => ['type' => 'object'],
                            ],
                        ],
                    ],
                ],
            ],
            '400' => ['description' => 'Bad request'],
            '401' => ['description' => 'Unauthorized'],
            '404' => ['description' => 'Not found'],
            '500' => ['description' => 'Server error'],
        ];
    }

    /**
     * توليد مواصفات OpenAPI كـ array
     */
    public function toArray(): array
    {
        $spec = [
            'openapi' => '3.0.0',
            'info'    => $this->info,
            'paths'   => $this->paths,
        ];

        if (!empty($this->servers)) {
            $spec['servers'] = $this->servers;
        }

        if (!empty($this->securitySchemes)) {
            $spec['components'] = [
                'securitySchemes' => $this->securitySchemes,
            ];
        }

        return $spec;
    }

    /**
     * توليد JSON
     */
    public function toJson(int $options = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE): string
    {
        return json_encode($this->toArray(), $options);
    }

    /**
     * توليد صفحة Swagger UI كـ HTML
     *
     * @param string $specUrl  URL لجلب المواصفات (مثل '/api/docs/openapi.json')
     * @return string
     */
    public function renderSwaggerUi(string $specUrl = '/api/docs/openapi.json'): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Documentation - Swagger UI</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.9.0/swagger-ui.css">
    <style>
        body { margin: 0; }
        .topbar { display: none; }
    </style>
</head>
<body>
    <div id="swagger-ui"></div>
    <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.9.0/swagger-ui-bundle.js"></script>
    <script>
        window.onload = function() {
            window.ui = SwaggerUIBundle({
                url: "{$specUrl}",
                dom_id: '#swagger-ui',
                deepLinking: true,
                presets: [SwaggerUIBundle.presets.apis],
                layout: "BaseLayout",
            });
        };
    </script>
</body>
</html>
HTML;
    }

    /**
     * توليد مواصفات من ملف annotations
     *
     * @param string $routesFile  ملف المسارات
     * @return self
     */
    public function fromRoutes(string $routesFile): self
    {
        // قراءة ملف routes واستخراج endpoints
        if (!is_file($routesFile)) {
            return $this;
        }

        $content = file_get_contents($routesFile);
        if ($content === false) return $this;

        // استخراج مسارات API
        $pattern = '/\\$(\w+)->(\w+)\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*\[([^]]+)\]/';
        if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $method = strtoupper($match[2]);
                $path = $match[3];
                $controller = $match[4];

                if (str_starts_with($path, '/api')) {
                    $this->addEndpoint($path, $method, [
                        'summary' => "{$method} {$path}",
                        'tags'    => ['API'],
                    ]);
                }
            }
        }

        return $this;
    }
}
