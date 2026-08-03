<?php
/**
 * Job - الفئة الأساسية للمهام (Queue Jobs)
 *
 * كل Job يجب أن يرث هذه الفئة ويُنفذ method handle()
 *
 * @package ZFast\System\Queue
 */

namespace ZFast\System\Queue;

abstract class Job
{
    /**
     * البيانات الممرّرة للـ Job
     */
    protected array $data = [];

    /**
     * عدد المحاولات
     */
    protected int $attempts = 0;

    /**
     * الحد الأقصى للمحاولات
     */
    protected int $maxAttempts = 3;

    /**
     * تأخيل بين المحاولات (بالثواني)
     */
    protected int $retryAfter = 60;

    /**
     * اسم الطابور الافتراضي
     */
    protected string $queue = 'default';

    /**
     * تأخيل قبل التنفيذ (بالثواني)
     */
    protected int $delay = 0;

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    /**
     * تنفيذ المهمة (يجب تنفيذها في الفئات الفرعية)
     *
     * @param array $data
     * @return mixed
     */
    abstract public function handle(array $data): mixed;

    /**
     * الحصول على عدد المحاولات
     */
    public function getAttempts(): int
    {
        return $this->attempts;
    }

    /**
     * زيادة عدد المحاولات
     */
    public function incrementAttempts(): void
    {
        $this->attempts++;
    }

    /**
     * هل يمكن إعادة المحاولة؟
     */
    public function canRetry(): bool
    {
        return $this->attempts < $this->maxAttempts;
    }

    /**
     * الحصول على الحد الأقصى للمحاولات
     */
    public function getMaxAttempts(): int
    {
        return $this->maxAttempts;
    }

    /**
     * تعيين الحد الأقصى للمحاولات
     */
    public function setMaxAttempts(int $max): self
    {
        $this->maxAttempts = $max;
        return $this;
    }

    /**
     * الحصول على التأخيل بين المحاولات
     */
    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }

    /**
     * تعيين التأخيل بين المحاولات
     */
    public function setRetryAfter(int $seconds): self
    {
        $this->retryAfter = $seconds;
        return $this;
    }

    /**
     * الحصول على اسم الطابور
     */
    public function getQueue(): string
    {
        return $this->queue;
    }

    /**
     * تعيين اسم الطابور
     */
    public function onQueue(string $queue): self
    {
        $this->queue = $queue;
        return $this;
    }

    /**
     * الحصول على التأخيل
     */
    public function getDelay(): int
    {
        return $this->delay;
    }

    /**
     * تعيين التأخيل (بالثواني)
     */
    public function delay(int $seconds): self
    {
        $this->delay = $seconds;
        return $this;
    }

    /**
     * الحصول على البيانات
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * تعيين البيانات
     */
    public function setData(array $data): self
    {
        $this->data = $data;
        return $this;
    }

    /**
     * دالة تُستدعى قبل التنفيذ (اختيارية)
     */
    public function beforeHandle(): void
    {
        // hook للتخصيص
    }

    /**
     * دالة تُستدعى بعد التنفيذ الناجح (اختيارية)
     */
    public function afterHandle(mixed $result): void
    {
        // hook للتخصيص
    }

    /**
     * دالة تُستدعى عند الفشل (اختيارية)
     */
    public function onFailure(\Throwable $e): void
    {
        // hook للتخصيص
    }

    /**
     * إرسال المهمة للطابور
     */
    public function dispatch(): string
    {
        return Queue::getInstance()->push(
            static::class,
            $this->data,
            $this->queue,
            $this->delay
        );
    }

    /**
     * إرسال المهمة للطابور (static)
     */
    public static function push(array $data = [], string $queue = 'default', int $delay = 0): string
    {
        return Queue::getInstance()->push(static::class, $data, $queue, $delay);
    }
}
