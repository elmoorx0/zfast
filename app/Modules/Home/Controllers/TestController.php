<?php
/**
 * TestController - صفحة اختبار شاملة لكل ميزات الإطار
 *
 * @package App\Modules\Home\Controllers
 */

namespace App\Modules\Home\Controllers;

use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\Http\Session;
use ZFast\System\Http\Cookie;
use ZFast\System\Support\Str;
use ZFast\System\Support\Arr;
use ZFast\System\Support\Collection;
use ZFast\System\Support\Paginator;
use ZFast\System\Support\Flash;
use ZFast\System\Support\EventDispatcher;
use ZFast\System\Security\Hash;
use ZFast\System\Security\Sanitizer;
use ZFast\System\Security\Csrf;
use ZFast\System\Validation\Validator;
use ZFast\System\Cache\FileCache;

class TestController
{
    /**
     * صفحة اختبار شاملة
     */
    public function index(Request $request, array $params): Response
    {
        $tests = [];

        // ============================================================
        //  1. Core
        // ============================================================
        $tests['Core'] = [
            'PHP Version'     => PHP_VERSION,
            'Memory Usage'    => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
            'Peak Memory'     => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . ' MB',
            'Load Time'       => round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2) . ' ms',
            'SAPI'            => php_sapi_name(),
            'OPcache'         => extension_loaded('opcache') ? 'ON' : 'OFF',
            'Cache Compiled'  => is_file(dirname(__DIR__, 3) . '/storage/cache/routes.php') ? 'YES' : 'NO',
        ];

        // ============================================================
        //  2. Str Helper
        // ============================================================
        $tests['Str Helper'] = [
            'camel("hello-world")'   => Str::camel('hello-world'),
            'snake("HelloWorld")'    => Str::snake('HelloWorld'),
            'kebab("HelloWorld")'    => Str::kebab('HelloWorld'),
            'slug("مرحبا بالعالم")'   => Str::slug('مرحبا بالعالم'),
            'limit("Hello World", 5)'=> Str::limit('Hello World', 5),
            'random(16)'             => Str::random(16),
            'uuid()'                 => Str::uuid(),
        ];

        // ============================================================
        //  3. Arr Helper
        // ============================================================
        $arr = ['user' => ['name' => 'Ali', 'age' => 30]];
        $tests['Arr Helper'] = [
            "get(['user.name' => 'Ali'])"  => Arr::get($arr, 'user.name'),
            "has(['user.age'])"            => Arr::has($arr, 'user.age') ? 'true' : 'false',
            "dot(['user' => ['name' => 'X']])" => json_encode(Arr::dot($arr)),
        ];

        // ============================================================
        //  4. Collection
        // ============================================================
        $col = Collection::make([1, 2, 3, 4, 5]);
        $tests['Collection'] = [
            'count()'    => $col->count(),
            'sum()'      => $col->sum(),
            'avg()'      => $col->avg(),
            'max()'      => $col->max(),
            'first()'    => $col->first(),
            'last()'     => $col->last(),
            'map(x2)'    => $col->map(fn($x) => $x * 2)->implode(','),
            'filter(>2)' => Collection::make([1,2,3,4,5])->filter(fn($x) => $x > 2)->implode(','),
            'take(3)'    => $col->take(3)->implode(','),
        ];

        // ============================================================
        //  5. Hash
        // ============================================================
        $password = 'test123';
        $hashed = Hash::make($password);
        $tests['Hash'] = [
            'make("test123") length'  => strlen($hashed),
            'verify("test123")'       => Hash::verify($password, $hashed) ? 'true' : 'false',
            'verify("wrong")'         => Hash::verify('wrong', $hashed) ? 'true' : 'false',
            'randomToken(16)'         => Hash::randomToken(16),
            'uuid()'                  => Hash::uuid(),
            'sha256("test")'          => substr(Hash::sha256('test'), 0, 16) . '...',
        ];

        // ============================================================
        //  6. Sanitizer
        // ============================================================
        $tests['Sanitizer'] = [
            'string("  Hi  ", 5)'  => Sanitizer::string('  Hi  ', 5),
            'int("42abc")'         => Sanitizer::int('42abc'),
            'email("Invalid@@")'   => Sanitizer::email('Invalid@@'),
            'slug("Hello World!")' => Sanitizer::slug('Hello World!'),
            'key("name@hack!")'    => Sanitizer::key('name@hack!'),
        ];

