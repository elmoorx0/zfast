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

        $posts = [
            [
                'user_id' => 1,
                'title'   => 'أهلاً بك في ZFast Framework',
                'slug'    => 'welcome-to-zfast-framework',
                'content' => 'ZFast هو إطار عمل PHP خفيف وسريع مُحسّن للاستضافات المشتركة. هذا أول منشور تجريبي يوضح كيفية استخدام الميزات الأساسية للإطار بكفاءة عالية.',
                'views'   => 142,
            ],
            [
                'user_id' => 1,
                'title'   => 'دليل البدء السريع مع ZFast',
                'slug'    => 'quick-start-guide',
                'content' => 'في هذا الدليل ستتعلم كيفية تثبيت الإطار، إعداد قاعدة البيانات، تعريف المسارات، وإنشاء أول متحكم وقالب في أقل من 10 دقائق.',
                'views'   => 87,
            ],
            [
                'user_id' => 2,
                'title'   => 'أفضل ممارسات الأداء على InfinityFree',
                'slug'    => 'performance-best-practices-infinityfree',
                'content' => 'استفد القصوى من استضافتك المجانية بتطبيق هذه الممارسات: استخدم الكاش بذكاء، قلل عدد الاستعلامات، وتجنب العمليات الثقيلة في وقت الطلب.',
                'views'   => 56,
            ],
            [
                'user_id' => 2,
                'title'   => 'نظام الترحيلات في ZFast',
                'slug'    => 'migrations-system-explained',
                'content' => 'تعرف على كيفية استخدام نظام الترحيلات لإدارة هيكل قاعدة البيانات بشكل منظم وقابل للإصدار، مع إمكانية التراجع عن التغييرات.',
                'views'   => 34,
            ],
            [
                'user_id' => 3,
                'title'   => 'بناء REST API بسيط',
                'slug'    => 'building-rest-api',
                'content' => 'دليل عملي لبناء API كامل مع endpoints للمصادقة، CRUD، pagination، وrate limiting باستخدام ZFast Framework.',
                'views'   => 73,
            ],
            [
                'user_id' => 3,
                'title'   => 'الأمان في تطبيقات PHP',
                'slug'    => 'security-in-php-applications',
                'content' => 'تعمق في مفاهيم الأمان الأساسية: CSRF protection, XSS prevention, SQL injection, password hashing, وsecurity headers.',
                'views'   => 91,
            ],
            [
                'user_id' => 4,
                'title'   => 'استخدام Query Builder بفعالية',
                'slug'    => 'effective-query-builder',
                'content' => 'دليل شامل لاستخدام Query Builder مع أمثلة عملية على JOIN, WHERE, GROUP BY, subqueries, وtransactions.',
                'views'   => 45,
            ],
            [
                'user_id' => 5,
                'title'   => 'النقل من InfinityFree إلى VPS',
                'slug'    => 'migrating-from-infinityfree-to-vps',
                'content' => 'خطوات عملية لنقل تطبيق ZFast من الاستضافة المجانية إلى VPS بدون تعديل كود التطبيق، مع تحسينات إضافية للإنتاج.',
                'views'   => 28,
            ],
        ];

        foreach ($posts as $post) {
            $stmt->execute($post);
        }
    }
};
