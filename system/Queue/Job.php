<?php
/**
 * Job - الفئة الأساسية للمهام (Queue Jobs)
 *
 * كل Job يجب أن يرث هذه الفئة ويُنفذ method handle()
 *
 * @package ZFast\System\Queue
 */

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
     * الحصول على التأخيل بين المحاولات
     */
    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }
}
