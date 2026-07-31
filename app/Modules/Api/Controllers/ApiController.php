<?php
/**
 * ApiController - مثال شامل لـ RESTful API مع JWT-like authentication
 *
 * @package App\Modules\Api\Controllers
 */

namespace App\Modules\Api\Controllers;

use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\Database\QueryBuilder;
use ZFast\System\Database\Connection;
use ZFast\System\Security\Sanitizer;
use ZFast\System\Security\Hash;
use ZFast\System\Validation\Validator;
use ZFast\System\Support\Str;

class ApiController
{
    /**
     * Helper: استجابة JSON موحدة
     */
    private function success(mixed $data, int $status = 200, string $message = 'OK'): Response
    {
        return Response::json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    private function error(string $message, int $status = 400, array $errors = []): Response
    {
        return Response::json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
        ], $status);
    }

    /**
     * Helper: التحقق من Rate Limiting
     */
    private function checkRateLimit(string $identifier, int $maxRequests = 60, int $perMinutes = 1): ?Response
    {
        $cache = cache();
        $key   = "ratelimit.{$identifier}." . date('YmdHi');

        $count = (int)$cache->get($key, 0);

        if ($count >= $maxRequests) {
            return $this->error('تجاوز حد الطلبات المسموح. حاول لاحقاً.', 429, [
                'retry_after_seconds' => 60,
            ]);
        }

        $cache->put($key, $count + 1, $perMinutes * 60);

        return null;
    }

    /**
     * GET /api/v1/posts
     * عرض قائمة المنشورات مع pagination
     */
    public function listPosts(Request $request, array $params): Response
    {
        $rateLimit = $this->checkRateLimit($request->ip() . '.posts.list', 60, 1);
        if ($rateLimit !== null) return $rateLimit;

        $page    = Sanitizer::int($request->query('page', 1), 1, 10000);
        $perPage = Sanitizer::int($request->query('per_page', 15), 1, 100);

        $qb = QueryBuilder::table('posts')
            ->select('id', 'title', 'slug', 'views', 'created_at')
            ->where('published', 1)
            ->latest();

        $total = QueryBuilder::table('posts')->where('published', 1)->count();
        $posts = $qb->forPage($page, $perPage)->get();

        return $this->success([
            'items'      => $posts,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $perPage)),
                'from'         => $total === 0 ? 0 : ($page - 1) * $perPage + 1,
                'to'           => min($page * $perPage, $total),
            ],
            'meta' => [
                'query_count' => Connection::getQueryCount(),
                'memory_mb'   => round(memory_get_usage(true) / 1024 / 1024, 2),
                'response_ms' => round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2),
            ],
        ]);
    }

    /**
     * GET /api/v1/posts/{id}
     */
    public function showPost(Request $request, array $params): Response
    {
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            return $this->error('معرّف غير صالح', 422);
        }

        $post = QueryBuilder::table('posts')
            ->select('posts.*', 'users.name as author_name', 'users.email as author_email')
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->where('posts.id', $id)
            ->where('posts.published', 1)
            ->first();

        if (!$post) {
            return $this->error('المنشور غير موجود', 404);
        }

        return $this->success($post);
    }

    /**
     * POST /api/v1/posts
     */
    public function createPost(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $rateLimit = $this->checkRateLimit($request->ip() . '.posts.create', 10, 1);
        if ($rateLimit !== null) return $rateLimit;

        $data = $request->json();

        $validator = new Validator($data, [
            'title'   => 'required|string|min:3|max:255',
            'content' => 'required|string|min:10',
            'user_id' => 'required|int',
        ]);

        if (!$validator->validate()) {
            return $this->error('بيانات غير صالحة', 422, $validator->firstErrors());
        }

        $slug = Str::slug($data['title']);
        $existing = QueryBuilder::table('posts')->where('slug', $slug)->first();
        if ($existing) {
            $slug .= '-' . Str::random(6);
        }

        $id = QueryBuilder::table('posts')->insert([
            'user_id'    => (int)$data['user_id'],
            'title'      => $data['title'],
            'slug'       => $slug,
            'content'    => $data['content'],
            'published'  => (int)($data['published'] ?? 1),
            'views'      => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        cache()->forget('dashboard.stats');

        return $this->success([
            'id'   => $id,
            'slug' => $slug,
        ], 201, 'تم إنشاء المنشور بنجاح');
    }

    /**
     * PUT /api/v1/posts/{id}
     */
    public function updatePost(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            return $this->error('معرّف غير صالح', 422);
        }

        $post = QueryBuilder::table('posts')->where('id', $id)->first();
        if (!$post) {
            return $this->error('المنشور غير موجود', 404);
        }

        $data = $request->json();

        $update = [];
        if (isset($data['title']))   $update['title']   = $data['title'];
        if (isset($data['content'])) $update['content'] = $data['content'];
        if (isset($data['published'])) $update['published'] = (int)$data['published'];

        if (empty($update)) {
            return $this->error('لا توجد بيانات للتحديث', 422);
        }

        QueryBuilder::table('posts')->where('id', $id)->update($update);

        cache()->forget('dashboard.stats');
        cache()->forget("post.{$post['slug']}");

        return $this->success(['id' => $id], 200, 'تم التحديث بنجاح');
    }

    /**
     * DELETE /api/v1/posts/{id}
     */
    public function deletePost(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            return $this->error('معرّف غير صالح', 422);
        }

        $post = QueryBuilder::table('posts')->where('id', $id)->first();
        if (!$post) {
            return $this->error('المنشور غير موجود', 404);
        }

        QueryBuilder::table('posts')->where('id', $id)->delete();

        cache()->forget('dashboard.stats');
        cache()->forget("post.{$post['slug']}");
        cache()->forget('posts.total');

        return $this->success(null, 200, 'تم الحذف بنجاح');
    }

    /**
     * POST /api/v1/auth/login
     */
    public function login(Request $request, array $params): Response
    {
        $rateLimit = $this->checkRateLimit($request->ip() . '.login', 5, 5);
        if ($rateLimit !== null) return $rateLimit;

        $data = $request->json();

        $validator = new Validator($data, [
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ]);

        if (!$validator->validate()) {
            return $this->error('بيانات غير صالحة', 422, $validator->firstErrors());
        }

        $user = QueryBuilder::table('users')
            ->where('email', $data['email'])
            ->where('active', 1)
            ->first();

        if (!$user || !Hash::verify($data['password'], $user['password'])) {
            return $this->error('بيانات الدخول غير صحيحة', 401);
        }

        $payload = [
            'user_id' => (int)$user['id'],
            'email'   => $user['email'],
            'role'    => $user['role'],
            'iat'     => time(),
            'exp'     => time() + 86400,
        ];

        $token = base64_encode(json_encode($payload));
        $signature = Hash::hmac($token, $this->getSigningKey());
        $apiToken = $token . '.' . $signature;

        return $this->success([
            'token'      => $apiToken,
            'token_type' => 'Bearer',
            'expires_in' => 86400,
            'user'       => [
                'id'    => (int)$user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ],
        ], 200, 'تم تسجيل الدخول بنجاح');
    }

    /**
     * GET /api/v1/me
     */
    public function me(Request $request, array $params): Response
    {
        $user = $this->getAuthenticatedUser($request);
        if ($user === null) {
            return $this->error('غير مصرح', 401);
        }

        return $this->success([
            'id'    => (int)$user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ]);
    }

    private function requireAuth(Request $request): ?Response
    {
        $user = $this->getAuthenticatedUser($request);
        if ($user === null) {
            return $this->error('غير مصرح. يجب تسجيل الدخول.', 401);
        }
        return null;
    }

    private function getAuthenticatedUser(Request $request): ?array
    {
        $token = $request->bearerToken();
        if ($token === null) return null;

        $parts = explode('.', $token);
        if (count($parts) !== 2) return null;

        [$payloadB64, $signature] = $parts;

        $expectedSignature = Hash::hmac($payloadB64, $this->getSigningKey());
        if (!Hash::equals($expectedSignature, $signature)) {
            return null;
        }

        $payload = json_decode(base64_decode($payloadB64), true);
        if (!is_array($payload)) return null;

        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null;
        }

        return QueryBuilder::table('users')
            ->where('id', $payload['user_id'])
            ->where('active', 1)
            ->first() ?: null;
    }

    private function getSigningKey(): string
    {
        return getenv('APP_KEY') ?: 'zfast-default-secret-key-change-me';
    }
}
