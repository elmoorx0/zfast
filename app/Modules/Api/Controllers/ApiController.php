<?php
/**
 * ApiController - Comprehensive RESTful API for ELMOORX Platform
 *
 * Endpoints:
 *  Auth:        /api/v1/auth/{register,login,logout,me,refresh,forgot-password,reset-password}
 *  User:        /api/v1/me, /api/v1/me/{update,change-password,stats,orders,subscriptions}
 *  Templates:   /api/v1/templates, /api/v1/templates/{slug}, /api/v1/templates/featured
 *  Orders:      /api/v1/orders, /api/v1/orders/{id}, /api/v1/orders/guest
 *  Subscriptions: /api/v1/subscriptions, /api/v1/subscriptions/{id}/cancel
 *  Coupons:     /api/v1/coupons/{code}/validate
 *  Posts/Blog:  /api/v1/posts, /api/v1/posts/{id}
 *  Public:      /api/v1/health, /api/v1/site-info
 *
 * @package App\Modules\Api\Controllers
 */

namespace App\Modules\Api\Controllers;

use Exception;
use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\Database\QueryBuilder;
use ZFast\System\Database\Connection;
use ZFast\System\Security\Sanitizer;
use ZFast\System\Security\Hash;
use ZFast\System\Auth\Jwt;

class ApiController
{
    // ============================================================
    //  Helpers
    // ============================================================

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
     * Get authenticated user from JWT token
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
        if (!$userId) {
            return null;
        }

        $user = QueryBuilder::table('users')->where('id', $userId)->where('active', 1)->first();
        if (!$user) {
            return null;
        }

