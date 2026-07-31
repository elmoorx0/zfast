<?php
/**
 * Scheduler - جدولة المهام (Cron-like)
 *
 * مُحسّن:
 * - بدون عمليات خلفية (daemons)
 * - يعمل عبر HTTP request أو cron
 * - يدعم expressions بسيطة
 * - يدعم withoutOverlapping
 *
 * الاستخدام:
 *   $scheduler = new Scheduler();
 *   $scheduler->command('cleanup:temp', function () { ... })->everyMinute();
 *   $scheduler->call(function () { ... })->daily();
 *   $scheduler->dispatch();  // تنفيذ المهام المستحقة
 *
 * ثم أضف cron: * * * * * php zfast schedule:run
 *
 * @package ZFast\System\Console
 */

namespace ZFast\System\Console;

use Closure;
use Exception;

final class Scheduler
{
    /**
     * المهام المسجّلة
     * @var array<int, ScheduledTask>
     */
    private array $tasks = [];

    private string $storagePath;

    public function __construct(?string $storagePath = null)
    {
        $this->storagePath = $storagePath ?: dirname(__DIR__, 3) . '/storage/framework/schedules';

        if (!is_dir($this->storagePath)) {
            @mkdir($this->storagePath, 0755, true);
        }
    }

    /**
     * تسجيل مهمة عبر closure
     */
    public function call(Closure $callback, string $description = ''): ScheduledTask
    {
        $task = new ScheduledTask($callback, $description);
        $this->tasks[] = $task;
        return $task;
    }

    /**
     * تنفيذ المهام المستحقة
     *
     * @return array  نتائج التنفيذ
     */
    public function dispatch(): array
    {
        $results = [];
        $now = time();

        foreach ($this->tasks as $task) {
            if (!$task->isDue($now)) {
                continue;
            }

            // التحقق من withoutOverlapping
            if ($task->shouldNotOverlap && $this->isRunning($task)) {
                $results[] = [
                    'task'      => $task->description,
                    'status'    => 'skipped',
                    'reason'    => 'already_running',
                ];
                continue;
            }

            // تعليم كمشغّلة
            if ($task->shouldNotOverlap) {
                $this->markAsRunning($task);
            }

            try {
                $startTime = microtime(true);
                ($task->callback)();
                $endTime = microtime(true);

                $results[] = [
                    'task'      => $task->description,
                    'status'    => 'success',
                    'duration'  => round(($endTime - $startTime) * 1000, 2) . 'ms',
                ];
            } catch (Exception $e) {
                $results[] = [
                    'task'      => $task->description,
                    'status'    => 'failed',
                    'error'     => $e->getMessage(),
                ];
            } finally {
                if ($task->shouldNotOverlap) {
                    $this->markAsCompleted($task);
                }
            }
        }

        return $results;
    }

    /**
     * هل المهمة قيد التشغيل؟
     */
    private function isRunning(ScheduledTask $task): bool
    {
        $lockFile = $this->getLockFile($task);
        if (!is_file($lockFile)) return false;

        // فحص timeout (5 دقائق افتراضياً)
        $mtime = filemtime($lockFile);
        if ($mtime === false) return false;

        return (time() - $mtime) < 300;
    }

    /**
     * تعليم المهمة كمشغّلة
     */
    private function markAsRunning(ScheduledTask $task): void
    {
        file_put_contents($this->getLockFile($task), time(), LOCK_EX);
    }

    /**
     * تعليم المهمة كمكتملة
     */
    private function markAsCompleted(ScheduledTask $task): void
    {
        @unlink($this->getLockFile($task));
    }

    /**
     * مسار ملف القفل
     */
    private function getLockFile(ScheduledTask $task): string
    {
        $hash = md5($task->description ?: spl_object_hash($task));
        return $this->storagePath . '/task_' . $hash . '.lock';
    }

    /**
     * الحصول على كل المهام
     */
    public function getTasks(): array
    {
        return $this->tasks;
    }
}

/**
 * ScheduledTask - مهمة مجدولة
 */
final class ScheduledTask
{
    public Closure $callback;
    public string $description;
    public ?string $expression = null;
    public ?int $everySeconds = null;
    public bool $shouldNotOverlap = false;
    public ?string $timezone = null;

    /**
     * آخر مرة تم فيها تشغيل المهمة
     */
    private ?int $lastRun = null;