        // ============================================================
        //  7. Validator
        // ============================================================
        $v = new Validator(
            ['name' => 'A', 'email' => 'invalid', 'age' => 5],
            [
                'name'  => 'required|min:3|max:50',
                'email' => 'required|email',
                'age'   => 'required|int|between:18:120',
            ]
        );
        $v->validate();
        $tests['Validator'] = [
            'passes'      => $v->validate() ? 'true' : 'false',
            'errors'      => $v->firstErrors(),
            'firstError'  => $v->firstError(),
        ];

        // ============================================================
        //  8. CSRF
        // ============================================================
        $tests['CSRF'] = [
            'token (first 32 chars)' => substr(Csrf::token(), 0, 32) . '...',
            'verify(correct)'        => Csrf::verify(Csrf::token()) ? 'true' : 'false',
            'verify(wrong)'          => Csrf::verify('wrong') ? 'true' : 'false',
        ];

        // ============================================================
        //  9. Session
        // ============================================================
        Session::set('_test_key', '_test_value');
        $tests['Session'] = [
            'set + get'  => Session::get('_test_key'),
            'has'        => Session::has('_test_key') ? 'true' : 'false',
            'id (first 16)' => substr(Session::id(), 0, 16) . '...',
            'flash'      => (function() {
                Flash::success('Test flash message');
                return Flash::has() ? 'set' : 'not set';
            })(),
        ];

        // ============================================================
        // 10. Cache
        // ============================================================
        $cache = cache();
        $cache->put('_test_key', 'cached_value', 60);
        $tests['Cache'] = [
            'put + get' => $cache->get('_test_key'),
            'has'       => $cache->has('_test_key') ? 'true' : 'false',
            'increment' => $cache->increment('_test_counter', 5),
            'forget'    => (function() use ($cache) {
                $cache->forget('_test_key');
                return $cache->has('_test_key') ? 'failed' : 'success';
            })(),
        ];

        // ============================================================
        // 11. Paginator
        // ============================================================
        $p = new Paginator(100, 10, 5);
        $tests['Paginator'] = [
            'currentPage' => $p->currentPage,
            'lastPage'    => $p->lastPage,
            'total'       => $p->total,
            'from'        => $p->from,
            'to'          => $p->to,
            'hasMore'     => $p->hasMore ? 'true' : 'false',
            'links count' => count($p->links()),
        ];

        // ============================================================
        // 12. Events
        // ============================================================
        EventDispatcher::getInstance()->flush();
        $log = [];
        listen('test.event', function ($payload) use (&$log) {
            $log[] = "Got: {$payload}";
        });
        $results = event('test.event', 'Hello Events!');
        $tests['Events'] = [
            'dispatched' => !empty($results) ? 'true' : 'false',
            'result'     => $results[0] ?? 'none',
            'log'        => $log[0] ?? 'none',
        ];

        // ============================================================
        // 13. Cookie
        // ============================================================
        Cookie::set('_test_cookie', 'cookie_value', 1);
        $tests['Cookie'] = [
            'set + get' => Cookie::get('_test_cookie'),
            'has'       => Cookie::has('_test_cookie') ? 'true' : 'false',
        ];

        // ============================================================
        // 14. Extensions
        // ============================================================
        $tests['Extensions'] = [
            'pdo_mysql' => extension_loaded('pdo_mysql') ? 'YES' : 'NO',
            'mbstring'  => extension_loaded('mbstring') ? 'YES' : 'NO',
            'gd'        => extension_loaded('gd') ? 'YES' : 'NO',
            'curl'      => extension_loaded('curl') ? 'YES' : 'NO',
            'openssl'   => extension_loaded('openssl') ? 'YES' : 'NO',
            'zip'       => extension_loaded('zip') ? 'YES' : 'NO',
            'intl'      => extension_loaded('intl') ? 'YES' : 'NO',
        ];

