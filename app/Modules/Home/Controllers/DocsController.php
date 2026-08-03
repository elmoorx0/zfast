<?php
/**
 * DocsController - API Documentation
 * Serves a beautiful interactive API documentation page
 *
 * @package App\Modules\Home\Controllers
 */

namespace App\Modules\Home\Controllers;

use ZFast\System\Http\Request;
use ZFast\System\Http\Response;

class DocsController
{
    /**
     * GET /docs — Interactive API documentation page
     */
    public function index(Request $request, array $params): Response
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ZFast API v1.1.0 — Documentation</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',Tahoma,Arial,sans-serif;background:#0f172a;color:#e2e8f0;line-height:1.6;}
.container{max-width:1200px;margin:0 auto;padding:2rem 1rem;}
header{text-align:center;padding:3rem 1rem 2rem;border-bottom:1px solid #1e293b;}
header h1{font-size:2.5rem;color:#38bdf8;margin-bottom:0.5rem;}
header .version{display:inline-block;background:#1e293b;color:#38bdf8;padding:4px 12px;border-radius:20px;font-size:0.85rem;font-weight:600;}
header p{color:#94a3b8;margin-top:0.5rem;}
.stats{display:flex;justify-content:center;gap:2rem;margin-top:1.5rem;flex-wrap:wrap;}
.stat{text-align:center;}
.stat .value{font-size:1.8rem;font-weight:700;color:#34d399;}
.stat .label{font-size:0.8rem;color:#64748b;text-transform:uppercase;}
.section{background:#1e293b;border-radius:12px;padding:1.5rem;margin:1.5rem 0;}
.section h2{color:#38bdf8;font-size:1.3rem;margin-bottom:1rem;display:flex;align-items:center;gap:0.5rem;}
.endpoint{background:#0f172a;border-radius:8px;padding:1rem;margin:0.75rem 0;border-left:4px solid #475569;}
.endpoint:hover{border-left-color:#38bdf8;}
.method{display:inline-block;padding:4px 10px;border-radius:4px;font-size:0.75rem;font-weight:700;margin-left:8px;min-width:60px;text-align:center;}
.method.GET{background:#10b981;color:#fff;}
.method.POST{background:#3b82f6;color:#fff;}
.method.PUT{background:#f59e0b;color:#fff;}
.method.DELETE{background:#ef4444;color:#fff;}
.path{font-family:'Courier New',monospace;color:#f1f5f9;font-size:0.95rem;word-break:break-all;}
.desc{color:#94a3b8;font-size:0.9rem;margin-top:0.5rem;}
.auth{display:inline-block;background:#7c3aed;color:#fff;padding:2px 8px;border-radius:4px;font-size:0.7rem;margin-right:8px;}
pre{background:#0f172a;border:1px solid #334155;border-radius:6px;padding:1rem;overflow-x:auto;margin-top:0.75rem;}
code{font-family:'Courier New',monospace;color:#fbbf24;font-size:0.85rem;}
.json-key{color:#38bdf8;}
.json-string{color:#34d399;}
.json-number{color:#fbbf24;}
footer{text-align:center;padding:2rem;color:#64748b;font-size:0.85rem;border-top:1px solid #1e293b;margin-top:2rem;}
a{color:#38bdf8;text-decoration:none;}
a:hover{text-decoration:underline;}
.badge{display:inline-block;padding:2px 8px;border-radius:4px;font-size:0.7rem;font-weight:600;margin-right:4px;}
.badge.public{background:#10b98120;color:#10b981;}
.badge.auth{background:#7c3aed20;color:#a78bfa;}
</style>
</head>
<body>
<div class="container">
<header>
<h1>⚡ ZFast API</h1>
<span class="version">v1.1.0</span>
<p>Lightweight PHP Framework — Pure API Server</p>
<div class="stats">
<div class="stat"><div class="value">9</div><div class="label">Endpoints</div></div>
<div class="stat"><div class="value">JWT</div><div class="label">Auth</div></div>
<div class="stat"><div class="value">REST</div><div class="label">Architecture</div></div>
<div class="stat"><div class="value">~2ms</div><div class="label">Response</div></div>
</div>
</header>

<div class="section">
<h2>📋 Base URL</h2>
<div class="endpoint">
<div class="path">http://47.251.182.87<span style="color:#64748b">/api/v1</span></div>
<div class="desc">All API endpoints are prefixed with <code>/api/v1</code></div>
</div>
</div>

<div class="section">
<h2>🏥 Health & Info</h2>
<div class="endpoint">
<span class="badge public">Public</span>
<span class="method GET">GET</span>
<span class="path">/health</span>
<div class="desc">System health check — no authentication required. Useful for monitoring tools (UptimeRobot, etc.)</div>
</div>
<div class="endpoint">
<span class="badge public">Public</span>
<span class="method GET">GET</span>
<span class="path">/api</span>
<div class="desc">API information, version, and available endpoints</div>
</div>
</div>

<div class="section">
<h2>🔐 Authentication</h2>
<div class="endpoint">
<span class="badge public">Public</span>
<span class="method POST">POST</span>
<span class="path">/api/v1/auth/register</span>
<div class="desc">Register a new user account and receive JWT token</div>
<pre><code>Request:
{
  <span class="json-key">"name"</span>: <span class="json-string">"John Doe"</span>,
  <span class="json-key">"email"</span>: <span class="json-string">"john@example.com"</span>,
  <span class="json-key">"password"</span>: <span class="json-string">"password123"</span>
}

Response (201):
{
  <span class="json-key">"success"</span>: true,
  <span class="json-key">"data"</span>: {
    <span class="json-key">"token"</span>: <span class="json-string">"eyJhbGci..."</span>,
    <span class="json-key">"token_type"</span>: <span class="json-string">"Bearer"</span>,
    <span class="json-key">"expires_in"</span>: <span class="json-number">86400</span>,
    <span class="json-key">"user"</span>: { <span class="json-key">"id"</span>: <span class="json-number">1</span>, ... }
  }
}</code></pre>
</div>
<div class="endpoint">
<span class="badge public">Public</span>
<span class="method POST">POST</span>
<span class="path">/api/v1/auth/login</span>
<div class="desc">Login with email/password and receive JWT token</div>
<pre><code>Request:
{
  <span class="json-key">"email"</span>: <span class="json-string">"admin@example.com"</span>,
  <span class="json-key">"password"</span>: <span class="json-string">"admin123"</span>
}</code></pre>
</div>
<div class="endpoint">
<span class="badge auth">Requires Auth</span>
<span class="method POST">POST</span>
<span class="path">/api/v1/auth/logout</span>
<div class="desc">Logout (invalidate current token)</div>
</div>
<div class="endpoint">
<span class="badge auth">Requires Auth</span>
<span class="method GET">GET</span>
<span class="path">/api/v1/auth/me</span>
<div class="desc">Get current authenticated user info</div>
<pre><code>Headers:
  Authorization: Bearer &lt;token&gt;</code></pre>
</div>
</div>

<div class="section">
<h2>📝 Posts (CRUD)</h2>
<div class="endpoint">
<span class="badge public">Public</span>
<span class="method GET">GET</span>
<span class="path">/api/v1/posts?page=1&per_page=15</span>
<div class="desc">List all published posts with pagination</div>
</div>
<div class="endpoint">
<span class="badge public">Public</span>
<span class="method GET">GET</span>
<span class="path">/api/v1/posts/{id}</span>
<div class="desc">Get a single post by ID with author info</div>
</div>
<div class="endpoint">
<span class="badge auth">Requires Auth</span>
<span class="method POST">POST</span>
<span class="path">/api/v1/posts</span>
<div class="desc">Create a new post</div>
<pre><code>Headers:
  Authorization: Bearer &lt;token&gt;
Body:
{
  <span class="json-key">"title"</span>: <span class="json-string">"Post Title"</span>,
  <span class="json-key">"content"</span>: <span class="json-string">"Post content..."</span>,
  <span class="json-key">"user_id"</span>: <span class="json-number">1</span>
}</code></pre>
</div>
<div class="endpoint">
<span class="badge auth">Requires Auth</span>
<span class="method PUT">PUT</span>
<span class="path">/api/v1/posts/{id}</span>
<div class="desc">Update an existing post</div>
</div>
<div class="endpoint">
<span class="badge auth">Requires Auth</span>
<span class="method DELETE">DELETE</span>
<span class="path">/api/v1/posts/{id}</span>
<div class="desc">Delete a post</div>
</div>
</div>

<div class="section">
<h2>🔑 Authentication</h2>
<div class="endpoint">
<div class="path">All protected endpoints require JWT Bearer token</div>
<pre><code>Authorization: Bearer eyJhbGciOiJIUzI1NiIs...</code></pre>
<div class="desc">Tokens expire after 24 hours (86400 seconds)</div>
</div>
</div>

<div class="section">
<h2>📊 Response Format</h2>
<div class="endpoint">
<div class="desc">All API responses follow a consistent JSON structure:</div>
<pre><code>Success:
{
  <span class="json-key">"success"</span>: true,
  <span class="json-key">"message"</span>: <span class="json-string">"OK"</span>,
  <span class="json-key">"data"</span>: { ... }
}

Error:
{
  <span class="json-key">"success"</span>: false,
  <span class="json-key">"message"</span>: <span class="json-string">"Error message"</span>,
  <span class="json-key">"errors"</span>: { ... }
}</code></pre>
</div>
</div>

<div class="section">
<h2>🚀 Quick Start</h2>
<pre><code># 1. Login to get token
curl -X POST http://47.251.182.87/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"admin123"}'

# 2. Use token for protected endpoints
curl http://47.251.182.87/api/v1/auth/me \
  -H "Authorization: Bearer YOUR_TOKEN"

# 3. List posts
curl http://47.251.182.87/api/v1/posts</code></pre>
</div>

<footer>
<p>ZFast Framework v1.1.0 · PHP 8.2 · Pure API Server</p>
<p>Test credentials: <code>admin@example.com</code> / <code>admin123</code></p>
</footer>
</div>
</body>
</html>
HTML;

        return new Response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * GET /api/v1/openapi.json — OpenAPI 3.0 spec
     */
    public function openapi(Request $request, array $params): Response
    {
        $spec = [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'ZFast API',
                'description' => 'Lightweight PHP Framework — Pure API Server',
                'version' => '1.1.0',
                'contact' => [
                    'name' => 'ZFast Framework',
                ],
            ],
            'servers' => [
                ['url' => 'http://47.251.182.87', 'description' => 'Production Server'],
            ],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'JWT',
                    ],
                ],
            ],
            'paths' => [
                '/health' => [
                    'get' => [
                        'summary' => 'Health check',
                        'tags' => ['System'],
                        'responses' => [
                            '200' => ['description' => 'System healthy'],
                        ],
                    ],
                ],
                '/api/v1/auth/register' => [
                    'post' => [
                        'summary' => 'Register new user',
                        'tags' => ['Auth'],
                        'responses' => [
                            '201' => ['description' => 'User created with token'],
                            '422' => ['description' => 'Validation error'],
                        ],
                    ],
                ],
                '/api/v1/auth/login' => [
                    'post' => [
                        'summary' => 'Login',
                        'tags' => ['Auth'],
                        'responses' => [
                            '200' => ['description' => 'Login successful'],
                            '401' => ['description' => 'Invalid credentials'],
                        ],
                    ],
                ],
                '/api/v1/auth/me' => [
                    'get' => [
                        'summary' => 'Get current user',
                        'tags' => ['Auth'],
                        'security' => [['bearerAuth' => []]],
                        'responses' => [
                            '200' => ['description' => 'User info'],
                            '401' => ['description' => 'Unauthorized'],
                        ],
                    ],
                ],
                '/api/v1/posts' => [
                    'get' => [
                        'summary' => 'List posts',
                        'tags' => ['Posts'],
                        'parameters' => [
                            ['name' => 'page', 'in' => 'query', 'schema' => ['type' => 'integer']],
                            ['name' => 'per_page', 'in' => 'query', 'schema' => ['type' => 'integer']],
                        ],
                        'responses' => ['200' => ['description' => 'Paginated list']],
                    ],
                    'post' => [
                        'summary' => 'Create post',
                        'tags' => ['Posts'],
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['201' => ['description' => 'Post created']],
                    ],
                ],
                '/api/v1/posts/{id}' => [
                    'get' => [
                        'summary' => 'Show post',
                        'tags' => ['Posts'],
                        'parameters' => [
                            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']],
                        ],
                        'responses' => ['200' => ['description' => 'Post details']],
                    ],
                    'put' => [
                        'summary' => 'Update post',
                        'tags' => ['Posts'],
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Post updated']],
                    ],
                    'delete' => [
                        'summary' => 'Delete post',
                        'tags' => ['Posts'],
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Post deleted']],
                    ],
                ],
            ],
        ];

        return Response::json($spec);
    }
}
