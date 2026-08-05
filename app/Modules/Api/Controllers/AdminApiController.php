<?php
/**
 * AdminApiController - Administrative API endpoints
 *
 * All endpoints require admin role JWT authentication
 *
 * @package App\Modules\Api\Controllers
 */

namespace App\Modules\Api\Controllers;

use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\Database\QueryBuilder;
use ZFast\System\Auth\Jwt;

class AdminApiController
{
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
     * Get authenticated admin user
     */
    private function getAuthUser(Request $request): ?array
    {
        $authHeader = $request->header('Authorization') ?? '';
        if (!preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
            return null;
        }

        $token = trim($matches[1]);
        $payload = Jwt::decode($token);

        if ($payload === null) {
            return null;
        }

        $userId = $payload['user_id'] ?? null;
        $user = QueryBuilder::table('users')->where('id', $userId)->where('active', 1)->first();

        if (!$user) {
            return null;
        }

        return (array)$user;
    }

    private function requireAdmin(Request $request): ?Response
    {
        $authHeader = $request->header('Authorization') ?? '';
        if (!preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
            return $this->error('غير مصرح. يجب تسجيل الدخول.', 401);
        }

        $token = trim($matches[1]);
        $payload = Jwt::decode($token);

        if ($payload === null) {
            return $this->error('جلسة غير صالحة', 401);
        }

        $userId = $payload['user_id'] ?? null;
        $user = QueryBuilder::table('users')->where('id', $userId)->where('active', 1)->first();

        if (!$user) {
            return $this->error('المستخدم غير موجود', 401);
        }

        if ($user['role'] !== 'admin') {
            return $this->error('صلاحيات غير كافية. مطلوب صلاحية مدير.', 403);
        }

        return null;
    }

    // ============================================================
    //  DASHBOARD STATS
    // ============================================================

