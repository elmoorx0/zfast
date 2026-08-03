<?php
/**
 * قالب بريد: ترحيب بمستخدم جديد
 * 
 * @var string $name
 * @var string $email
 * @var string $appName
 */
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>أهلاً بك في <?= htmlspecialchars($appName ?? 'ZFast') ?></title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; direction: rtl;">
    <table style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 8px; overflow: hidden;">
        <tr>
            <td style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); padding: 30px; text-align: center;">
                <h1 style="color: #00d4ff; margin: 0;"><?= htmlspecialchars($appName ?? 'ZFast App') ?></h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 30px;">
                <h2 style="color: #16213e; margin-top: 0;">أهلاً <?= htmlspecialchars($name) ?>!</h2>
                <p style="color: #333; line-height: 1.6;">
                    شكراً لتسجيلك في موقعنا. تم إنشاء حسابك بنجاح ببريد الإلكتروني:
                    <strong><?= htmlspecialchars($email) ?></strong>
                </p>
                <p style="color: #333; line-height: 1.6;">
                    يمكنك الآن تسجيل الدخول والاستفادة من جميع ميزات الموقع.
                </p>
                <div style="text-align: center; margin: 30px 0;">
                    <a href="<?= htmlspecialchars($loginUrl ?? '/login') ?>" 
                       style="background: #00d4ff; color: #fff; padding: 12px 30px; text-decoration: none; border-radius: 4px; font-weight: bold; display: inline-block;">
                        تسجيل الدخول
                    </a>
                </div>
                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">
                <p style="color: #999; font-size: 12px; text-align: center;">
                    هذه رسالة آلية، يرجى عدم الرد عليها.<br>
                    &copy; <?= date('Y') ?> <?= htmlspecialchars($appName ?? 'ZFast App') ?>
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
