<?php
/**
 * PostsSeeder - بيانات أولية للمنشورات
 */

return new class {

    public function run(\PDO $pdo): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO `posts` (`user_id`, `title`, `slug`, `content`, `published`, `views`, `created_at`)
             VALUES (?, ?, ?, ?, 1, ?, NOW())"
        );

        // 5 placeholders: user_id, title, slug, content, views (published=1, created_at=NOW())
        $posts = [
            [1, 'أهلاً بك في ZFast Framework', 'welcome-to-zfast-framework', 'ZFast هو إطار عمل PHP خفيف وسريع مُحسّن للاستضافات المشتركة. هذا أول منشور تجريبي يوضح كيفية استخدام الميزات الأساسية للإطار بكفاءة عالية.', 142],
            [1, 'دليل البدء السريع مع ZFast', 'quick-start-guide', 'في هذا الدليل ستتعلم كيفية تثبيت الإطار، إعداد قاعدة البيانات، تعريف المسارات، وإنشاء أول متحكم وقالب في أقل من 10 دقائق.', 87],
            [2, 'أفضل ممارسات الأداء على InfinityFree', 'performance-best-practices-infinityfree', 'استفد القصوى من استضافتك المجانية بتطبيق هذه الممارسات: استخدم الكاش بذكاء، قلل عدد الاستعلامات، وتجنب العمليات الثقيلة في وقت الطلب.', 56],
            [2, 'نظام الترحيلات في ZFast', 'migrations-system-explained', 'تعرف على كيفية استخدام نظام الترحيلات لإدارة هيكل قاعدة البيانات بشكل منظم وقابل للإصدار، مع إمكانية التراجع عن التغييرات.', 34],
            [3, 'بناء REST API بسيط', 'building-rest-api', 'دليل عملي لبناء API كامل مع endpoints للمصادقة، CRUD، pagination، وrate limiting باستخدام ZFast Framework.', 73],
            [3, 'الأمان في تطبيقات PHP', 'security-in-php-applications', 'تعمق في مفاهيم الأمان الأساسية: CSRF protection, XSS prevention, SQL injection, password hashing, وsecurity headers.', 91],
            [4, 'استخدام Query Builder بفعالية', 'effective-query-builder', 'دليل شامل لاستخدام Query Builder مع أمثلة عملية على JOIN, WHERE, GROUP BY, subqueries, وtransactions.', 45],
            [5, 'النقل من InfinityFree إلى VPS', 'migrating-from-infinityfree-to-vps', 'خطوات عملية لنقل تطبيق ZFast من الاستضافة المجانية إلى VPS بدون تعديل كود التطبيق، مع تحسينات إضافية للإنتاج.', 28],
        ];

        foreach ($posts as $post) {
            $stmt->execute($post);
        }
    }
};