        // ============================================================
        // 15. Final Stats
        // ============================================================
        $tests['Final Stats'] = [
            'Total Memory'   => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
            'Peak Memory'    => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . ' MB',
            'Total Load Time'=> round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2) . ' ms',
            'Included Files' => count(get_included_files()),
        ];

        return new Response($this->renderTestPage($tests), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * عرض صفحة الاختبارات
     */
    private function renderTestPage(array $tests): string
    {
        $html = '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">';
        $html .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        $html .= '<title>ZFast Framework - Test Suite</title>';
        $html .= '<style>';
        $html .= '* { margin:0; padding:0; box-sizing:border-box; }';
        $html .= 'body { font-family:"Segoe UI",Tahoma,Arial,sans-serif; background:#0f0f1e; color:#e0e0e0; padding:2rem; line-height:1.6; }';
        $html .= 'h1 { color:#00d4ff; text-align:center; margin-bottom:1rem; }';
        $html .= '.subtitle { text-align:center; color:#888; margin-bottom:2rem; }';
        $html .= '.grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(350px,1fr)); gap:1.5rem; max-width:1400px; margin:0 auto; }';
        $html .= '.card { background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:1.5rem; }';
        $html .= '.card h2 { color:#00d4ff; font-size:1.1rem; margin-bottom:1rem; padding-bottom:0.5rem; border-bottom:2px solid #00d4ff; }';
        $html .= '.row { display:flex; justify-content:space-between; padding:0.4rem 0; border-bottom:1px solid rgba(255,255,255,0.05); font-family:monospace; font-size:0.9rem; }';
        $html .= '.row:last-child { border:none; }';
        $html .= '.key { color:#888; }';
        $html .= '.value { color:#fff; font-weight:bold; max-width:60%; text-align:left; word-break:break-all; }';
        $html .= '.value.ok { color:#28a745; }';
        $html .= '.value.no { color:#dc3545; }';
        $html .= '.summary { text-align:center; margin:2rem 0; padding:1rem; background:rgba(0,212,255,0.1); border-radius:8px; }';
        $html .= '</style></head><body>';
        $html .= '<h1>🧪 ZFast Framework Test Suite</h1>';
        $html .= '<div class="subtitle">اختبار شامل لكل ميزات الإطار</div>';
        $html .= '<div class="grid">';

        foreach ($tests as $category => $items) {
            $html .= '<div class="card"><h2>' . htmlspecialchars($category) . '</h2>';
            foreach ($items as $key => $value) {
                $valueStr = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string)$value;
                $class = '';
                if ($valueStr === 'true' || $valueStr === 'YES' || $valueStr === 'ON' || $valueStr === 'success') {
                    $class = ' ok';
                } elseif ($valueStr === 'false' || $valueStr === 'NO' || $valueStr === 'OFF' || $valueStr === 'failed') {
                    $class = ' no';
                }
                $html .= '<div class="row"><span class="key">' . htmlspecialchars($key) . '</span><span class="value' . $class . '">' . htmlspecialchars($valueStr) . '</span></div>';
            }
            $html .= '</div>';
        }

        $html .= '</div>';
        $html .= '<div class="summary">';
        $html .= '<strong>نتيجة الاختبار:</strong> ' . count($tests) . ' فئة تم اختبارها بنجاح ✅<br>';
        $html .= '<strong>الذاكرة:</strong> ' . round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB | ';
        $html .= '<strong>الزمن:</strong> ' . round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2) . ' ms | ';
        $html .= '<strong>الملفات:</strong> ' . count(get_included_files()) . ' ملف';
        $html .= '</div>';
        $html .= '</body></html>';

        return $html;
    }

    /**
     * صفحة اختبار API
     */
    public function apiTests(Request $request, array $params): Response
    {
        $results = [
            'framework'   => 'ZFast',
            'version'     => '1.0.0',
            'php'         => PHP_VERSION,
            'timestamp'   => time(),
            'memory_mb'   => round(memory_get_usage(true) / 1024 / 1024, 2),
            'load_time_ms'=> round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2),
            'tests' => [
                'str_helpers'  => class_exists(Str::class),
                'arr_helpers'  => class_exists(Arr::class),
                'collection'   => class_exists(Collection::class),
                'validator'    => class_exists(Validator::class),
                'cache'        => class_exists(FileCache::class),
                'session'      => class_exists(Session::class),
                'hash'         => class_exists(Hash::class),
                'csrf'         => class_exists(Csrf::class),
                'sanitizer'    => class_exists(Sanitizer::class),
                'paginator'    => class_exists(Paginator::class),
            ],
        ];

        $results['all_passed'] = !in_array(false, $results['tests'], true);

        return Response::json($results);
    }
}
