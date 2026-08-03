<?php
/**
 * Notification - نظام الإشعارات
 *
 * ميزات:
 * - إشعارات قابلة للتخزين في DB
 * - إشعارات فورية (flash)
 * - إشعارات عبر البريد
 * - أنواع متعددة (success, warning, error, info)
 * - إرسال لـ user واحد أو مجموعة
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

use ZFast\System\Database\QueryBuilder;
use ZFast\System\Database\Connection;
use ZFast\System\Http\Session;

final class Notification
{
    public const SUCCESS = 'success';
    public const ERROR   = 'error';
    public const WARNING = 'warning';
    public const INFO    = 'info';

    private static ?Notification $instance = null;
    private string $table = 'notifications';
    private bool $useDatabase = false;

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function __construct()
    {
        // التحقق من وجود جدول notifications
        try {
            $this->useDatabase = Connection::isConnected();
        } catch (\Throwable $e) {
            $this->useDatabase = false;
        }
    }

    /**
     * إرسال إشعار لمستخدم
     *
     * @param int|null $userId  null = لكل المستخدمين
     * @param string $type
     * @param string $title
     * @param string $message
     * @param array $data  بيانات إضافية
     * @return bool
     */
    public function send(?int $userId, string $type, string $title, string $message, array $data = []): bool
    {
        // تخزين في DB إن أمكن
        if ($this->useDatabase) {
            try {
                QueryBuilder::table($this->table)->insert([
                    'user_id'    => $userId,
                    'type'       => $type,
                    'title'      => $title,
                    'message'    => $message,
                    'data'       => json_encode($data, JSON_UNESCAPED_UNICODE),
                    'read_at'    => null,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) {
                // الجدول قد لا يكون موجوداً - نحفظ في session فقط
            }
        }

        // إشعار فوري في الجلسة
        if ($userId === null) {
            Flash::add($type, $title . ': ' . $message);
        }

        return true;
    }

    /**
     * إرسال إشعار نجاح
     */
    public function success(?int $userId, string $title, string $message, array $data = []): bool
    {
        return $this->send($userId, self::SUCCESS, $title, $message, $data);
    }

    public function error(?int $userId, string $title, string $message, array $data = []): bool
    {
        return $this->send($userId, self::ERROR, $title, $message, $data);
    }

    public function warning(?int $userId, string $title, string $message, array $data = []): bool
    {
        return $this->send($userId, self::WARNING, $title, $message, $data);
    }

    public function info(?int $userId, string $title, string $message, array $data = []): bool
    {
        return $this->send($userId, self::INFO, $title, $message, $data);
    }

    /**
     * الحصول على إشعارات مستخدم
     *
     * @param int $userId
     * @param bool $unreadOnly
     * @param int $limit
     * @return array
     */
    public function forUser(int $userId, bool $unreadOnly = false, int $limit = 50): array
    {
        if (!$this->useDatabase) return [];

        $qb = QueryBuilder::table($this->table)
            ->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->limit($limit);

        if ($unreadOnly) {
            $qb->whereNull('read_at');
        }

        return $qb->get();
    }

    /**
     * الحصول على إشعارات غير مقروءة
     */
    public function unread(int $userId): array
    {
        return $this->forUser($userId, true);
    }

    /**
     * عدد الإشعارات غير المقروءة
     */
    public function unreadCount(int $userId): int
    {
        if (!$this->useDatabase) return 0;

        return QueryBuilder::table($this->table)
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * تعليم إشعار كمقروء
     */
    public function markAsRead(int $notificationId): bool
    {
        if (!$this->useDatabase) return false;

        $affected = QueryBuilder::table($this->table)
            ->where('id', $notificationId)
            ->update(['read_at' => date('Y-m-d H:i:s')]);

        return $affected > 0;
    }

    /**
     * تعليم كل إشعارات مستخدم كمقروءة
     */
    public function markAllAsRead(int $userId): int
    {
        if (!$this->useDatabase) return 0;

        return QueryBuilder::table($this->table)
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * حذف إشعار
     */
    public function delete(int $notificationId): bool
    {
        if (!$this->useDatabase) return false;

        return QueryBuilder::table($this->table)
            ->where('id', $notificationId)
            ->delete() > 0;
    }

    /**
     * حذف كل إشعارات مستخدم
     */
    public function deleteAll(int $userId): int
    {
        if (!$this->useDatabase) return 0;

        return QueryBuilder::table($this->table)
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * عرض الإشعارات كـ HTML (للعرض في القوالب)
     *
     * @param int $userId
     * @param int $limit
     * @return string
     */
    public function render(int $userId, int $limit = 5): string
    {
        $notifications = $this->forUser($userId, false, $limit);
        if (empty($notifications)) return '';

        $html = '<div class="notifications-list">';

        $colors = [
            'success' => '#28a745',
            'error'   => '#dc3545',
            'warning' => '#ffc107',
            'info'    => '#17a2b8',
        ];

        foreach ($notifications as $notif) {
            $color = $colors[$notif['type']] ?? '#6c757d';
            $unreadClass = $notif['read_at'] === null ? 'unread' : 'read';
            $html .= '<div class="notification ' . $unreadClass . '" data-id="' . $notif['id'] . '" style="border-right:3px solid ' . $color . ';padding:12px;margin-bottom:8px;background:' . ($notif['read_at'] ? '#f8f9fa' : '#fff') . ';border-radius:4px;">';
            $html .= '<strong>' . htmlspecialchars($notif['title']) . '</strong>';
            $html .= '<p style="margin:5px 0 0 0;color:#666;font-size:0.9rem;">' . htmlspecialchars($notif['message']) . '</p>';
            $html .= '<small style="color:#999;">' . $notif['created_at'] . '</small>';
            $html .= '</div>';
        }

        $html .= '</div>';
        return $html;
    }
}

/**
 * Helper
 */
if (!function_exists('notify')) {
    function notify(?int $userId, string $type, string $title, string $message, array $data = []): bool
    {
        return Notification::getInstance()->send($userId, $type, $title, $message, $data);
    }
}
