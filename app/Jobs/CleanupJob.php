<?php
/**
 * CleanupJob - Job لتنظيف الملفات المؤقتة
 *
 * @package App\Jobs
 */

namespace App\Jobs;

use ZFast\System\Queue\Job;
use ZFast\System\Support\Logger;

class CleanupJob extends Job
{
    public function handle(array $data): void
    {
        $path = $data['path'] ?? dirname(__DIR__, 2) . '/storage/cache';
        $maxAge = $data['max_age'] ?? 3600; // ساعة افتراضياً
        $pattern = $data['pattern'] ?? '*.cache';

        $deleted = 0;
        $files = glob($path . '/' . $pattern);

        if ($files === false) return;

        $cutoff = time() - $maxAge;

        foreach ($files as $file) {
            if (is_file($file) && filemtime($file) < $cutoff) {
                @unlink($file);
                $deleted++;
            }
        }

        // تسجيل في log
        $logger = new Logger(dirname(__DIR__, 2) . '/storage/logs');
        $logger->info("Cleanup completed", [
            'deleted' => $deleted,
            'path'    => $path,
        ]);
    }
}
