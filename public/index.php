<?php
/**
 * public/index.php - نقطة الدخول الوحيدة للإطار
 *
 * مُحسّن للأداء القصوى على InfinityFree:
 * - تحميل ملف واحد فقط bootstrap.php
 * - لا file operations إضافية
 * - لا session_start إلا عند الحاجة
 * - زمن التنفيذ المستهدف: < 3ms (قبل التطبيق)
 *
 * @package ZFast
 */

// ============================================================
//  تعريف المسار الأساسي
// ============================================================
define('ZFAST_BASE_PATH', dirname(__FILE__, 2));

// ============================================================
//  تحميل ملف .env مبكراً (قبل أي استخدام للمتغيرات)
// ============================================================
require_once ZFAST_BASE_PATH . '/system/Support/DotEnv.php';
\ZFast\System\Support\DotEnv::load(ZFAST_BASE_PATH . '/.env');

// ============================================================
//  إعداد الأخطاء حسب البيئة
// ============================================================
// قراءة البيئة (الآن من .env محمّل)
$appEnv = getenv('APP_ENV') ?: 'production';

if ($appEnv === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// ============================================================
//  إعدادات PHP مُحسّنة للأداء
// ============================================================
@ini_set('memory_limit', '128M');
@ini_set('max_execution_time', '30');
@ini_set('default_charset', 'UTF-8');
@ini_set('default_mimetype', 'text/html');
@ini_set('zlib.output_compression', '1');
@ini_set('realpath_cache_size', '4096K');
@ini_set('realpath_cache_ttl', '600');

// ============================================================
//  تطبيق HTTP headers الأمنية (في أقرب وقت)
// ============================================================
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ============================================================
//  تحميل bootstrap + تشغيل التطبيق
// ============================================================
require ZFAST_BASE_PATH . '/app/bootstrap.php';

$app = new \ZFast\System\Core\Application(ZFAST_BASE_PATH);
$app->run();
