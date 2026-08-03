<?php
/**
 * config/schedule.php - تعريف المهام المجدولة
 *
 * هذه المهام تُنفّذ عبر: php zfast schedule:run
 *
 * لإعداد cron job لتشغيلها تلقائياً كل دقيقة:
 *   * * * * * cd /path/to/project && php zfast schedule:run >> /dev/null 2>&1
 *
 * @var \ZFast\System\Console\Scheduler $scheduler (optional, passed by schedule:run command)
 */

use ZFast\System\Console\Scheduler;

// إذا لم يتم تمرير $scheduler (مثلاً عند تحميل الإعدادات من build)، نتخطى
if (!isset($scheduler) || !$scheduler instanceof Scheduler) {
    return;
}

// ============================================================
//  أمثلة على المهام المجدولة (أزل التعليق لتشغيلها)
// ============================================================

// تنظيف الكاش المنتهي - يومياً
$filesystem = dirname(__DIR__) . '/storage/cache';
$scheduler->call(function () use ($filesystem) {
    // تنظيف ملفات .cache المنتهية
    $deleted = 0;
    foreach (glob($filesystem . '/*.cache') ?: [] as $file) {
        $content = @file_get_contents($file);
        if ($content === false) continue;
        $data = @unserialize($content);
        if ($data === false) { @unlink($file); $deleted++; continue; }
        if (isset($data['expires_at']) && $data['expires_at'] > 0 && $data['expires_at'] < time()) {
            @unlink($file);
            $deleted++;
        }
    }
}, 'Cleanup expired cache files')->daily()->withoutOverlapping();

// تنظيف السجلات القديمة - أسبوعياً
$scheduler->call(function () {
    $logPath = dirname(__DIR__) . '/storage/logs';
    $cutoff = time() - (30 * 86400);
    $deleted = 0;
    foreach (glob($logPath . '/*.log*') ?: [] as $file) {
        if (filemtime($file) < $cutoff) {
            @unlink($file);
            $deleted++;
        }
    }
}, 'Cleanup old log files (older than 30 days)')->weekly()->withoutOverlapping();

// تنظيف الجلسات المنتهية - يومياً
$scheduler->call(function () {
    $sessionPath = dirname(__DIR__) . '/storage/sessions';
    if (!is_dir($sessionPath)) return;
    $maxLifetime = 7200;
    $cutoff = time() - $maxLifetime;
    $deleted = 0;
    foreach (glob($sessionPath . '/sess_*') ?: [] as $file) {
        if (filemtime($file) < $cutoff) {
            @unlink($file);
            $deleted++;
        }
    }
}, 'Cleanup expired sessions')->daily()->withoutOverlapping();
