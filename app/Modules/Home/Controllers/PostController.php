<?php
/**
 * PostController - مثال متقدم على متحكم يستخدم قاعدة البيانات والكاش
 *
 * يوضح أفضل الممارسات:
 * - استخدام Query Builder مع JOIN
 * - استخدام الكاش لتقليل الاستعلامات
 * - استخدام Sanitizer للمدخلات
 * - معالجة الأخطاء
 *
 * @package App\Modules\Home\Controllers
 */

namespace App\Modules\Home\Controllers;

use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\Database\QueryBuilder;
use ZFast\System\Database\Connection;
use ZFast\System\Security\Sanitizer;
use ZFast\System\Security\Csrf;
use App\Modules\BaseController;

class PostController extends BaseController
{
    /**
     * عرض قائمة المنشورات مع pagination
     */
    public function index(Request $request, array $params): Response
    {
        $page    = Sanitizer::int($request->query('page', 1), 1, 1000);
        $perPage = 10;

        // محاولة الكاش أولاً (10 دقائق)
        $cacheKey = "posts.page.{$page}";
        $posts    = cache()->remember($cacheKey, function () use ($page, $perPage) {
            return QueryBuilder::table('posts')
                ->select('posts.*', 'users.name as author_name')
                ->join('users', 'users.id', '=', 'posts.user_id')
                ->where('posts.published', 1)
                ->latest('posts.created_at')
                ->forPage($page, $perPage)
                ->get();
        }, 600);

        // عدّاد إجمالي (مع كاش)
        $total = cache()->remember('posts.total', function () {
            return QueryBuilder::table('posts')->where('published', 1)->count();
        }, 600);

        $totalPages = (int)ceil($total / $perPage);

        return $this->view('Home/Views/posts', [
            'title'      => 'المنشورات',
            'posts'      => $posts,
            'page'       => $page,
            'totalPages' => $totalPages,
        ]);
    }

    /**
     * عرض منشور واحد بالـ slug
     */
    public function show(Request $request, array $params): Response
    {
        $slug = Sanitizer::slug($params['slug'] ?? '');

        if ($slug === '') {
            return $this->redirect('/posts');
        }

        $cacheKey = "post.{$slug}";

        $post = cache()->remember($cacheKey, function () use ($slug) {
            return QueryBuilder::table('posts')
                ->select('posts.*', 'users.name as author_name', 'users.email as author_email')
                ->join('users', 'users.id', '=', 'posts.user_id')
                ->where('posts.slug', $slug)
                ->where('posts.published', 1)
                ->first();
        }, 3600);

        if (!$post) {
            return new Response('المنشور غير موجود', 404);
        }

        // زيادة عداد المشاهدات (بدون كاش - تحديث فوري)
        QueryBuilder::table('posts')
            ->where('id', $post['id'])
            ->update(['views' => $post['views'] + 1]);

        return $this->view('Home/Views/post', [
            'title' => $post['title'],
            'post'  => $post,
        ]);
    }

    /**
     * إنشاء منشور جديد (POST)
     */
    public function store(Request $request, array $params): Response
    {
        // التحقق من CSRF
        if (!Csrf::verify($request->post('_token'))) {
            return $this->json(['error' => 'Invalid CSRF token'], 419);
        }

        // تنظيف المدخلات
        $data = Sanitizer::array($request->post(), [
            'title'   => 'string:255',
            'content' => 'string:10000',
        ]);

        // التحقق
        $errors = $this->validate($data, [
            'title'   => 'required|min:3|max:255',
            'content' => 'required|min:10',
        ]);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 422);
        }

        // الحصول على user_id من الجلسة (افتراضياً 1 للتجربة)
        $userId = $_SESSION['user_id'] ?? 1;

        // توليد slug
        $slug = Sanitizer::slug($data['title']);

        // التأكد من فرادة slug
        $existing = QueryBuilder::table('posts')->where('slug', $slug)->first();
        if ($existing) {
            $slug .= '-' . substr(md5(uniqid('', true)), 0, 6);
        }

        // الإدخال
        $id = QueryBuilder::table('posts')->insert([
            'user_id'    => $userId,
            'title'      => $data['title'],
            'slug'       => $slug,
            'content'    => $data['content'],
            'published'  => 1,
            'views'      => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // مسح الكاش المتأثر
        cache()->forget('posts.total');
        // مسح كل صفحات الكاش
        for ($i = 1; $i <= 100; $i++) {
            cache()->forget("posts.page.{$i}");
        }

        return $this->json([
            'success' => true,
            'id'      => $id,
            'slug'    => $slug,
            'redirect' => '/posts/' . $slug,
        ], 201);
    }

    /**
     * API: عرض كل المنشورات كـ JSON
     */
    public function apiIndex(Request $request, array $params): Response
    {
        $page    = Sanitizer::int($request->query('page', 1), 1, 1000);
        $perPage = Sanitizer::int($request->query('per_page', 15), 1, 100);

        $posts = QueryBuilder::table('posts')
            ->select('id', 'title', 'slug', 'views', 'created_at')
            ->where('published', 1)
            ->latest()
            ->forPage($page, $perPage)
            ->get();

        $total = QueryBuilder::table('posts')->where('published', 1)->count();

        return $this->json([
            'data'        => $posts,
            'meta'        => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => (int)ceil($total / $perPage),
            ],
            'query_count' => Connection::getQueryCount(),
            'memory_mb'   => round(memory_get_usage(true) / 1024 / 1024, 2),
        ]);
    }
}
