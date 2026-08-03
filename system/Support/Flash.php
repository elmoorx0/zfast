<?php
/**
 * Flash - رسائل سريعة (Flash Messages)
 *
 * تستخدم Session لتخزين رسائل تنبيه تُعرض مرة واحدة ثم تُحذف.
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

use ZFast\System\Http\Session;

final class Flash
{
    /**
     * أنواع الرسائل المدعومة
     */
    public const SUCCESS = 'success';
    public const ERROR   = 'error';
    public const WARNING = 'warning';
    public const INFO    = 'info';

    /**
     * تخزين رسالة
     *
     * @param string $type     success|error|warning|info
     * @param string $message
     * @return void
     */
    public static function add(string $type, string $message): void
    {
        Session::start();

        if (!isset($_SESSION['_flash_messages'])) {
            $_SESSION['_flash_messages'] = [];
        }

        $_SESSION['_flash_messages'][] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    public static function success(string $message): void
    {
        self::add(self::SUCCESS, $message);
    }

    public static function error(string $message): void
    {
        self::add(self::ERROR, $message);
    }

    public static function warning(string $message): void
    {
        self::add(self::WARNING, $message);
    }

    public static function info(string $message): void
    {
        self::add(self::INFO, $message);
    }

    /**
     * الحصول على كل الرسائل وحذفها
     *
     * @return array<int, array{type: string, message: string}>
     */
    public static function all(): array
    {
        Session::start();
        $messages = $_SESSION['_flash_messages'] ?? [];
        unset($_SESSION['_flash_messages']);
        return $messages;
    }

    /**
     * هل توجد رسائل؟
     */
    public static function has(): bool
    {
        Session::start();
        return !empty($_SESSION['_flash_messages']);
    }

    /**
     * الحصول على رسائل نوع معين
     */
    public static function get(string $type): array
    {
        $all = self::all();
        return array_values(array_filter($all, fn($m) => $m['type'] === $type));
    }

    /**
     * عرض الرسائل كـ HTML (Bootstrap-like)
     *
     * @return string
     */
    public static function render(): string
    {
        $messages = self::all();
        if (empty($messages)) return '';

        $html = '<div class="flash-messages">';

        $colors = [
            'success' => '#28a745',
            'error'   => '#dc3545',
            'warning' => '#ffc107',
            'info'    => '#17a2b8',
        ];

        $icons = [
            'success' => '✓',
            'error'   => '✗',
            'warning' => '⚠',
            'info'    => 'ℹ',
        ];

        foreach ($messages as $msg) {
            $color = $colors[$msg['type']] ?? '#6c757d';
            $icon  = $icons[$msg['type']] ?? '•';
            $type  = htmlspecialchars($msg['type'], ENT_QUOTES, 'UTF-8');
            $message = htmlspecialchars($msg['message'], ENT_QUOTES, 'UTF-8');
            $html .= sprintf(
                '<div class="flash-message flash-%s" style="background:%s20;color:%s;border-right:4px solid %s;padding:12px 16px;margin-bottom:10px;border-radius:4px;display:flex;align-items:center;gap:10px;">',
                $type,
                $color, $color, $color
            );
            $html .= sprintf('<span style="font-weight:bold;font-size:1.2rem;">%s</span>', $icon);
            $html .= sprintf('<span>%s</span>', $message);
            $html .= '</div>';
        }

        $html .= '</div>';

        // إضافة CSS و JS لإخفاء تلقائي
        $html .= '<script>
            setTimeout(function() {
                document.querySelectorAll(".flash-message").forEach(function(el, i) {
                    setTimeout(function() {
                        el.style.transition = "opacity 0.5s, transform 0.5s";
                        el.style.opacity = "0";
                        el.style.transform = "translateX(20px)";
                        setTimeout(function() { el.remove(); }, 500);
                    }, i * 200);
                });
            }, 4000);
        </script>';

        return $html;
    }
}

/**
 * Helper function
 */
if (!function_exists('flash')) {
    function flash(?string $type = null, ?string $message = null): \ZFast\System\Support\Flash|array|string
    {
        if ($type === null) {
            return \ZFast\System\Support\Flash::all();
        }
        if ($message === null) {
            return \ZFast\System\Support\Flash::get($type);
        }
        \ZFast\System\Support\Flash::add($type, $message);
        return '';
    }
}