    public function __construct(Closure $callback, string $description = '')
    {
        $this->callback = $callback;
        $this->description = $description;
    }

    /**
     * تشغيل كل N ثانية
     */
    public function everySecond(int $seconds = 1): self
    {
        $this->everySeconds = $seconds;
        return $this;
    }

    public function everyMinute(): self
    {
        return $this->everySecond(60);
    }

    public function everyFiveMinutes(): self
    {
        return $this->everySecond(300);
    }

    public function everyTenMinutes(): self
    {
        return $this->everySecond(600);
    }

    public function everyFifteenMinutes(): self
    {
        return $this->everySecond(900);
    }

    public function everyThirtyMinutes(): self
    {
        return $this->everySecond(1800);
    }

    public function hourly(): self
    {
        return $this->everySecond(3600);
    }

    public function daily(): self
    {
        return $this->everySecond(86400);
    }

    public function weekly(): self
    {
        return $this->everySecond(604800);
    }

    public function monthly(): self
    {
        return $this->everySecond(2592000);
    }

    /**
     * استخدام cron expression
     *
     * @param string $expression  (مثل: '0 2 * * *' ليومياً الساعة 2 صباحاً)
     */
    public function cron(string $expression): self
    {
        $this->expression = $expression;
        $this->everySeconds = null;
        return $this;
    }

    /**
     * عدم السماح بالتشغيل المتداخل
     */
    public function withoutOverlapping(): self
    {
        $this->shouldNotOverlap = true;
        return $this;
    }

    /**
     * هل المهمة مستحقة الآن؟
     */
    public function isDue(int $now): bool
    {
        if ($this->everySeconds !== null) {
            // فحص آخر مرة تم فيها التشغيل
            $lastRun = $this->getLastRun();
            if ($lastRun === null) return true;
            return ($now - $lastRun) >= $this->everySeconds;
        }

        if ($this->expression !== null) {
            return $this->matchCronExpression($this->expression, $now);
        }

        return false;
    }

    /**
     * مطابقة cron expression (مبسّط)
     */
    private function matchCronExpression(string $expression, int $now): bool
    {
        $parts = preg_split('/\s+/', trim($expression));
        if (count($parts) !== 5) return false;

        [$min, $hour, $day, $month, $weekday] = $parts;

        return $this->matchCronPart($min, (int)date('i', $now))
            && $this->matchCronPart($hour, (int)date('H', $now))
            && $this->matchCronPart($day, (int)date('j', $now))
            && $this->matchCronPart($month, (int)date('n', $now))
            && $this->matchCronPart($weekday, (int)date('w', $now));
    }

    /**
     * مطابقة جزء من cron expression
     */
    private function matchCronPart(string $part, int $value): bool
    {
        if ($part === '*') return true;

        // قائمة (1,5,10)
        if (str_contains($part, ',')) {
            foreach (explode(',', $part) as $p) {
                if ($this->matchCronPart($p, $value)) return true;
            }
            return false;
        }

        // range (1-5)
        if (str_contains($part, '-')) {
            [$from, $to] = explode('-', $part, 2);
            return $value >= (int)$from && $value <= (int)$to;
        }

        // step (*/5 or 1-10/2)
        if (str_contains($part, '/')) {
            [$range, $step] = explode('/', $part, 2);
            $step = (int)$step;

            if ($range === '*') {
                return $value % $step === 0;
            }

            if (str_contains($range, '-')) {
                [$from, $to] = explode('-', $range, 2);
                $valueInRange = $value >= (int)$from && $value <= (int)$to;
                $offset = (int)$from;
                return $valueInRange && (($value - $offset) % $step === 0);
            }
        }

        // قيمة واحدة
        return (int)$part === $value;
    }

    /**
     * الحصول على آخر تشغيل
     */
    private function getLastRun(): ?int
    {
        // نستخدم file mtime
        $file = $this->getLastRunFile();
        if (!is_file($file)) return null;

        $mtime = filemtime($file);
        return $mtime !== false ? $mtime : null;
    }

    /**
     * تسجيل وقت التشغيل
     */
    public function markRun(int $time): void
    {
        file_put_contents($this->getLastRunFile(), $time, LOCK_EX);
    }

    private function getLastRunFile(): string
    {
        $dir = dirname(__DIR__, 3) . '/storage/framework/schedules';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $hash = md5($this->description ?: spl_object_hash($this));
        return $dir . '/lastrun_' . $hash;
    }
}
