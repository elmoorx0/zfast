<?php
/**
 * Profiler - مُحلّل الأداء البسيط
 *
 * ميزات:
 * - قياس زمن تنفيذ الأجزاء
 * - تتبع استهلاك الذاكرة
 * - عدد الاستعلامات
 * - تقرير نهائي
 *
 * الاستخدام:
 *   $profiler = Profiler::start();
 *   // ... code ...
 *   $profiler->checkpoint('db_query');
 *   // ... more code ...
 *   $report = $profiler->report();
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

use ZFast\System\Database\Connection;

final class Profiler
{
    private static ?Profiler $instance = null;

    private float $startTime;
    private int   $startMemory;
    private array $checkpoints = [];
    private array $queries = [];
    private bool  $enabled = true;

    private function __construct()
    {
        $this->startTime  = microtime(true);
        $this->startMemory = memory_get_usage();
    }

    /**
     * بدء الـ profiler
     */
    public static function start(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * الحصول على الـ instance
     */
    public static function getInstance(): ?self
    {
        return self::$instance;
    }

    /**
     * تعليم checkpoint
     */
    public function checkpoint(string $name, array $data = []): self
    {
        if (!$this->enabled) return $this;

        $this->checkpoints[] = [
            'name'      => $name,
            'time'      => microtime(true),
            'memory'    => memory_get_usage(),
            'peak'      => memory_get_peak_usage(),
            'data'      => $data,
            'queries'   => Connection::isConnected() ? Connection::getQueryCount() : 0,
        ];

        return $this;
    }

    /**
     * تعطيل/تفعيل
     */
    public function disable(): self
    {
        $this->enabled = false;
        return $this;
    }

    public function enable(): self
    {
        $this->enabled = true;
        return $this;
    }

    /**
     * الزمن الكلي منذ البداية
     */
    public function elapsed(): float
    {
        return microtime(true) - $this->startTime;
    }

    /**
     * الزمن بين checkpoint وآخر
     */
    public function durationBetween(string $from, string $to): ?float
    {
        $fromCp = null;
        $toCp = null;

        foreach ($this->checkpoints as $cp) {
            if ($cp['name'] === $from && $fromCp === null) $fromCp = $cp;
            if ($cp['name'] === $to) $toCp = $cp;
        }

        if ($fromCp === null || $toCp === null) return null;
        return $toCp['time'] - $fromCp['time'];
    }

    /**
     * تقرير شامل
     */
    public function report(): array
    {
        $endTime = microtime(true);
        $endMemory = memory_get_usage();

        $checkpointsReport = [];
        $lastTime = $this->startTime;
        $lastMemory = $this->startMemory;

        foreach ($this->checkpoints as $cp) {
            $checkpointsReport[] = [
                'name'           => $cp['name'],
                'time_from_start' => round(($cp['time'] - $this->startTime) * 1000, 2) . ' ms',
                'duration_since_last' => round(($cp['time'] - $lastTime) * 1000, 2) . ' ms',
                'memory_delta'   => $this->formatBytes($cp['memory'] - $lastMemory),
                'memory_total'   => $this->formatBytes($cp['memory']),
                'memory_peak'    => $this->formatBytes($cp['peak']),
                'queries'        => $cp['queries'],
                'data'           => $cp['data'],
            ];
            $lastTime = $cp['time'];
            $lastMemory = $cp['memory'];
        }

        return [
            'total_time'    => round(($endTime - $this->startTime) * 1000, 2) . ' ms',
            'total_memory'  => $this->formatBytes($endMemory - $this->startMemory),
            'peak_memory'   => $this->formatBytes(memory_get_peak_usage()),
            'checkpoints'   => $checkpointsReport,
            'checkpoints_count' => count($this->checkpoints),
            'total_queries' => Connection::isConnected() ? Connection::getQueryCount() : 0,
            'included_files' => count(get_included_files()),
        ];
    }

    /**
     * عرض التقرير كـ HTML (للتطوير)
     */
    public function renderHtml(): string
    {
        $report = $this->report();

        $html = '<div style="background:#1a1a2e;color:#e0e0e0;font-family:monospace;padding:1rem;border-radius:8px;font-size:12px;direction:ltr;text-align:left;">';
        $html .= '<h3 style="color:#00d4ff;margin:0 0 10px;">Profiler Report</h3>';
        $html .= '<div style="margin-bottom:10px;">';
        $html .= "<span style='color:#888;'>Total Time:</span> <strong style='color:#28a745;'>{$report['total_time']}</strong> | ";
        $html .= "<span style='color:#888;'>Memory:</span> <strong style='color:#00d4ff;'>{$report['total_memory']}</strong> | ";
        $html .= "<span style='color:#888;'>Peak:</span> <strong style='color:#ffc107;'>{$report['peak_memory']}</strong> | ";
        $html .= "<span style='color:#888;'>Queries:</span> <strong style='color:#dc3545;'>{$report['total_queries']}</strong> | ";
        $html .= "<span style='color:#888;'>Files:</span> <strong>{$report['included_files']}</strong>";
        $html .= '</div>';

        if (!empty($report['checkpoints'])) {
            $html .= '<table style="width:100%;border-collapse:collapse;font-size:11px;">';
            $html .= '<tr style="background:rgba(0,212,255,0.1);"><th style="padding:4px;text-align:left;">Checkpoint</th><th>From Start</th><th>Since Last</th><th>Memory</th><th>Queries</th></tr>';

            foreach ($report['checkpoints'] as $cp) {
                $html .= '<tr style="border-bottom:1px solid rgba(255,255,255,0.1);">';
                $html .= "<td style='padding:4px;color:#00d4ff;'>{$cp['name']}</td>";
                $html .= "<td style='text-align:center;'>{$cp['time_from_start']}</td>";
                $html .= "<td style='text-align:center;'>{$cp['duration_since_last']}</td>";
                $html .= "<td style='text-align:center;'>{$cp['memory_total']}</td>";
                $html .= "<td style='text-align:center;'>{$cp['queries']}</td>";
                $html .= '</tr>';
            }
            $html .= '</table>';
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * تنسيق البايتات
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB'];
        $pow = floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * إعادة تعيين
     */
    public function reset(): self
    {
        $this->startTime  = microtime(true);
        $this->startMemory = memory_get_usage();
        $this->checkpoints = [];
        return $this;
    }
}
