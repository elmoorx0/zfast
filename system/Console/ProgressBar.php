<?php
/**
 * ProgressBar - شريط التقدم للـ CLI
 *
 * @package ZFast\System\Console
 */

namespace ZFast\System\Console;

final class ProgressBar
{
    private int $total;
    private int $current = 0;
    private int $barWidth = 40;
    private float $startTime;
    private string $format = '[{bar}] {percent}% ({current}/{total}) {elapsed}s';

    public function __construct(int $total)
    {
        $this->total = $total;
        $this->startTime = microtime(true);
    }

    /**
     * بدء التقدم
     */
    public function start(): void
    {
        $this->render();
    }

    /**
     * تقدم بـ 1
     */
    public function advance(int $step = 1): void
    {
        $this->current = min($this->total, $this->current + $step);
        $this->render();
    }

    /**
     * تعيين القيمة الحالية
     */
    public function setCurrent(int $current): void
    {
        $this->current = max(0, min($this->total, $current));
        $this->render();
    }

    /**
     * إنهاء
     */
    public function finish(): void
    {
        $this->current = $this->total;
        $this->render();
        echo "\n";
    }

    /**
     * عرض الشريط
     */
    private function render(): void
    {
        $percent = $this->total > 0 ? ($this->current / $this->total) * 100 : 0;
        $filled = (int)round(($percent / 100) * $this->barWidth);
        $empty = $this->barWidth - $filled;

        $bar = str_repeat('█', $filled) . str_repeat('░', $empty);
        $elapsed = round(microtime(true) - $this->startTime, 1);

        $output = strtr($this->format, [
            '{bar}'     => $bar,
            '{percent}' => number_format($percent, 1),
            '{current}' => $this->current,
            '{total}'   => $this->total,
            '{elapsed}' => $elapsed,
        ]);

        // إعادة الكتابة على نفس السطر
        echo "\r" . $output;

        if ($this->current >= $this->total) {
            echo "\n";
        }
    }

    /**
     * تعيين تنسيق مخصص
     */
    public function setFormat(string $format): self
    {
        $this->format = $format;
        return $this;
    }

    /**
     * تعيين عرض الشريط
     */
    public function setWidth(int $width): self
    {
        $this->barWidth = $width;
        return $this;
    }
}