    /**
     * GET /api/v1/admin/stats
     */
    public function stats(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $totalUsers = QueryBuilder::table('users')->count();
        $totalOrders = QueryBuilder::table('orders')->count();
        $totalTemplates = QueryBuilder::table('templates')->count();
        $totalSubscriptions = QueryBuilder::table('subscriptions')->count();
        $activeSubscriptions = QueryBuilder::table('subscriptions')->where('status', 'active')->count();
        $pendingOrders = QueryBuilder::table('orders')->where('status', 'pending')->count();
        $totalRevenue = QueryBuilder::table('orders')
            ->whereIn('status', ['paid', 'delivered', 'completed'])
            ->sum('total') ?? 0;
        $contactMessages = QueryBuilder::table('contact_messages')->count();
        $newMessages = QueryBuilder::table('contact_messages')->where('status', 'new')->count();

        // New users this month
        $newUsersThisMonth = QueryBuilder::table('users')
            ->where('created_at', '>=', date('Y-m-01 00:00:00'))
            ->count();

        // Revenue this month
        $revenueThisMonth = QueryBuilder::table('orders')
            ->whereIn('status', ['paid', 'delivered', 'completed'])
            ->where('created_at', '>=', date('Y-m-01 00:00:00'))
            ->sum('total') ?? 0;

        // Revenue last month (for growth calculation)
        $revenueLastMonth = QueryBuilder::table('orders')
            ->whereIn('status', ['paid', 'delivered', 'completed'])
            ->where('created_at', '>=', date('Y-m-01 00:00:00', strtotime('-1 month')))
            ->where('created_at', '<', date('Y-m-01 00:00:00'))
            ->sum('total') ?? 0;

        $revenueGrowth = $revenueLastMonth > 0
            ? round((($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth) * 100, 1)
            : 100;

        // Users growth
        $newUsersLastMonth = QueryBuilder::table('users')
            ->where('created_at', '>=', date('Y-m-01 00:00:00', strtotime('-1 month')))
            ->where('created_at', '<', date('Y-m-01 00:00:00'))
            ->count();

        $usersGrowth = $newUsersLastMonth > 0
            ? round((($newUsersThisMonth - $newUsersLastMonth) / $newUsersLastMonth) * 100, 1)
            : 100;

        return $this->success([
            'totalUsers'           => $totalUsers,
            'totalOrders'          => $totalOrders,
            'totalTemplates'       => $totalTemplates,
            'totalSubscriptions'   => $totalSubscriptions,
            'totalRevenue'         => (float)$totalRevenue,
            'activeSubscriptions'  => $activeSubscriptions,
            'pendingOrders'        => $pendingOrders,
            'contactMessages'      => $contactMessages,
            'newMessages'          => $newMessages,
            'newUsersThisMonth'    => $newUsersThisMonth,
            'revenueThisMonth'     => (float)$revenueThisMonth,
            'revenueGrowth'        => $revenueGrowth,
            'usersGrowth'          => $usersGrowth,
        ]);
    }

    // ============================================================
    //  USERS MANAGEMENT
    // ============================================================

    /**
     * GET /api/v1/admin/users?page=1&limit=20&q=search
     */
    public function listUsers(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $page = max(1, (int)($request->query('page', 1)));
        $limit = min(100, max(1, (int)($request->query('limit', 20))));
        $search = $request->query('q');

        $qb = QueryBuilder::table('users')
            ->select('id', 'name', 'email', 'phone', 'city', 'role', 'status', 'active', 'created_at', 'last_login_at');

        if ($search) {
            $qb->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }

        $total = (clone $qb)->count();
        $users = $qb->orderBy('created_at', 'DESC')
            ->forPage($page, $limit)
            ->get();

        // Enrich with orders count and total spent
        $items = [];
        foreach ($users as $userObj) {
            $u = (array)$userObj;
            $u['ordersCount'] = QueryBuilder::table('orders')->where('user_id', $u['id'])->count();
            $u['totalSpent'] = (float)(QueryBuilder::table('orders')
                ->where('user_id', $u['id'])
                ->whereIn('status', ['paid', 'delivered', 'completed'])
                ->sum('total') ?? 0);
            $u['subscriptionsCount'] = QueryBuilder::table('subscriptions')->where('user_id', $u['id'])->count();
            $items[] = $u;
        }

        return $this->success([
            'items'      => $items,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $limit,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $limit)),
            ],
        ]);
    }

    /**
     * PATCH /api/v1/admin/users/{id}
     */
    public function updateUser(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        $user = QueryBuilder::table('users')->where('id', $id)->first();
        if (!$user) {
            return $this->error('المستخدم غير موجود', 404);
        }
        $user = (array)$user;

        $data = $request->json();
        $update = [];

        if (isset($data['name'])) $update['name'] = trim($data['name']);
        if (isset($data['email'])) {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                return $this->error('بريد غير صالح', 422);
            }
            $update['email'] = trim(strtolower($data['email']));
        }
        if (isset($data['phone'])) $update['phone'] = trim($data['phone']);
        if (isset($data['city'])) $update['city'] = trim($data['city']);
        if (isset($data['role']) && in_array($data['role'], ['user', 'admin'])) {
            $update['role'] = $data['role'];
        }
        if (isset($data['status']) && in_array($data['status'], ['active', 'suspended', 'banned'])) {
            $update['status'] = $data['status'];
            $update['active'] = $data['status'] === 'active' ? 1 : 0;
        }

        if (empty($update)) {
            return $this->error('لا توجد بيانات للتحديث', 422);
        }

        QueryBuilder::table('users')->where('id', $id)->update($update);
        $updated = QueryBuilder::table('users')->where('id', $id)->first();

        return $this->success((array)$updated, 200, 'تم تحديث المستخدم');
    }

    /**
     * DELETE /api/v1/admin/users/{id}
     */
    public function deleteUser(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);

        // Prevent self-deletion
        $authHeader = $request->header('Authorization') ?? '';
        if (preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
            $payload = Jwt::decode(trim($matches[1]));
            if ($payload && $payload['user_id'] == $id) {
                return $this->error('لا يمكنك حذف حسابك الخاص', 422);
            }
        }

        QueryBuilder::table('users')->where('id', $id)->delete();
        return $this->success(null, 200, 'تم حذف المستخدم');
    }

    // ============================================================
    //  TEMPLATES MANAGEMENT
    // ============================================================

    /**
     * GET /api/v1/admin/templates?page=1&limit=20
     */
    public function listTemplatesAdmin(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $page = max(1, (int)($request->query('page', 1)));
        $limit = min(100, max(1, (int)($request->query('limit', 20))));

        $qb = QueryBuilder::table('templates');
        $total = (clone $qb)->count();
        $templates = $qb->orderBy('created_at', 'DESC')->forPage($page, $limit)->get();

        return $this->success([
            'items'      => $templates,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $limit,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $limit)),
            ],
        ]);
    }

    /**
     * POST /api/v1/admin/templates
     */
    public function createTemplate(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $data = $request->json();

        // Validation
        if (empty($data['name']) || empty($data['slug'])) {
            return $this->error('الاسم والـ slug مطلوبان', 422);
        }

        // Check slug uniqueness
        $existing = QueryBuilder::table('templates')->where('slug', $data['slug'])->first();
        if ($existing) {
            return $this->error('الـ slug مستخدم بالفعل', 409);
        }

        $id = QueryBuilder::table('templates')->insert([
            'slug'         => $data['slug'],
            'name'         => $data['name'],
            'type'         => $data['type'] ?? 'frontend',
            'type_label'   => $data['typeLabel'] ?? $data['type_label'] ?? 'فرونت اند',
            'lang'         => $data['lang'] ?? '',
            'description'  => $data['description'] ?? $data['desc'] ?? null,
            'long_desc'    => $data['longDesc'] ?? $data['long_desc'] ?? null,
            'price'        => (float)($data['price'] ?? 0),
            'old_price'    => isset($data['oldPrice']) ? (float)$data['oldPrice'] : null,
            'egp_price'    => (float)($data['egpPrice'] ?? $data['egp_price'] ?? 0),
            'egp_old_price'=> isset($data['egpOldPrice']) ? (float)$data['egpOldPrice'] : null,
            'rating'       => (float)($data['rating'] ?? 5.0),
            'sales'        => (int)($data['sales'] ?? 0),
            'color'        => $data['color'] ?? '#00f0ff',
            'features'     => isset($data['features']) ? json_encode($data['features'], JSON_UNESCAPED_UNICODE) : null,
            'pages'        => (int)($data['pages'] ?? 0),
            'components'   => (int)($data['components'] ?? 0),
            'demo_url'     => $data['demoUrl'] ?? $data['demo_url'] ?? '#',
            'thumbnail'    => $data['thumbnail'] ?? null,
            'featured'     => (int)($data['featured'] ?? 0),
            'status'       => $data['status'] ?? 'active',
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $template = QueryBuilder::table('templates')->where('id', $id)->first();
        return $this->success($template, 201, 'تم إنشاء القالب بنجاح');
    }

    /**
     * PUT /api/v1/admin/templates/{id}
     */
    public function updateTemplate(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        $template = QueryBuilder::table('templates')->where('id', $id)->first();
        if (!$template) {
            return $this->error('القالب غير موجود', 404);
        }
        $template = (array)$template;

        $data = $request->json();
        $update = [];

        $fields = ['slug', 'name', 'type', 'type_label', 'lang', 'description', 'long_desc',
                   'price', 'old_price', 'egp_price', 'egp_old_price', 'rating', 'sales',
                   'color', 'pages', 'components', 'demo_url', 'thumbnail', 'featured', 'status'];

        foreach ($fields as $field) {
            if (isset($data[$field])) $update[$field] = $data[$field];
        }

        // Handle camelCase aliases
        if (isset($data['typeLabel'])) $update['type_label'] = $data['typeLabel'];
        if (isset($data['longDesc'])) $update['long_desc'] = $data['longDesc'];
        if (isset($data['oldPrice'])) $update['old_price'] = $data['oldPrice'];
        if (isset($data['egpPrice'])) $update['egp_price'] = $data['egpPrice'];
        if (isset($data['egpOldPrice'])) $update['egp_old_price'] = $data['egpOldPrice'];
        if (isset($data['demoUrl'])) $update['demo_url'] = $data['demoUrl'];
        if (isset($data['desc'])) $update['description'] = $data['desc'];
        if (isset($data['features'])) $update['features'] = json_encode($data['features'], JSON_UNESCAPED_UNICODE);

        if (empty($update)) {
            return $this->error('لا توجد بيانات للتحديث', 422);
        }

        QueryBuilder::table('templates')->where('id', $id)->update($update);
        $updated = QueryBuilder::table('templates')->where('id', $id)->first();
        return $this->success($updated, 200, 'تم تحديث القالب');
    }

    /**
     * DELETE /api/v1/admin/templates/{id}
     */
    public function deleteTemplate(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        QueryBuilder::table('templates')->where('id', $id)->delete();
        return $this->success(null, 200, 'تم حذف القالب');
    }

    // ============================================================
    //  ORDERS MANAGEMENT
    // ============================================================

    /**
     * GET /api/v1/admin/orders?page=1&limit=20&status=pending
     */
    public function listOrders(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $page = max(1, (int)($request->query('page', 1)));
        $limit = min(100, max(1, (int)($request->query('limit', 20))));
        $status = $request->query('status');

        $qb = QueryBuilder::table('orders');
        if ($status && in_array($status, ['pending', 'paid', 'delivered', 'completed', 'cancelled'])) {
            $qb->where('status', $status);
        }

        $total = (clone $qb)->count();
        $orders = $qb->orderBy('created_at', 'DESC')->forPage($page, $limit)->get();

        return $this->success([
            'items'      => $orders,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $limit,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $limit)),
            ],
        ]);
    }

    /**
     * PATCH /api/v1/admin/orders/{id}/status
     */
    public function updateOrderStatus(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $orderId = $params['id'] ?? '';
        $data = $request->json();
        $status = $data['status'] ?? '';

        if (!in_array($status, ['pending', 'paid', 'delivered', 'completed', 'cancelled'])) {
            return $this->error('حالة غير صالحة', 422);
        }

        $order = QueryBuilder::table('orders')->where('id', $orderId)->first();
        if (!$order) {
            return $this->error('الطلب غير موجود', 404);
        }
        $order = (array)$order;

        QueryBuilder::table('orders')->where('id', $orderId)->update([
            'status' => $status,
        ]);

        $updated = QueryBuilder::table('orders')->where('id', $orderId)->first();
        return $this->success($updated, 200, 'تم تحديث حالة الطلب');
    }

    // ============================================================
    //  CONTACT MESSAGES
    // ============================================================

    /**
     * GET /api/v1/admin/contact-messages?page=1&limit=20
     */
    public function listContactMessages(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $page = max(1, (int)($request->query('page', 1)));
        $limit = min(100, max(1, (int)($request->query('limit', 20))));

        $qb = QueryBuilder::table('contact_messages');
        $total = (clone $qb)->count();
        $messages = $qb->orderBy('created_at', 'DESC')->forPage($page, $limit)->get();

        return $this->success([
            'items'      => $messages,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $limit,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $limit)),
            ],
        ]);
    }

    /**
     * PATCH /api/v1/admin/contact-messages/{id}/status
     */
    public function updateMessageStatus(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        $data = $request->json();
        $status = $data['status'] ?? '';

        if (!in_array($status, ['new', 'read', 'replied', 'archived'])) {
            return $this->error('حالة غير صالحة', 422);
        }

        $message = QueryBuilder::table('contact_messages')->where('id', $id)->first();
        if (!$message) {
            return $this->error('الرسالة غير موجودة', 404);
        }
        $message = (array)$message;

        QueryBuilder::table('contact_messages')->where('id', $id)->update(['status' => $status]);
        $updated = QueryBuilder::table('contact_messages')->where('id', $id)->first();
        return $this->success($updated, 200, 'تم تحديث حالة الرسالة');
    }

    /**
     * DELETE /api/v1/admin/contact-messages/{id}
     */
    public function deleteContactMessage(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        QueryBuilder::table('contact_messages')->where('id', $id)->delete();
        return $this->success(null, 200, 'تم حذف الرسالة');
    }

    // ============================================================
    //  SUBSCRIPTIONS MANAGEMENT
    // ============================================================

    /**
     * GET /api/v1/admin/subscriptions?page=1&limit=20
     */
    public function listSubscriptions(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $page = max(1, (int)($request->query('page', 1)));
        $limit = min(100, max(1, (int)($request->query('limit', 20))));

        $qb = QueryBuilder::table('subscriptions')
            ->select('subscriptions.*', 'users.name as user_name', 'users.email as user_email')
            ->join('users', 'users.id', '=', 'subscriptions.user_id');

        $total = QueryBuilder::table('subscriptions')->count();
        $subs = $qb->orderBy('subscriptions.created_at', 'DESC')->forPage($page, $limit)->get();

        return $this->success([
            'items'      => $subs,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $limit,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $limit)),
            ],
        ]);
    }

    /**
     * PATCH /api/v1/admin/subscriptions/{id}/status
     */
    public function updateSubscriptionStatus(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $id = $params['id'] ?? '';
        $data = $request->json();
        $status = $data['status'] ?? '';

        if (!in_array($status, ['active', 'cancelled', 'expired', 'paused'])) {
            return $this->error('حالة غير صالحة', 422);
        }

        $sub = QueryBuilder::table('subscriptions')->where('id', $id)->first();
        if (!$sub) {
            return $this->error('الاشتراك غير موجود', 404);
        }
        $sub = (array)$sub;

        QueryBuilder::table('subscriptions')->where('id', $id)->update(['status' => $status]);
        $updated = QueryBuilder::table('subscriptions')->where('id', $id)->first();
        return $this->success($updated, 200, 'تم تحديث حالة الاشتراك');
    }








    // ============================================================
    //  BLOG MANAGEMENT
    // ============================================================

    /**
     * GET /api/v1/admin/blog
     */
    public function listBlogPosts(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $posts = QueryBuilder::table('posts')
            ->select('posts.*', 'blog_categories.name as category_name', 'blog_categories.slug as category_slug', 'blog_categories.color as category_color', 'users.name as author_name')
            ->join('blog_categories', 'blog_categories.id', '=', 'posts.category_id', 'LEFT')
            ->join('users', 'users.id', '=', 'posts.user_id', 'LEFT')
            ->orderBy('posts.created_at', 'DESC')
            ->limit(100)
            ->get();

        return $this->success($posts);
    }

    /**
     * POST /api/v1/admin/blog
     */
    public function createBlogPost(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $data = $request->json();

        if (empty($data['title']) || empty($data['slug'])) {
            return $this->error('العنوان والـ slug مطلوبان', 422);
        }

        $existing = QueryBuilder::table('posts')->where('slug', $data['slug'])->first();
        if ($existing) {
            return $this->error('الـ slug مستخدم بالفعل', 409);
        }

        $id = QueryBuilder::table('posts')->insert([
            'user_id'     => $user['id'],
            'category_id' => !empty($data['category_id']) ? (int)$data['category_id'] : null,
            'title'       => $data['title'],
            'slug'        => $data['slug'],
            'content'     => $data['content'] ?? '',
            'excerpt'     => $data['excerpt'] ?? null,
            'tags'        => $data['tags'] ?? null,
            'read_time'   => (int)($data['read_time'] ?? 5),
            'published'   => (int)($data['published'] ?? 1),
            'featured'    => (int)($data['featured'] ?? 0),
            'image'       => $data['image'] ?? null,
            'views'       => 0,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return $this->success(['id' => $id], 201, 'تم إنشاء المقال بنجاح');
    }

    /**
     * PUT /api/v1/admin/blog/{id}
     */
    public function updateBlogPost(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        $post = QueryBuilder::table('posts')->where('id', $id)->first();
        if (!$post) {
            return $this->error('المقال غير موجود', 404);
        }

        $data = $request->json();
        $update = [];

        $fields = ['title', 'slug', 'content', 'excerpt', 'tags', 'image', 'read_time', 'published', 'featured', 'category_id'];
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $update[$field] = $field === 'read_time' || $field === 'published' || $field === 'featured' || $field === 'category_id'
                    ? (int)$data[$field]
                    : $data[$field];
            }
        }

        if (empty($update)) {
            return $this->error('لا توجد بيانات للتحديث', 422);
        }

        QueryBuilder::table('posts')->where('id', $id)->update($update);
        return $this->success(null, 200, 'تم تحديث المقال');
    }

    /**
     * DELETE /api/v1/admin/blog/{id}
     */
    public function deleteBlogPost(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        QueryBuilder::table('posts')->where('id', $id)->delete();
        return $this->success(null, 200, 'تم حذف المقال');
    }

    // ============================================================
    //  FILE UPLOAD
    // ============================================================

    /**
     * POST /api/v1/admin/upload
     * Multipart form data: file=..., type=avatar|template|blog
     */
    public function uploadFile(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $type = $request->post('type') ?? 'general';
        $allowedTypes = ['avatar', 'template', 'blog', 'general'];
        if (!in_array($type, $allowedTypes)) {
            $type = 'general';
        }

        // Check if file was uploaded
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            return $this->error('لم يتم رفع أي ملف', 422);
        }

        $file = $_FILES['file'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        // Validate size
        if ($file['size'] > $maxSize) {
            return $this->error('حجم الملف كبير جداً (الحد الأقصى 5MB)', 422);
        }

        // Validate mime type
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedMimes)) {
            return $this->error('نوع الملف غير مدعوم. الأنواع المسموحة: JPG, PNG, WebP, SVG, GIF', 422);
        }

        // Generate unique filename
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $type . '_' . date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $uploadDir = "/var/www/zfast/storage/uploads/{$type}s/";
        $uploadPath = $uploadDir . $filename;

        // Move file
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return $this->error('فشل رفع الملف', 500);
        }

        // Return URL
        $url = "/uploads/{$type}s/{$filename}";

        return $this->success([
            'url'      => $url,
            'filename' => $filename,
            'size'     => $file['size'],
            'type'     => $mimeType,
        ], 201, 'تم رفع الملف بنجاح');
    }

    /**
     * POST /api/v1/me/avatar (user uploads own avatar)
     */
    public function uploadAvatar(Request $request, array $params): Response
    {
        $authHeader = $request->header('Authorization') ?? '';
        if (!preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
            return $this->error('غير مصرح', 401);
        }

        $payload = \ZFast\System\Auth\Jwt::decode(trim($matches[1]));
        if ($payload === null) {
            return $this->error('جلسة غير صالحة', 401);
        }

        $userId = $payload['user_id'];
        $user = QueryBuilder::table('users')->where('id', $userId)->where('active', 1)->first();
        if (!$user) {
            return $this->error('المستخدم غير موجود', 401);
        }

        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            return $this->error('لم يتم رفع أي ملف', 422);
        }

        $file = $_FILES['file'];
        $maxSize = 2 * 1024 * 1024; // 2MB for avatars

        if ($file['size'] > $maxSize) {
            return $this->error('حجم الصورة كبير جداً (الحد الأقصى 2MB)', 422);
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedMimes)) {
            return $this->error('نوع الصورة غير مدعوم. استخدم JPG, PNG, أو WebP', 422);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'avatar_' . $userId . '_' . date('Ymd') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $uploadDir = "/var/www/zfast/storage/uploads/avatars/";
        $uploadPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return $this->error('فشل رفع الصورة', 500);
        }

        $url = "/uploads/avatars/{$filename}";

        // Update user avatar
        QueryBuilder::table('users')->where('id', $userId)->update([
            'avatar' => $url,
        ]);

        return $this->success([
            'url'   => $url,
            'avatar' => $url,
        ], 200, 'تم تحديث الصورة الشخصية');
    }

    // ============================================================
    //  SITE SETTINGS
    // ============================================================

    /**
     * GET /api/v1/admin/settings
     */
    public function listSettings(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $settings = QueryBuilder::table('site_settings')
            ->orderBy('group_name', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();

        $grouped = [];
        foreach ($settings as $s) {
            $s = (array)$s;
            $group = $s['group_name'];
            if (!isset($grouped[$group])) {
                $grouped[$group] = [];
            }
            $grouped[$group][] = [
                'id'          => (string)$s['id'],
                'key'         => $s['key_name'],
                'value'       => $s['value'],
                'type'        => $s['type'],
                'description' => $s['description'],
            ];
        }

        return $this->success($grouped);
    }

    /**
     * PUT /api/v1/admin/settings
     */
    public function updateSettings(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $data = $request->json();
        $updated = 0;

        foreach ($data as $key => $value) {
            $existing = QueryBuilder::table('site_settings')->where('key_name', $key)->first();
            if ($existing) {
                QueryBuilder::table('site_settings')->where('key_name', $key)->update([
                    'value' => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string)$value,
                ]);
                $updated++;
            }
        }

        return $this->success(['updated' => $updated], 200, 'تم تحديث الإعدادات بنجاح');
    }

    // ============================================================
    //  ANALYTICS
    // ============================================================

    /**
     * GET /api/v1/admin/analytics/revenue?period=month
     */
    public function revenueChart(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $period = $request->query('period', 'month');

        $labels = [];
        $revenue = [];
        $orders = [];

        if ($period === 'week') {
            // Last 7 days
            for ($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-{$i} days"));
                $labels[] = date('D', strtotime($date));

                $dayRevenue = QueryBuilder::table('orders')
                    ->whereIn('status', ['paid', 'delivered', 'completed'])
                    ->where('created_at', 'LIKE', $date . '%')
                    ->sum('total');
                $dayOrders = QueryBuilder::table('orders')
                    ->where('created_at', 'LIKE', $date . '%')
                    ->count();

                $revenue[] = (float)$dayRevenue;
                $orders[] = $dayOrders;
            }
        } elseif ($period === 'year') {
            // Last 12 months
            for ($i = 11; $i >= 0; $i--) {
                $month = date('Y-m', strtotime("-{$i} months"));
                $labels[] = date('M Y', strtotime($month . '-01'));

                $monthRevenue = QueryBuilder::table('orders')
                    ->whereIn('status', ['paid', 'delivered', 'completed'])
                    ->where('created_at', 'LIKE', $month . '%')
                    ->sum('total');
                $monthOrders = QueryBuilder::table('orders')
                    ->where('created_at', 'LIKE', $month . '%')
                    ->count();

                $revenue[] = (float)$monthRevenue;
                $orders[] = $monthOrders;
            }
        } else {
            // Last 30 days (month)
            for ($i = 29; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-{$i} days"));
                $labels[] = date('d/m', strtotime($date));

                $dayRevenue = QueryBuilder::table('orders')
                    ->whereIn('status', ['paid', 'delivered', 'completed'])
                    ->where('created_at', 'LIKE', $date . '%')
                    ->sum('total');
                $dayOrders = QueryBuilder::table('orders')
                    ->where('created_at', 'LIKE', $date . '%')
                    ->count();

                $revenue[] = (float)$dayRevenue;
                $orders[] = $dayOrders;
            }
        }

        return $this->success([
            'labels'  => $labels,
            'revenue' => $revenue,
            'orders'  => $orders,
            'period'  => $period,
        ]);
    }

    /**
     * GET /api/v1/admin/analytics/activity
     */
    public function activityLog(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $activities = [];

        // Recent orders
        $recentOrders = QueryBuilder::table('orders')
            ->select('id', 'item_name', 'customer_name', 'total', 'status', 'created_at')
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->get();

        foreach ($recentOrders as $order) {
            $o = (array)$order;
            $activities[] = [
                'type'      => 'order',
                'icon'      => '📦',
                'title'     => "طلب جديد: {$o['item_name']}",
                'subtitle'  => $o['customer_name'] . ' - ' . number_format($o['total']) . ' ج.م',
                'status'    => $o['status'],
                'timestamp' => $o['created_at'],
            ];
        }

        // Recent users
        $recentUsers = QueryBuilder::table('users')
            ->select('id', 'name', 'email', 'created_at')
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->get();

        foreach ($recentUsers as $user) {
            $u = (array)$user;
            $activities[] = [
                'type'      => 'user',
                'icon'      => '👤',
                'title'     => "مستخدم جديد: {$u['name']}",
                'subtitle'  => $u['email'],
                'status'    => 'registered',
                'timestamp' => $u['created_at'],
            ];
        }

        // Recent subscriptions
        $recentSubs = QueryBuilder::table('subscriptions')
            ->select('subscriptions.*', 'users.name as user_name')
            ->join('users', 'users.id', '=', 'subscriptions.user_id')
            ->orderBy('subscriptions.created_at', 'DESC')
            ->limit(5)
            ->get();

        foreach ($recentSubs as $sub) {
            $s = (array)$sub;
            $activities[] = [
                'type'      => 'subscription',
                'icon'      => '🔄',
                'title'     => "اشتراك جديد: {$s['plan_name_ar']}",
                'subtitle'  => $s['user_name'] . ' - ' . number_format($s['price']) . ' ج.م',
                'status'    => $s['status'],
                'timestamp' => $s['created_at'],
            ];
        }

        // Recent contact messages
        $recentMessages = QueryBuilder::table('contact_messages')
            ->select('id', 'name', 'email', 'service', 'created_at')
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->get();

        foreach ($recentMessages as $msg) {
            $m = (array)$msg;
            $activities[] = [
                'type'      => 'message',
                'icon'      => '💬',
                'title'     => "رسالة تواصل: {$m['name']}",
                'subtitle'  => $m['service'] ?: 'استفسار عام',
                'status'    => 'new',
                'timestamp' => $m['created_at'],
            ];
        }

        // Sort by timestamp
        usort($activities, function($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });

        return $this->success(array_slice($activities, 0, 15));
    }

    /**
     * GET /api/v1/admin/analytics/top-templates
     */
    public function topTemplates(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $templates = QueryBuilder::table('templates')
            ->select('id', 'name', 'slug', 'type', 'egp_price', 'sales', 'rating', 'color')
            ->where('status', 'active')
            ->orderBy('sales', 'DESC')
            ->limit(5)
            ->get();

        $items = array_map(function($t) {
            $t = (array)$t;
            $t['revenue'] = (float)($t['egp_price'] * $t['sales']);
            return $t;
        }, $templates);

        return $this->success($items);
    }



    // ============================================================
    //  EMAIL NOTIFICATIONS
    // ============================================================

    private function sendEmailNotification(string $to, string $subject, string $body): bool
    {
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: Elmoorx <noreply@elmoorx.com>',
        ];

        $htmlBody = '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">'
                  . '<style>body{font-family:Cairo,Arial,sans-serif;background:#0a0f1c;color:#f8fafc;padding:20px;}'
                  . '.container{max-width:600px;margin:0 auto;background:#111827;border-radius:16px;padding:30px;border:1px solid rgba(0,240,255,0.2);}'
                  . '.logo{font-size:24px;font-weight:800;color:#00f0ff;text-align:center;margin-bottom:20px;}'
                  . '.content{color:#cbd5e1;line-height:1.8;font-size:14px;}'
                  . '.footer{margin-top:24px;padding-top:16px;border-top:1px solid rgba(255,255,255,0.1);font-size:12px;color:#64748b;text-align:center;}'
                  . '</style></head><body><div class="container">'
                  . '<div class="logo">Elmoorx</div>'
                  . '<div class="content">' . $body . '</div>'
                  . '<div class="footer">(c) ' . date('Y') . ' Elmoorx</div>'
                  . '</div></body></html>';

        return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $htmlBody, implode("\r\n", $headers));
    }

    private function notifyAdmin(string $type, string $title, string $message): void
    {
        $admins = QueryBuilder::table('users')->where('role', 'admin')->where('active', 1)->get();
        foreach ($admins as $admin) {
            $this->sendEmailNotification($admin->email, $title, $message);
        }
    }

    // ============================================================
    //  EXPORT
    // ============================================================

    public function exportData(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $type = $params['type'] ?? '';
        $format = $request->query('format', 'json');
        $allowedTypes = ['users', 'orders', 'subscriptions', 'messages', 'templates'];

        if (!in_array($type, $allowedTypes)) {
            return $this->error('نوع غير صالح', 422);
        }

        $data = [];
        switch ($type) {
            case 'users':
                $data = QueryBuilder::table('users')->select('id', 'name', 'email', 'phone', 'city', 'role', 'status', 'created_at')->orderBy('created_at', 'DESC')->get();
                break;
            case 'orders':
                $data = QueryBuilder::table('orders')->select('id', 'item_name', 'customer_name', 'customer_email', 'total', 'payment_method', 'status', 'created_at')->orderBy('created_at', 'DESC')->get();
                break;
            case 'subscriptions':
                $data = QueryBuilder::table('subscriptions')->select('subscriptions.*', 'users.name as user_name')->join('users', 'users.id', '=', 'subscriptions.user_id')->orderBy('subscriptions.created_at', 'DESC')->get();
                break;
            case 'messages':
                $data = QueryBuilder::table('contact_messages')->select('id', 'name', 'email', 'service', 'budget', 'message', 'status', 'created_at')->orderBy('created_at', 'DESC')->get();
                break;
            case 'templates':
                $data = QueryBuilder::table('templates')->select('id', 'name', 'slug', 'type', 'egp_price', 'sales', 'rating', 'status')->orderBy('created_at', 'DESC')->get();
                break;
        }

        if ($format === 'csv') {
            $csv = '';
            if (!empty($data)) {
                $headers = array_keys((array)$data[0]);
                $csv = implode(',', $headers) . "\n";
                foreach ($data as $row) {
                    $row = (array)$row;
                    $values = array_map(function($v) { return '"' . str_replace('"', '""', $v ?? '') . '"'; }, $row);
                    $csv .= implode(',', $values) . "\n";
                }
            }
            return new Response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $type . '_' . date('Y-m-d') . '.csv"',
            ]);
        }

        return $this->success($data);
    }

    // ============================================================
    //  CACHE
    // ============================================================

    public function clearCache(Request $request, array $params): Response
    {
        $authError = $this->requireAdmin($request);
        if ($authError !== null) return $authError;

        $files = glob(sys_get_temp_dir() . '/elmoorx_cache_*.json');
        $count = 0;
        foreach ($files as $file) { @unlink($file); $count++; }

        return $this->success(['cleared' => $count], 200, 'تم مسح الكاش');
    }

}