        return (array)$user;
    }

    private function requireAuth(Request $request): ?Response
    {
        $user = $this->getAuthUser($request);
        if ($user === null) {
            return $this->error('غير مصرح. يجب تسجيل الدخول.', 401);
        }
        return null;
    }

    private function checkRateLimit(string $identifier, int $maxRequests = 60, int $perMinutes = 1): ?Response
    {
        // Simple rate limit using static cache
        static $counts = [];
        $key = $identifier . date('YmdHi');
        if (!isset($counts[$key])) {
            $counts[$key] = 0;
        }
        $counts[$key]++;

        if ($counts[$key] > $maxRequests) {
            return $this->error('تجاوز حد الطلبات المسموح.', 429, [
                'retry_after_seconds' => 60,
            ]);
        }
        return null;
    }

    private function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private function parseFeatures(?string $features): array
    {
        if (!$features) return [];
        $decoded = json_decode($features, true);
        return is_array($decoded) ? $decoded : [];
    }

    // ============================================================
    //  AUTH ENDPOINTS
    // ============================================================

    /**
     * POST /api/v1/auth/register
     */
    public function register(Request $request, array $params): Response
    {
        $rateLimit = $this->checkRateLimit($request->ip() . '.register', 5, 1);
        if ($rateLimit !== null) return $rateLimit;

        $data = $request->json();

        // Validate
        $name = trim($data['name'] ?? '');
        $email = trim(strtolower($data['email'] ?? ''));
        $password = $data['password'] ?? '';
        $phone = trim($data['phone'] ?? '');
        $city = trim($data['city'] ?? '');

        if (mb_strlen($name) < 2) {
            return $this->error('الاسم يجب أن يكون حرفين على الأقل', 422, ['name' => 'الاسم قصير جداً']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->error('البريد الإلكتروني غير صالح', 422, ['email' => 'بريد غير صالح']);
        }
        if (strlen($password) < 6) {
            return $this->error('كلمة المرور يجب أن تكون 6 أحرف على الأقل', 422, ['password' => 'كلمة المرور قصيرة']);
        }

        // Check if email exists
        $existing = QueryBuilder::table('users')->where('email', $email)->first();
        if ($existing) {
            return $this->error('البريد الإلكتروني مستخدم بالفعل', 409, ['email' => 'مستخدم بالفعل']);
        }

        // Create user
        $userId = QueryBuilder::table('users')->insert([
            'name'       => $name,
            'email'      => $email,
            'password'   => password_hash($password, PASSWORD_BCRYPT),
            'phone'      => $phone ?: null,
            'city'       => $city ?: null,
            'role'       => 'user',
            'status'     => 'active',
            'active'     => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Generate JWT
        $token = Jwt::encode([
            'user_id' => $userId,
            'email'   => $email,
            'role'    => 'user',
            'name'    => $name,
        ], 86400 * 7); // 7 days

        // Update last login
        QueryBuilder::table('users')->where('id', $userId)->update([
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login'    => date('Y-m-d H:i:s'),
        ]);

        $user = QueryBuilder::table('users')->where('id', $userId)->first();

        return $this->success([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => 86400 * 7,
            'user'       => $this->formatUser((array)$user),
        ], 201, 'تم إنشاء الحساب بنجاح');
    }

    /**
     * POST /api/v1/auth/login
     */
    public function login(Request $request, array $params): Response
    {
        $rateLimit = $this->checkRateLimit($request->ip() . '.login', 10, 1);
        if ($rateLimit !== null) return $rateLimit;

        $data = $request->json();
        $email = trim(strtolower($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        if (!$email || !$password) {
            return $this->error('البريد وكلمة المرور مطلوبان', 422);
        }

        $user = QueryBuilder::table('users')->where('email', $email)->first();
        if (!$user || !password_verify($password, $user['password'])) {
            return $this->error('بيانات غير صالحة', 401, ['password' => 'بيانات الدخول غير صحيحة']);
        }

        if ($user['active'] != 1 || $user['status'] === 'banned') {
            return $this->error('الحساب موقوف. تواصل مع الدعم.', 403);
        }

        // Generate JWT
        $token = Jwt::encode([
            'user_id' => $user['id'],
            'email'   => $user['email'],
            'role'    => $user['role'],
            'name'    => $user['name'],
        ], 86400 * 7);

        QueryBuilder::table('users')->where('id', $user['id'])->update([
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login'    => date('Y-m-d H:i:s'),
        ]);

        return $this->success([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => 86400 * 7,
            'user'       => $this->formatUser((array)$user),
        ], 200, 'تم تسجيل الدخول بنجاح');
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request, array $params): Response
    {
        // JWT is stateless — client just discards the token
        return $this->success(null, 200, 'تم تسجيل الخروج بنجاح');
    }

    /**
     * GET /api/v1/auth/me
     */
    public function me(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        return $this->success($this->formatUser($user), 200, 'OK');
    }

    /**
     * POST /api/v1/auth/refresh
     */
    public function refresh(Request $request, array $params): Response
    {
        $user = $this->getAuthUser($request);
        if ($user === null) {
            return $this->error('غير مصرح', 401);
        }

        $token = Jwt::encode([
            'user_id' => $user['id'],
            'email'   => $user['email'],
            'role'    => $user['role'],
            'name'    => $user['name'],
        ], 86400 * 7);

        return $this->success([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => 86400 * 7,
            'user'       => $this->formatUser($user),
        ], 200, 'تم تجديد الجلسة');
    }

    /**
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(Request $request, array $params): Response
    {
        $data = $request->json();
        $email = trim(strtolower($data['email'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->error('بريد غير صالح', 422);
        }

        $user = QueryBuilder::table('users')->where('email', $email)->first();
        // Always return success (don't leak whether email exists)
        return $this->success([
            'message' => 'إذا كان البريد مسجلاً، ستصلك رسالة استعادة',
        ], 200, 'تم إرسال الطلب');
    }

    /**
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(Request $request, array $params): Response
    {
        $data = $request->json();
        $token = $data['token'] ?? '';
        $newPassword = $data['newPassword'] ?? $data['password'] ?? '';

        if (strlen($newPassword) < 6) {
            return $this->error('كلمة المرور قصيرة', 422);
        }

        // In production: validate reset token from DB
        return $this->error('رمز الاستعادة غير صالح أو منتهي', 400);
    }

    // ============================================================
    //  USER PROFILE ENDPOINTS
    // ============================================================

    /**
     * GET /api/v1/me (alias for /auth/me)
     */
    public function getProfile(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        return $this->success($this->formatUser($user));
    }

    /**
     * PATCH /api/v1/me
     */
    public function updateProfile(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $data = $request->json();

        $update = [];
        if (isset($data['name']) && mb_strlen($data['name']) >= 2) {
            $update['name'] = trim($data['name']);
        }
        if (isset($data['phone'])) {
            $update['phone'] = trim($data['phone']) ?: null;
        }
        if (isset($data['city'])) {
            $update['city'] = trim($data['city']) ?: null;
        }
        if (isset($data['avatar'])) {
            $update['avatar'] = trim($data['avatar']) ?: null;
        }

        if (empty($update)) {
            return $this->error('لا توجد بيانات للتحديث', 422);
        }

        QueryBuilder::table('users')->where('id', $user['id'])->update($update);
        $updatedUser = QueryBuilder::table('users')->where('id', $user['id'])->first();

        return $this->success($this->formatUser((array)$updatedUser), 200, 'تم تحديث البيانات');
    }

    /**
     * POST /api/v1/me/change-password
     */
    public function changePassword(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $data = $request->json();
        $currentPassword = $data['currentPassword'] ?? '';
        $newPassword = $data['newPassword'] ?? '';

        if (strlen($newPassword) < 6) {
            return $this->error('كلمة المرور الجديدة قصيرة', 422);
        }

        $dbUser = QueryBuilder::table('users')->where('id', $user['id'])->first();
        if (!password_verify($currentPassword, $dbUser['password'])) {
            return $this->error('كلمة المرور الحالية غير صحيحة', 422);
        }

        QueryBuilder::table('users')->where('id', $user['id'])->update([
            'password' => password_hash($newPassword, PASSWORD_BCRYPT),
        ]);

        return $this->success(['message' => 'تم تغيير كلمة المرور'], 200, 'تم التحديث');
    }

    /**
     * GET /api/v1/me/stats
     */
    public function myStats(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);

        $ordersCount = QueryBuilder::table('orders')->where('user_id', $user['id'])->count();
        $templatesCount = QueryBuilder::table('orders')
            ->where('user_id', $user['id'])
            ->where('status', 'completed')
            ->count();
        $activeSubs = QueryBuilder::table('subscriptions')
            ->where('user_id', $user['id'])
            ->where('status', 'active')
            ->count();
        $totalSpent = QueryBuilder::table('orders')
            ->where('user_id', $user['id'])
            ->whereIn('status', ['paid', 'delivered', 'completed'])
            ->sum('total') ?? 0;

        return $this->success([
            'totalSpent'        => (float)$totalSpent,
            'templatesCount'    => $templatesCount,
            'activeSubsCount'   => $activeSubs,
            'ordersCount'       => $ordersCount,
        ]);
    }

    // ============================================================
    //  TEMPLATES ENDPOINTS
    // ============================================================

    /**
     * GET /api/v1/templates?page=1&per_page=12&type=frontend&featured=1
     */
    public function listTemplates(Request $request, array $params): Response
    {
        $page = max(1, (int)($request->query('page', 1)));
        $perPage = min(50, max(1, (int)($request->query('per_page', 12))));
        $type = $request->query('type');
        $featured = $request->query('featured');
        $search = $request->query('q');

        $qb = QueryBuilder::table('templates')->where('status', 'active');

        if ($type && $type !== 'all') {
            $qb->where('type', $type);
        }
        if ($featured === '1' || $featured === 'true') {
            $qb->where('featured', 1);
        }
        if ($search) {
            $qb->where('name', 'LIKE', "%{$search}%");
            $qb->orWhere('description', 'LIKE', "%{$search}%");
        }

        $total = (clone $qb)->count();
        $templates = $qb->orderBy('featured', 'DESC')
            ->orderBy('sales', 'DESC')
            ->forPage($page, $perPage)
            ->get();

        $items = array_map(fn($t) => $this->formatTemplate((array)$t), $templates);

        return $this->success([
            'items'      => $items,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $perPage)),
                'from'         => $total === 0 ? 0 : ($page - 1) * $perPage + 1,
                'to'           => min($page * $perPage, $total),
            ],
        ]);
    }

    /**
     * GET /api/v1/templates/featured
     */
    public function featuredTemplates(Request $request, array $params): Response
    {
        $templates = QueryBuilder::table('templates')
            ->where('status', 'active')
            ->where('featured', 1)
            ->orderBy('sales', 'DESC')
            ->limit(6)
            ->get();

        $items = array_map(fn($t) => $this->formatTemplate((array)$t), $templates);
        return $this->success($items);
    }

    /**
     * GET /api/v1/templates/{slug}
     */
    public function showTemplate(Request $request, array $params): Response
    {
        $slug = $params['slug'] ?? '';
        if (!$slug) {
            return $this->error('slug مطلوب', 422);
        }

        $template = QueryBuilder::table('templates')
            ->where('slug', $slug)
            ->where('status', 'active')
            ->first();

        if (!$template) {
            return $this->error('القالب غير موجود', 404);
        }

        // Get related templates (same type, excluding current)
        $related = QueryBuilder::table('templates')
            ->where('type', $template['type'])
            ->where('id', '!=', $template['id'])
            ->where('status', 'active')
            ->limit(4)
            ->get();

        return $this->success([
            ...$this->formatTemplate((array)$template),
            'related' => array_map(fn($t) => $this->formatTemplate((array)$t), $related),
        ]);
    }

    // ============================================================
    //  ORDERS ENDPOINTS
    // ============================================================

    /**
     * GET /api/v1/me/orders
     */
    public function myOrders(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $page = max(1, (int)($request->query('page', 1)));
        $perPage = min(50, max(1, (int)($request->query('limit', 20))));

        $qb = QueryBuilder::table('orders')->where('user_id', $user['id']);
        $total = (clone $qb)->count();
        $orders = $qb->orderBy('created_at', 'DESC')
            ->forPage($page, $perPage)
            ->get();

        $items = array_map(fn($o) => $this->formatOrder((array)$o), $orders);

        return $this->success([
            'items'      => $items,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $perPage)),
            ],
        ]);
    }

    /**
     * GET /api/v1/me/orders/{id}
     */
    public function showOrder(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $orderId = $params['id'] ?? '';

        $order = QueryBuilder::table('orders')
            ->where('id', $orderId)
            ->where('user_id', $user['id'])
            ->first();

        if (!$order) {
            return $this->error('الطلب غير موجود', 404);
        }

        return $this->success($this->formatOrder((array)$order));
    }

    /**
     * POST /api/v1/me/orders
     */
    public function createOrder(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $data = $request->json();

        $orderId = $this->generateUuid();
        $couponCode = $data['couponCode'] ?? null;
        $discount = 0;

        // Validate coupon if provided
        if ($couponCode) {
            $coupon = QueryBuilder::table('coupons')
                ->where('code', $couponCode)
                ->where('active', 1)
                ->first();
            if ($coupon) {
                if ($coupon->type === 'percentage') {
                    $discount = ($data['subtotal'] * $coupon->value) / 100;
                } else {
                    $discount = (float)$coupon->value;
                }
            }
        }

        QueryBuilder::table('orders')->insert([
            'id'                  => $orderId,
            'user_id'             => $user['id'],
            'item_name'           => $data['item']['name'] ?? '',
            'item_slug'           => $data['item']['slug'] ?? '',
            'item_type'           => $data['item']['type'] ?? '',
            'item_price'          => $data['item']['price'] ?? 0,
            'item_lang'           => $data['item']['lang'] ?? null,
            'item_color'          => $data['item']['color'] ?? null,
            'subtotal'            => $data['subtotal'] ?? 0,
            'discount'            => $discount,
            'processing_fee'      => $data['processingFee'] ?? 0,
            'total'               => $data['total'] ?? 0,
            'payment_method'      => $data['paymentMethod'] ?? '',
            'payment_method_name' => $data['paymentMethodName'] ?? '',
            'coupon_code'         => $couponCode,
            'customer_name'       => $data['customerName'] ?? $user['name'],
            'customer_phone'      => $data['customerPhone'] ?? '',
            'customer_email'      => $data['customerEmail'] ?? $user['email'],
            'customer_city'       => $data['customerCity'] ?? '',
            'customer_address'    => $data['customerAddress'] ?? null,
            'status'              => 'pending',
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        // Increment template sales
        if (!empty($data['item']['slug'])) {
            QueryBuilder::table('templates')
                ->where('slug', $data['item']['slug'])
                ->increment('sales');
        }

        $order = QueryBuilder::table('orders')->where('id', $orderId)->first();
        $this->notifyUser(
            $user['id'],
            'order',
            'طلب جديد تم إنشاؤه',
            "تم إنشاء طلبك للقالب: {$data['item']['name']} - رقم الطلب: " . substr($orderId, 0, 8),
            '/dashboard'
        );
        return $this->success($this->formatOrder((array)$order), 201, 'تم إنشاء الطلب بنجاح');
    }

    /**
     * POST /api/v1/orders/guest
     */
    public function createGuestOrder(Request $request, array $params): Response
    {
        $rateLimit = $this->checkRateLimit($request->ip() . '.guest_order', 5, 1);
        if ($rateLimit !== null) return $rateLimit;

        $data = $request->json();

        $orderId = $this->generateUuid();
        QueryBuilder::table('orders')->insert([
            'id'                  => $orderId,
            'user_id'             => null,
            'item_name'           => $data['item']['name'] ?? '',
            'item_slug'           => $data['item']['slug'] ?? '',
            'item_type'           => $data['item']['type'] ?? '',
            'item_price'          => $data['item']['price'] ?? 0,
            'item_lang'           => $data['item']['lang'] ?? null,
            'item_color'          => $data['item']['color'] ?? null,
            'subtotal'            => $data['subtotal'] ?? 0,
            'discount'            => $data['discount'] ?? 0,
            'processing_fee'      => $data['processingFee'] ?? 0,
            'total'               => $data['total'] ?? 0,
            'payment_method'      => $data['paymentMethod'] ?? '',
            'payment_method_name' => $data['paymentMethodName'] ?? '',
            'coupon_code'         => $data['couponCode'] ?? null,
            'customer_name'       => $data['customerName'] ?? '',
            'customer_phone'      => $data['customerPhone'] ?? '',
            'customer_email'      => $data['customerEmail'] ?? '',
            'customer_city'       => $data['customerCity'] ?? '',
            'customer_address'    => $data['customerAddress'] ?? null,
            'status'              => 'pending',
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        $order = QueryBuilder::table('orders')->where('id', $orderId)->first();
        $this->notifyUser(
            $user['id'],
            'order',
            'طلب جديد تم إنشاؤه',
            "تم إنشاء طلبك للقالب: {$data['item']['name']} - رقم الطلب: " . substr($orderId, 0, 8),
            '/dashboard'
        );
        return $this->success($this->formatOrder((array)$order), 201, 'تم إنشاء الطلب بنجاح');
    }

    /**
     * POST /api/v1/me/orders/{id}/cancel
     */
    public function cancelOrder(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $orderId = $params['id'] ?? '';

        $order = QueryBuilder::table('orders')
            ->where('id', $orderId)
            ->where('user_id', $user['id'])
            ->first();

        if (!$order) {
            return $this->error('الطلب غير موجود', 404);
        }

        if ($order['status'] !== 'pending') {
            return $this->error('لا يمكن إلغاء هذا الطلب', 422);
        }

        QueryBuilder::table('orders')->where('id', $orderId)->update([
            'status' => 'cancelled',
        ]);

        $order = QueryBuilder::table('orders')->where('id', $orderId)->first();
        return $this->success($this->formatOrder((array)$order), 200, 'تم إلغاء الطلب');
    }

    // ============================================================
    //  SUBSCRIPTIONS ENDPOINTS
    // ============================================================

    /**
     * GET /api/v1/me/subscriptions
     */
    public function mySubscriptions(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);

        $subs = QueryBuilder::table('subscriptions')
            ->where('user_id', $user['id'])
            ->orderBy('created_at', 'DESC')
            ->get();

        $items = array_map(fn($s) => $this->formatSubscription((array)$s), $subs);
        return $this->success($items);
    }

    /**
     * POST /api/v1/me/subscriptions
     */
    public function createSubscription(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $data = $request->json();

        $billing = $data['billing'] ?? 'monthly';
        $price = (float)($data['price'] ?? 0);
        $startDate = date('Y-m-d H:i:s');
        $endDate = $billing === 'yearly'
            ? date('Y-m-d H:i:s', strtotime('+1 year'))
            : date('Y-m-d H:i:s', strtotime('+1 month'));

        $subId = $this->generateUuid();
        QueryBuilder::table('subscriptions')->insert([
            'id'           => $subId,
            'user_id'      => $user['id'],
            'plan_name'    => $data['planName'] ?? '',
            'plan_name_ar' => $data['planNameAr'] ?? '',
            'app_name'     => $data['appName'] ?? null,
            'billing'      => $billing,
            'price'        => $price,
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'status'       => 'active',
            'auto_renew'   => $data['autoRenew'] ?? 0,
            'created_at'   => $startDate,
        ]);

        $sub = QueryBuilder::table('subscriptions')->where('id', $subId)->first();
        $this->notifyUser(
            $user['id'],
            'subscription',
            'اشتراك جديد تم تفعيله',
            "تم تفعيل اشتراكك في باقة: {$data['planNameAr']} - السعر: {$price} ج.م",
            '/dashboard'
        );
        return $this->success($this->formatSubscription((array)$sub), 201, 'تم إنشاء الاشتراك');
    }

    /**
     * POST /api/v1/me/subscriptions/{id}/cancel
     */
    public function cancelSubscription(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $subId = $params['id'] ?? '';

        $sub = QueryBuilder::table('subscriptions')
            ->where('id', $subId)
            ->where('user_id', $user['id'])
            ->first();

        if (!$sub) {
            return $this->error('الاشتراك غير موجود', 404);
        }

        QueryBuilder::table('subscriptions')->where('id', $subId)->update([
            'status'     => 'cancelled',
            'auto_renew' => 0,
        ]);

        $sub = QueryBuilder::table('subscriptions')->where('id', $subId)->first();
        return $this->success($this->formatSubscription((array)$sub), 200, 'تم إلغاء الاشتراك');
    }

    // ============================================================
    //  COUPONS ENDPOINTS
    // ============================================================

    /**
     * GET /api/v1/coupons/{code}/validate
     */
    public function validateCoupon(Request $request, array $params): Response
    {
        $code = $params['code'] ?? '';
        if (!$code) {
            return $this->error('كود الخصم مطلوب', 422);
        }

        $coupon = QueryBuilder::table('coupons')
            ->where('code', $code)
            ->where('active', 1)
            ->first();

        if (!$coupon) {
            return $this->error('كود الخصم غير صالح', 404);
        }

        if ($coupon['max_uses'] && $coupon['uses_count'] >= $coupon['max_uses']) {
            return $this->error('انتهت صلاحية هذا الكود', 422);
        }

        if ($coupon['valid_until'] && strtotime($coupon['valid_until']) < time()) {
            return $this->error('انتهت صلاحية هذا الكود', 422);
        }

        return $this->success([
            'code'       => $coupon['code'],
            'type'       => $coupon['type'],
            'value'      => (float)$coupon['value'],
            'max_uses'   => $coupon['max_uses'] ? (int)$coupon['max_uses'] : null,
            'valid_until' => $coupon['valid_until'],
        ], 200, 'كود صالح');
    }

    // ============================================================
    //  BLOG/POSTS ENDPOINTS (existing, kept for compatibility)
    // ============================================================

    public function listPosts(Request $request, array $params): Response
    {
        $page = max(1, (int)($request->query('page', 1)));
        $perPage = min(50, max(1, (int)($request->query('per_page', 15))));

        $qb = QueryBuilder::table('posts')
            ->select('id', 'title', 'slug', 'views', 'created_at')
            ->where('published', 1);

        $total = (clone $qb)->count();
        $posts = $qb->orderBy('created_at', 'DESC')
            ->forPage($page, $perPage)
            ->get();

        return $this->success([
            'items'      => $posts,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $perPage)),
            ],
        ]);
    }

    public function showPost(Request $request, array $params): Response
    {
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) return $this->error('معرّف غير صالح', 422);

        $post = QueryBuilder::table('posts')
            ->select('posts.*', 'users.name as author_name', 'users.email as author_email')
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->where('posts.id', $id)
            ->where('posts.published', 1)
            ->first();

        if (!$post) return $this->error('المنشور غير موجود', 404);

        // Increment views
        QueryBuilder::table('posts')->where('id', $id)->increment('views');

        return $this->success($post);
    }

    public function createPost(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $data = $request->json();

        if (mb_strlen($data['title'] ?? '') < 3) {
            return $this->error('العنوان قصير جداً', 422);
        }

        $slug = $this->slugify($data['title']);
        $existing = QueryBuilder::table('posts')->where('slug', $slug)->first();
        if ($existing) {
            $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        }

        $id = QueryBuilder::table('posts')->insert([
            'user_id'    => $user['id'],
            'title'      => $data['title'],
            'slug'       => $slug,
            'content'    => $data['content'] ?? '',
            'published'  => (int)($data['published'] ?? 1),
            'views'      => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->success(['id' => $id, 'slug' => $slug], 201, 'تم إنشاء المنشور');
    }

    public function updatePost(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        $post = QueryBuilder::table('posts')->where('id', $id)->first();
        if (!$post) return $this->error('المنشور غير موجود', 404);

        $data = $request->json();
        $update = [];
        if (isset($data['title'])) $update['title'] = $data['title'];
        if (isset($data['content'])) $update['content'] = $data['content'];
        if (isset($data['published'])) $update['published'] = (int)$data['published'];

        QueryBuilder::table('posts')->where('id', $id)->update($update);
        $post = QueryBuilder::table('posts')->where('id', $id)->first();
        return $this->success($post, 200, 'تم التحديث');
    }

    public function deletePost(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $id = (int)($params['id'] ?? 0);
        QueryBuilder::table('posts')->where('id', $id)->delete();
        return $this->success(null, 200, 'تم الحذف');
    }

    // ============================================================
    //  PUBLIC ENDPOINTS
    // ============================================================

    /**
     * GET /api/v1/site-info
     */
    public function siteInfo(Request $request, array $params): Response
    {
        $templatesCount = QueryBuilder::table('templates')->where('status', 'active')->count();
        $usersCount = QueryBuilder::table('users')->count();
        $ordersCount = QueryBuilder::table('orders')->count();

        return $this->success([
            'name'         => 'Elmoorx',
            'domain'       => 'elmoorx.com',
            'description'  => 'منصة برمجيات متكاملة لتطوير وبيع القوالب واستئجار التطبيقات',
            'stats'        => [
                'projects'   => 250,
                'templates'  => $templatesCount,
                'languages'  => 15,
                'support'    => '24/7',
            ],
            'counts'       => [
                'templates' => $templatesCount,
                'users'     => $usersCount,
                'orders'    => $ordersCount,
            ],
            'social' => [
                'email'   => 'hello@elmoorx.dev',
                'phone'   => '+20 100 000 0000',
                'location' => 'القاهرة، مصر • عن بُعد عالمياً',
            ],
        ]);
    }


    // ============================================================
    //  CONTACT MESSAGES
    // ============================================================

    /**
     * POST /api/v1/contact
     */
    public function submitContact(Request $request, array $params): Response
    {
        $rateLimit = $this->checkRateLimit($request->ip() . '.contact', 5, 1);
        if ($rateLimit !== null) return $rateLimit;

        $data = $request->json();

        $name = trim($data['name'] ?? '');
        $email = trim(strtolower($data['email'] ?? ''));
        $service = trim($data['service'] ?? '');
        $budget = trim($data['budget'] ?? '');
        $message = trim($data['message'] ?? '');

        // Validation
        if (mb_strlen($name) < 2) {
            return $this->error('الاسم يجب أن يكون حرفين على الأقل', 422, ['name' => 'الاسم قصير']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->error('البريد الإلكتروني غير صالح', 422, ['email' => 'بريد غير صالح']);
        }
        if (mb_strlen($message) < 10) {
            return $this->error('الرسالة يجب أن تكون 10 أحرف على الأقل', 422, ['message' => 'الرسالة قصيرة جداً']);
        }

        $id = QueryBuilder::table('contact_messages')->insert([
            'name'       => $name,
            'email'      => $email,
            'service'    => $service ?: null,
            'budget'     => $budget ?: null,
            'message'    => $message,
            'status'     => 'new',
            'ip_address' => $request->ip(),
            'user_agent' => substr($request->header('User-Agent') ?? '', 0, 1000),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Email notification to admins
        $adminCtrl = new \App\Modules\Api\Controllers\AdminApiController();
        $adminCtrl->notifyAdmin('contact', 'رسالة تواصل جديدة', "<p><strong>من:</strong> {$name}</p><p><strong>البريد:</strong> {$email}</p><p><strong>الرسالة:</strong> {$message}</p>");

        return $this->success([
            'id'      => $id,
            'message' => 'تم استلام رسالتك بنجاح. سنتواصل معك خلال 24 ساعة.',
        ], 201, 'تم إرسال الرسالة بنجاح');
    }


    // ============================================================
    //  BLOG ENDPOINTS
    // ============================================================

    /**
     * GET /api/v1/blog/posts?page=1&per_page=10&category=slug&q=search
     */
    public function listBlogPosts(Request $request, array $params): Response
    {
        $page = max(1, (int)($request->query('page', 1)));
        $perPage = min(50, max(1, (int)($request->query('per_page', 10))));
        $categorySlug = $request->query('category');
        $search = $request->query('q');

        $qb = QueryBuilder::table('posts')
            ->select('posts.*', 'blog_categories.name as category_name', 'blog_categories.slug as category_slug', 'blog_categories.color as category_color', 'users.name as author_name')
            ->join('blog_categories', 'blog_categories.id', '=', 'posts.category_id', 'LEFT')
            ->join('users', 'users.id', '=', 'posts.user_id', 'LEFT')
            ->where('posts.published', 1);

        if ($categorySlug) {
            $qb->where('blog_categories.slug', $categorySlug);
        }
        if ($search) {
            $qb->where('posts.title', 'LIKE', "%{$search}%");
            $qb->orWhere('posts.content', 'LIKE', "%{$search}%");
            $qb->orWhere('posts.excerpt', 'LIKE', "%{$search}%");
        }

        $total = (clone $qb)->count();
        $posts = $qb->orderBy('posts.featured', 'DESC')
            ->orderBy('posts.created_at', 'DESC')
            ->forPage($page, $perPage)
            ->get();

        $items = array_map(fn($p) => $this->formatBlogPost((array)$p), $posts);

        return $this->success([
            'items'      => $items,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int)ceil($total / $perPage)),
            ],
        ]);
    }

    /**
     * GET /api/v1/blog/posts/featured
     */
    public function featuredBlogPosts(Request $request, array $params): Response
    {
        $posts = QueryBuilder::table('posts')
            ->select('posts.*', 'blog_categories.name as category_name', 'blog_categories.slug as category_slug', 'blog_categories.color as category_color', 'users.name as author_name')
            ->join('blog_categories', 'blog_categories.id', '=', 'posts.category_id', 'LEFT')
            ->join('users', 'users.id', '=', 'posts.user_id', 'LEFT')
            ->where('posts.published', 1)
            ->where('posts.featured', 1)
            ->orderBy('posts.created_at', 'DESC')
            ->limit(5)
            ->get();

        $items = array_map(fn($p) => $this->formatBlogPost((array)$p), $posts);
        return $this->success($items);
    }

    /**
     * GET /api/v1/blog/posts/{slug}
     */
    public function showBlogPost(Request $request, array $params): Response
    {
        $slug = $params['slug'] ?? '';
        if (!$slug) return $this->error('slug مطلوب', 422);

        $post = QueryBuilder::table('posts')
            ->select('posts.*', 'blog_categories.name as category_name', 'blog_categories.slug as category_slug', 'blog_categories.color as category_color', 'users.name as author_name', 'users.email as author_email')
            ->join('blog_categories', 'blog_categories.id', '=', 'posts.category_id', 'LEFT')
            ->join('users', 'users.id', '=', 'posts.user_id', 'LEFT')
            ->where('posts.slug', $slug)
            ->where('posts.published', 1)
            ->first();

        if (!$post) return $this->error('المقال غير موجود', 404);
        $post = (array)$post;

        // Increment views
        QueryBuilder::table('posts')->where('id', $post['id'])->increment('views');

        // Get related posts (same category)
        $related = QueryBuilder::table('posts')
            ->select('posts.id', 'posts.title', 'posts.slug', 'posts.excerpt', 'posts.image', 'posts.created_at', 'posts.read_time', 'posts.views', 'blog_categories.name as category_name', 'blog_categories.slug as category_slug', 'blog_categories.color as category_color')
            ->join('blog_categories', 'blog_categories.id', '=', 'posts.category_id', 'LEFT')
            ->where('posts.category_id', $post['category_id'])
            ->where('posts.id', '!=', $post['id'])
            ->where('posts.published', 1)
            ->limit(3)
            ->get();

        return $this->success([
            ...$this->formatBlogPost($post),
            'related' => array_map(fn($r) => $this->formatBlogPost((array)$r, true), $related),
        ]);
    }

    /**
     * GET /api/v1/blog/categories
     */
    public function listBlogCategories(Request $request, array $params): Response
    {
        $categories = QueryBuilder::table('blog_categories')
            ->select('blog_categories.*')
            ->selectRaw('(SELECT COUNT(*) FROM posts WHERE posts.category_id = blog_categories.id AND posts.published = 1) as posts_count')
            ->orderBy('name', 'ASC')
            ->get();

        return $this->success($categories);
    }





    // ============================================================
    //  NOTIFICATIONS
    // ============================================================

    /**
     * GET /api/v1/me/notifications
     */
    public function myNotifications(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);

        $notifications = QueryBuilder::table('notifications')
            ->where('user_id', $user['id'])
            ->orderBy('created_at', 'DESC')
            ->limit(50)
            ->get();

        $items = array_map(function($n) {
            $n = (array)$n;
            return [
                'id'        => (string)$n['id'],
                'type'      => $n['type'],
                'title'     => $n['title'],
                'message'   => $n['message'],
                'data'      => !empty($n['data']) ? json_decode($n['data'], true) : null,
                'read'      => !empty($n['read_at']),
                'createdAt' => $n['created_at'],
            ];
        }, $notifications);

        $unreadCount = count(array_filter($items, fn($n) => !$n['read']));

        return $this->success([
            'items'       => $items,
            'unreadCount' => $unreadCount,
        ]);
    }

    /**
     * POST /api/v1/me/notifications/{id}/read
     */
    public function markNotificationRead(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);
        $id = (int)($params['id'] ?? 0);

        QueryBuilder::table('notifications')
            ->where('id', $id)
            ->where('user_id', $user['id'])
            ->update(['read_at' => date('Y-m-d H:i:s')]);

        return $this->success(null, 200, 'تم تعليم الإشعار كمقروء');
    }

    /**
     * POST /api/v1/me/notifications/read-all
     */
    public function markAllNotificationsRead(Request $request, array $params): Response
    {
        $authError = $this->requireAuth($request);
        if ($authError !== null) return $authError;

        $user = $this->getAuthUser($request);

        QueryBuilder::table('notifications')
            ->where('user_id', $user['id'])
            ->whereNull('read_at')
            ->update(['read_at' => date('Y-m-d H:i:s')]);

        return $this->success(null, 200, 'تم تعليم جميع الإشعارات كمقروءة');
    }



    // ============================================================
    //  BLOG COMMENTS
    // ============================================================

    /**
     * GET /api/v1/blog/posts/{slug}/comments
     */
    public function listPostComments(Request $request, array $params): Response
    {
        $slug = $params['slug'] ?? '';
        $post = QueryBuilder::table('posts')->where('slug', $slug)->where('published', 1)->first();
        if (!$post) return $this->error('المقال غير موجود', 404);
        $post = (array)$post;

        $comments = QueryBuilder::table('blog_comments')
            ->where('post_id', $post['id'])
            ->where('status', 'approved')
            ->orderBy('created_at', 'DESC')
            ->limit(50)
            ->get();

        $items = array_map(function($c) {
            $c = (array)$c;
            return [
                'id'        => (string)$c['id'],
                'name'      => $c['name'],
                'content'   => $c['content'],
                'createdAt' => $c['created_at'],
            ];
        }, $comments);

        return $this->success($items);
    }

    /**
     * POST /api/v1/blog/posts/{slug}/comments
     */
    public function addPostComment(Request $request, array $params): Response
    {
        $rateLimit = $this->checkRateLimit($request->ip() . '.comment', 5, 5);
        if ($rateLimit !== null) return $rateLimit;

        $slug = $params['slug'] ?? '';
        $post = QueryBuilder::table('posts')->where('slug', $slug)->where('published', 1)->first();
        if (!$post) return $this->error('المقال غير موجود', 404);
        $post = (array)$post;

        $user = $this->getAuthUser($request);
        $data = $request->json();

        $name = trim($data['name'] ?? '');
        $email = trim(strtolower($data['email'] ?? ''));
        $content = trim($data['content'] ?? '');

        if (mb_strlen($name) < 2) return $this->error('الاسم مطلوب', 422);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return $this->error('بريد غير صالح', 422);
        if (mb_strlen($content) < 3) return $this->error('التعليق قصير جداً', 422);

        $id = QueryBuilder::table('blog_comments')->insert([
            'post_id'    => $post['id'],
            'user_id'    => $user ? $user['id'] : null,
            'name'       => $name,
            'email'      => $email,
            'content'    => $content,
            'status'     => 'approved',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->success([
            'id'        => (string)$id,
            'name'      => $name,
            'content'   => $content,
            'createdAt' => date('Y-m-d H:i:s'),
        ], 201, 'تم إضافة تعليقك بنجاح');
    }

    // ============================================================
    //  TEMPLATE RATINGS
    // ============================================================

    /**
     * GET /api/v1/templates/{slug}/ratings
     */
    public function listTemplateRatings(Request $request, array $params): Response
    {
        $slug = $params['slug'] ?? '';
        $template = QueryBuilder::table('templates')->where('slug', $slug)->where('status', 'active')->first();
        if (!$template) return $this->error('القالب غير موجود', 404);
        $template = (array)$template;

        $ratings = QueryBuilder::table('template_ratings')
            ->where('template_id', $template['id'])
            ->where('status', 'approved')
            ->orderBy('created_at', 'DESC')
            ->limit(20)
            ->get();

        $items = array_map(function($r) {
            $r = (array)$r;
            return [
                'id'        => (string)$r['id'],
                'name'      => $r['name'],
                'rating'    => (int)$r['rating'],
                'review'    => $r['review'],
                'createdAt' => $r['created_at'],
            ];
        }, $ratings);

        $avgRating = QueryBuilder::table('template_ratings')
            ->where('template_id', $template['id'])
            ->where('status', 'approved')
            ->avg('rating');

        return $this->success([
            'items'    => $items,
            'average'  => round((float)$avgRating, 1),
            'count'    => count($items),
        ]);
    }

    /**
     * POST /api/v1/templates/{slug}/ratings
     */
    public function addTemplateRating(Request $request, array $params): Response
    {
        $rateLimit = $this->checkRateLimit($request->ip() . '.rating', 3, 5);
        if ($rateLimit !== null) return $rateLimit;

        $slug = $params['slug'] ?? '';
        $template = QueryBuilder::table('templates')->where('slug', $slug)->where('status', 'active')->first();
        if (!$template) return $this->error('القالب غير موجود', 404);
        $template = (array)$template;

        $user = $this->getAuthUser($request);
        $data = $request->json();

        $name = trim($data['name'] ?? '');
        $email = trim(strtolower($data['email'] ?? ''));
        $rating = (int)($data['rating'] ?? 0);
        $review = trim($data['review'] ?? '');

        if (mb_strlen($name) < 2) return $this->error('الاسم مطلوب', 422);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return $this->error('بريد غير صالح', 422);
        if ($rating < 1 || $rating > 5) return $this->error('التقييم يجب أن يكون 1-5', 422);

        // Check if user already rated
        if ($user) {
            $existing = QueryBuilder::table('template_ratings')
                ->where('template_id', $template['id'])
                ->where('user_id', $user['id'])
                ->first();
            if ($existing) {
                return $this->error('لقد قمت بتقييم هذا القالب من قبل', 409);
            }
        }

        $id = QueryBuilder::table('template_ratings')->insert([
            'template_id' => $template['id'],
            'user_id'     => $user ? $user['id'] : null,
            'name'        => $name,
            'email'       => $email,
            'rating'      => $rating,
            'review'      => $review ?: null,
            'status'      => 'approved',
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        // Update template average rating
        $avgRating = QueryBuilder::table('template_ratings')
            ->where('template_id', $template['id'])
            ->where('status', 'approved')
            ->avg('rating');
        QueryBuilder::table('templates')->where('id', $template['id'])->update([
            'rating' => round((float)$avgRating, 1),
        ]);

        return $this->success([
            'id'     => (string)$id,
            'rating' => $rating,
            'review' => $review,
        ], 201, 'تم إضافة تقييمك بنجاح');
    }

    /**
     * إنشاء إشعار للمستخدم
     */
    private function notifyUser(int $userId, string $type, string $title, string $message, ?string $link = null, ?array $data = null): void
    {
        QueryBuilder::table('notifications')->insert([
            'user_id'    => $userId,
            'type'       => $type,
            'title'      => $title,
            'message'    => $message,
            'data'       => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
            'read_at'    => null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    // ============================================================
    //  FORMATTERS
    // ============================================================

    private function formatUser(array $u): array
    {
        return [
            'id'              => (string)$u['id'],
            'name'            => $u['name'] ?? '',
            'email'           => $u['email'] ?? '',
            'phone'           => $u['phone'] ?? '',
            'city'            => $u['city'] ?? '',
            'avatar'          => $u['avatar'] ?? null,
            'emailVerified'   => !empty($u['email_verified_at']),
            'role'            => $u['role'] ?? 'user',
            'status'          => $u['status'] ?? 'active',
            'createdAt'       => $u['created_at'] ?? null,
            'lastLoginAt'     => $u['last_login_at'] ?? $u['last_login'] ?? null,
        ];
    }

    private function formatTemplate(array $t): array
    {
        return [
            'id'          => (string)$t['id'],
            'slug'        => $t['slug'],
            'name'        => $t['name'],
            'type'        => $t['type'],
            'typeLabel'   => $t['type_label'],
            'lang'        => $t['lang'],
            'desc'        => $t['description'] ?? '',
            'longDesc'    => $t['long_desc'] ?? '',
            'price'       => (float)$t['price'],
            'oldPrice'    => $t['old_price'] ? (float)$t['old_price'] : null,
            'egpPrice'    => (float)$t['egp_price'],
            'egpOldPrice' => $t['egp_old_price'] ? (float)$t['egp_old_price'] : null,
            'rating'      => (float)$t['rating'],
            'sales'       => (int)$t['sales'],
            'color'       => $t['color'],
            'features'    => $this->parseFeatures($t['features'] ?? null),
            'pages'       => (int)$t['pages'],
            'components'  => (int)$t['components'],
            'demoUrl'     => $t['demo_url'] ?? '#',
            'thumbnail'   => $t['thumbnail'] ?? null,
            'featured'    => (bool)$t['featured'],
            'lastUpdate'  => $t['updated_at'] ?? $t['created_at'],
        ];
    }

    private function formatOrder(array $o): array
    {
        return [
            'id'                => $o['id'],
            'userId'            => $o['user_id'] ? (string)$o['user_id'] : null,
            'item'              => [
                'name'  => $o['item_name'],
                'slug'  => $o['item_slug'],
                'type'  => $o['item_type'],
                'price' => (float)$o['item_price'],
                'lang'  => $o['item_lang'] ?? '',
                'color' => $o['item_color'] ?? '#00f0ff',
            ],
            'subtotal'          => (float)$o['subtotal'],
            'discount'          => (float)$o['discount'],
            'processingFee'     => (float)$o['processing_fee'],
            'total'             => (float)$o['total'],
            'paymentMethod'     => $o['payment_method'],
            'paymentMethodName' => $o['payment_method_name'],
            'couponCode'        => $o['coupon_code'] ?? null,
            'customerName'      => $o['customer_name'],
            'customerPhone'     => $o['customer_phone'],
            'customerEmail'     => $o['customer_email'],
            'customerCity'      => $o['customer_city'],
            'customerAddress'   => $o['customer_address'] ?? null,
            'status'            => $o['status'],
            'createdAt'         => $o['created_at'],
            'updatedAt'         => $o['updated_at'] ?? null,
        ];
    }

    private function formatSubscription(array $s): array
    {
        return [
            'id'         => $s['id'],
            'userId'     => (string)$s['user_id'],
            'planName'   => $s['plan_name'],
            'planNameAr' => $s['plan_name_ar'],
            'appName'    => $s['app_name'] ?? null,
            'billing'    => $s['billing'],
            'price'      => (float)$s['price'],
            'startDate'  => $s['start_date'],
            'endDate'    => $s['end_date'],
            'status'     => $s['status'],
            'autoRenew'  => (bool)$s['auto_renew'],
        ];
    }

    private function slugify(string $text): string
    {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = trim($text, '-');
        $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text) ?: $text;
        $text = strtolower(preg_replace('~[^-\w]+~', '', $text));
        return $text ?: 'item-' . time();
    }

    private function formatBlogPost(array $p, bool $summary = false): array
    {
        $tags = [];
        if (!empty($p['tags'])) {
            $tags = array_map('trim', explode(',', $p['tags']));
        }

        $post = [
            'id'            => (string)$p['id'],
            'title'         => $p['title'],
            'slug'          => $p['slug'],
            'excerpt'       => $p['excerpt'] ?? '',
            'authorName'    => $p['author_name'] ?? '',
            'views'         => (int)($p['views'] ?? 0),
            'readTime'      => (int)($p['read_time'] ?? 5),
            'tags'          => $tags,
            'image'         => $p['image'] ?? null,
            'featured'      => (bool)($p['featured'] ?? false),
            'createdAt'     => $p['created_at'] ?? null,
            'category'      => [
                'name'  => $p['category_name'] ?? 'عام',
                'slug'  => $p['category_slug'] ?? 'general',
                'color' => $p['category_color'] ?? '#00f0ff',
            ],
        ];

        if (!$summary) {
            $post['content'] = $p['content'] ?? '';
            $post['authorEmail'] = $p['author_email'] ?? null;
        }

        return $post;
    }

}