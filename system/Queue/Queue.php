<?php
/**
 * Queue - نظام طوابير بسيط (file-based, بدون daemons)
 *
 * ميزات:
 * - يخزّن المهام في ملفات JSON
 * - يدعم أولويات (high, default, low)
 * - يدعم تأخيل المهام (delayed jobs)
 * - يعمل عبر cron job أو request
 * - without Redis أو Supervisor
 *
 * الاستخدام:
 *   Queue::push(SendEmailJob::class, ['to' => 'user@example.com', 'subject' => 'Hello']);
 *   php zfast queue:work
 *
 * @package ZFast\System\Queue
 */

namespace ZFast\System\Queue;

use Exception;

final class Queue
{
    private string $queuePath;
    private static ?Queue $instance = null;

    public function __construct(?string $queuePath = null)
    {
        $this->queuePath = $queuePath ?: dirname(__DIR__, 3) . '/storage/queue';

        if (!is_dir($this->queuePath)) {
            @mkdir($this->queuePath, 0755, true);
        }
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * إضافة مهمة للطابور
     */
    public function push(string $job, array $data = [], string $queue = 'default', int $delay = 0): string
    {
        $id = $this->generateId();

        $jobData = [
            'id'            => $id,
            'job'           => $job,
            'data'          => $data,
            'queue'         => $queue,
            'attempts'      => 0,
            'max_attempts'  => 3,
            'available_at'  => time() + $delay,
            'created_at'    => time(),
            'reserved_at'   => null,
        ];

        $filename = $this->getJobFile($queue, $id);
        file_put_contents($filename, json_encode($jobData, JSON_UNESCAPED_UNICODE), LOCK_EX);

        return $id;
    }

    public function pushHigh(string $job, array $data = []): string
    {
        return $this->push($job, $data, 'high');
    }

    public function pushLow(string $job, array $data = []): string
    {
        return $this->push($job, $data, 'low');
    }

    public function later(int $delay, string $job, array $data = [], string $queue = 'default'): string
    {
        return $this->push($job, $data, $queue, $delay);
    }

    /**
     * الحصول على المهمة التالية
     */
    public function pop(string $queue = 'default'): ?array
    {
        $jobs = $this->getPendingJobs($queue);

        if (empty($jobs) && $queue === 'default') {
            $jobs = $this->getPendingJobs('high');
            if (empty($jobs)) {
                $jobs = $this->getPendingJobs('low');
            }
        }

        if (empty($jobs)) {
            return null;
        }

        $job = $jobs[0];
        $this->markAsReserved($job);

        return $job;
    }

    /**
     * تنفيذ مهمة
     */
    public function run(array $job): mixed
    {
        $jobClass = $job['job'];

        if (!class_exists($jobClass)) {
            throw new Exception("Job class not found: {$jobClass}");
        }

        $instance = new $jobClass();

        if (!method_exists($instance, 'handle')) {
            throw new Exception("Job must have a 'handle' method: {$jobClass}");
        }

        return $instance->handle($job['data']);
    }

    /**
     * تعليم مهمة كمكتملة (حذفها)
     */
    public function complete(string $queue, string $id): void
    {
        $file = $this->getJobFile($queue, $id);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * تعليم مهمة كفاشلة
     */
    public function fail(string $queue, string $id, string $error): void
    {
        $file = $this->getJobFile($queue, $id);
        if (!is_file($file)) return;

        $job = json_decode(file_get_contents($file), true);
        $job['attempts']++;
        $job['last_error'] = $error;
        $job['failed_at'] = time();

        $failFile = $this->queuePath . '/failed/' . $id . '.json';
        @mkdir(dirname($failFile), 0755, true);
        file_put_contents($failFile, json_encode($job, JSON_PRETTY_PRINT), LOCK_EX);

        @unlink($file);
    }

    /**
     * الحصول على المهام المعلّقة
     */
    private function getPendingJobs(string $queue): array
    {
        $pattern = $this->queuePath . '/' . $queue . '/*.json';
        $files = glob($pattern);
        if ($files === false) return [];

        $jobs = [];
        $now = time();

        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content === false) continue;

            $job = json_decode($content, true);
            if (!is_array($job)) continue;

            if (isset($job['available_at']) && $job['available_at'] > $now) {
                continue;
            }

            if (isset($job['reserved_at']) && $job['reserved_at'] !== null) {
                if ($now - $job['reserved_at'] > 300) {
                    $job['reserved_at'] = null;
                    file_put_contents($file, json_encode($job), LOCK_EX);
                } else {
                    continue;
                }
            }

            $job['_file'] = $file;
            $jobs[] = $job;
        }

        usort($jobs, fn($a, $b) => $a['created_at'] <=> $b['created_at']);

        return $jobs;
    }

    /**
     * تعليم مهمة كمحمولة
     */
    private function markAsReserved(array $job): void
    {
        $file = $job['_file'] ?? null;
        if (!$file || !is_file($file)) return;

        unset($job['_file']);
        $job['reserved_at'] = time();

        file_put_contents($file, json_encode($job), LOCK_EX);
    }

    private function generateId(): string
    {
        return date('YmdHis') . '_' . bin2hex(random_bytes(8));
    }

    private function getJobFile(string $queue, string $id): string
    {
        $dir = $this->queuePath . '/' . $queue;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/' . $id . '.json';
    }

    /**
     * عدد المهام في طابور
     */
    public function size(string $queue = 'default'): int
    {
        return count($this->getPendingJobs($queue));
    }

    /**
     * عدد المهام الفاشلة
     */
    public function failedCount(): int
    {
        $files = glob($this->queuePath . '/failed/*.json');
        return $files === false ? 0 : count($files);
    }

    /**
     * إعادة محاولة مهمة فاشلة
     */
    public function retry(string $id): bool
    {
        $failFile = $this->queuePath . '/failed/' . $id . '.json';
        if (!is_file($failFile)) return false;

        $job = json_decode(file_get_contents($failFile), true);
        $job['attempts'] = 0;
        $job['reserved_at'] = null;
        $job['available_at'] = time();

        $newFile = $this->getJobFile($job['queue'], $job['id']);
        file_put_contents($newFile, json_encode($job), LOCK_EX);
        @unlink($failFile);

        return true;
    }

    /**
     * مسح كل المهام الفاشلة
     */
    public function flushFailed(): int
    {
        $files = glob($this->queuePath . '/failed/*.json');
        if ($files === false) return 0;

        $count = 0;
        foreach ($files as $file) {
            if (@unlink($file)) $count++;
        }

        return $count;
    }
}

if (!function_exists('queue')) {
    function queue(): Queue
    {
        return Queue::getInstance();
    }
}
