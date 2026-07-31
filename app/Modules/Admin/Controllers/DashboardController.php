<?php
/**
 * DashboardController - متحكم لوحة التحكم التجريبية
 *
 * @package App\Modules\Admin\Controllers
 */

namespace App\Modules\Admin\Controllers;

use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\Database\QueryBuilder;
use ZFast\System\Database\Connection;
use ZFast\System\Support\Str;
use App\Modules\BaseController;

class DashboardController extends BaseController
{
    /**
     * لوحة التحكم الرئيسية - عرض إحصائيات عامة
     */
    public function index(Request $request, array $params): Response
    {
        // الإحصائيات (مع الكاش)
        $stats = cache()->remember('dashboard.stats', function () {
            return [
                'users_count'    => QueryBuilder::table('users')->count(),
                'posts_count'    => QueryBuilder::table('posts')->count(),
                'published'      => QueryBuilder::table('posts')->where('published', 1)->count(),
                'total_views'    => (int)QueryBuilder::table('posts')->selectRaw('COALESCE(SUM(views), 0) as total')->value('total'),
                'recent_users'   => QueryBuilder::table('users')->latest()->limit(5)->get(),
                'top_posts'      => QueryBuilder::table('posts')
                                        ->select('title', 'slug', 'views', 'created_at')
                                        ->where('published', 1)
                                        ->orderBy('views', 'DESC')
                                        ->limit(5)
                                        ->get(),
            ];
        }, 300); // 5 دقائق

        $stats['memory_mb']     = round(memory_get_usage(true) / 1024 / 1024, 2);
        $stats['peak_memory']   = round(memory_get_peak_usage(true) / 1024 / 1024, 2);
        $stats['query_count']   = Connection::getQueryCount();
        $stats['php_version']   = PHP_VERSION;
        $stats['load_time_ms']  = round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2);

        return $this->view('Admin/Views/dashboard', [
            'title' => 'لوحة التحكم',
            'stats' => $stats,
        ]);
    }

    /**
     * عرض قائمة المستخدمين
     */
    public function users(Request $request, array $params): Response
    {
        $page    = max(1, (int)($request->query('page', 1)));
        $perPage = 10;
        $search  = $request->query('search', '');

        $qb = QueryBuilder::table('users');

        if ($search !== '') {
            $qb->whereLike('name', "%{$search}%")
               ->orWhereLike('email', "%{$search}%");
        }

        $total = $qb->count();
        $users = (clone $qb)->latest()->forPage($page, $perPage)->get();

        // بناء Paginator
        $paginator = new \ZFast\System\Support\Paginator(
            $total,
            $perPage,
            $page,
            '/admin/users?page={page}' . ($search ? "&search=" . urlencode($search) : '')
        );

        return $this->view('Admin/Views/users', [
            'title'     => 'المستخدمون',
            'users'     => $users,
            'paginator' => $paginator,
            'search'    => $search,
        ]);
    }

    /**
     * عرض قائمة المنشورات
     */
    public function posts(Request $request, array $params): Response
    {
        $page    = max(1, (int)($request->query('page', 1)));
        $perPage = 10;

        $qb = QueryBuilder::table('posts')
            ->select('posts.*', 'users.name as author_name')
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->latest('posts.created_at');

        $total = QueryBuilder::table('posts')->count();
        $posts = $qb->forPage($page, $perPage)->get();

        $paginator = new \ZFast\System\Support\Paginator(
            $total,
            $perPage,
            $page,
            '/admin/posts?page={page}'
        );

        return $this->view('Admin/Views/posts', [
            'title'     => 'المنشورات',
            'posts'     => $posts,
            'paginator' => $paginator,
        ]);
    }

    /**
     * إنشاء منشور جديد (نموذج)
     */
    public function createPost(Request $request, array $params): Response
    {
        $users = QueryBuilder::table('users')->orderBy('name', 'ASC')->get();

        return $this->view('Admin/Views/post_form', [
            'title'  => 'إنشاء منشور',
            'post'   => null,
            'users'  => $users,
            'errors' => [],
        ]);
    }

    /**
     * حفظ منشور جديد
     */
    public function storePost(Request $request, array $params): Response
    {
        $data = [
            'title'      => $request->post('title'),
            'content'    => $request->post('content'),
            'user_id'    => (int)$request->post('user_id'),
            'published'  => $request->post('published') ? 1 : 0,
        ];

        // التحقق
        $validator = new \ZFast\System\Validation\Validator($data, [
            'title'   => 'required|min:3|max:255',
            'content' => 'required|min:10',
            'user_id' => 'required|int',
        ]);

        if (!$validator->validate()) {
            $users = QueryBuilder::table('users')->orderBy('name', 'ASC')->get();

            return $this->view('Admin/Views/post_form', [
                'title'  => 'إنشاء منشور',
                'post'   => $data,
                'users'  => $users,
                'errors' => $validator->firstErrors(),
            ]);
        }

        // توليد slug فريد
        $slug = Str::slug($data['title']);
        $existing = QueryBuilder::table('posts')->where('slug', $slug)->first();
        if ($existing) {
            $slug .= '-' . substr(md5(uniqid('', true)), 0, 6);
        }

        $id = QueryBuilder::table('posts')->insert([
            'user_id'    => $data['user_id'],
            'title'      => $data['title'],
            'slug'       => $slug,
            'content'    => $data['content'],
            'published'  => $data['published'],
            'views'      => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // مسح الكاش المتأثر
        cache()->forget('dashboard.stats');
        cache()->forget('posts.total');

        return Response::redirect('/admin/posts');
    }

    /**
     * حذف منشور
     */
    public function deletePost(Request $request, array $params): Response
    {
        $id = (int)($params['id'] ?? 0);
        if ($id === 0) {
            return Response::redirect('/admin/posts');
        }

        QueryBuilder::table('posts')->where('id', $id)->delete();
        cache()->forget('dashboard.stats');
        cache()->forget('posts.total');

        return Response::redirect('/admin/posts');
    }

    /**
     * معلومات النظام
     */
    public function system(Request $request, array $params): Response
    {
        $info = [
            'php'           => PHP_VERSION,
            'sapi'          => php_sapi_name(),
            'os'            => PHP_OS,
            'server'        => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'memory_limit'  => ini_get('memory_limit'),
            'max_exec'      => ini_get('max_execution_time'),
            'upload_max'    => ini_get('upload_max_filesize'),
            'post_max'      => ini_get('post_max_size'),
            'opcache'       => extension_loaded('opcache') && (function_exists('opcache_get_status') ? (bool)(opcache_get_status(false) ?: false) : false),
            'extensions'    => [
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'mbstring'  => extension_loaded('mbstring'),
                'gd'        => extension_loaded('gd'),
                'curl'      => extension_loaded('curl'),
                'openssl'   => extension_loaded('openssl'),
                'zip'       => extension_loaded('zip'),
                'intl'      => extension_loaded('intl'),
            ],
            'cache_status'  => [
                'routes'    => is_file(dirname(__DIR__, 3) . '/storage/cache/routes.php'),
                'config'    => is_file(dirname(__DIR__, 3) . '/storage/cache/config.php'),
                'classmap'  => is_file(dirname(__DIR__, 3) . '/storage/cache/classmap.php'),
            ],
            'current_usage' => [
                'memory_mb'   => round(memory_get_usage(true) / 1024 / 1024, 2),
                'peak_mb'     => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
                'load_time_ms'=> round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2),
                'query_count' => Connection::getQueryCount(),
            ],
        ];

        return $this->view('Admin/Views/system', [
            'title' => 'معلومات النظام',
            'info'  => $info,
        ]);
    }
}
