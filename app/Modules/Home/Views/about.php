<?php /** @var array $data */ ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($data['title'] ?? 'من نحن') ?></title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #0f0f1e;
            color: #e0e0e0;
            margin: 0;
            padding: 2rem;
            line-height: 1.7;
        }
        .container { max-width: 800px; margin: 0 auto; }
        h1 { color: #00d4ff; border-bottom: 2px solid #00d4ff; padding-bottom: 0.5rem; }
        h2 { color: #7b2ff7; margin-top: 2rem; }
        p { margin-bottom: 1rem; }
        code {
            background: rgba(0,212,255,0.1);
            color: #00d4ff;
            padding: 0.1rem 0.4rem;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        a { color: #00d4ff; }
        .back-link { margin-top: 2rem; display: inline-block; }
    </style>
</head>
<body>
    <div class="container">
        <h1>عن ZFast Framework</h1>

        <p>
            ZFast هو إطار عمل PHP حديث وخفيف للغاية، صُمم خصيصاً للعمل على
            الاستضافات المشتركة مثل <code>InfinityFree</code> ذات الموارد المحدودة.
            يتبع الإطار فلسفة <strong>Compile First Development</strong> حيث تتم
            عمليات التحليل والتجميع أثناء أمر البناء، وليس أثناء كل طلب HTTP.
        </p>

        <h2>المبادئ الأساسية</h2>
        <p>
            <strong>Fast by default, lightweight by design</strong> - سريع افتراضياً،
            وخفيف بالتصميم. لا نضيف أي ميزة تزيد من زمن الاستجابة أو استهلاك الذاكرة
            دون مبرر قوي. النواة صغيرة جداً، وتُحمّل فقط المكونات المطلوبة لكل طلب.
        </p>

        <h2>كيف يعمل</h2>
        <p>
            في وضع التطوير (<code>development</code>)، يحمّل الإطار الملفات مباشرة
            من <code>config/</code> و <code>app/</code> مع دعم كامل لـ PSR-4.
            عند تشغيل أمر <code>php build.php</code>، يتم تجميع كل من:
        </p>
        <ul style="padding-right: 2rem; margin-bottom: 1rem;">
            <li><strong>المسارات</strong> → <code>storage/cache/routes.php</code></li>
            <li><strong>الإعدادات</strong> → <code>storage/cache/config.php</code></li>
            <li><strong>ClassMap</strong> → <code>storage/cache/classmap.php</code></li>
        </ul>
        <p>
            في وضع الإنتاج، يقرأ الإطار هذه الملفات الثلاثة فقط عند الإقلاع،
            مما يقلل عمليات filesystem إلى الحد الأدنى الممكن.
        </p>

        <h2>التوافق</h2>
        <p>
            الإطار متوافق 100% مع Apache و mod_rewrite، ولا يحتاج إلى أي
            عمليات في الخلفية (Daemons) أو Redis أو Node.js. يعمل بسلاسة
            على PHP 8.2 والإصدارات الأحدث، ويمكن نقله إلى VPS دون تعديل كود.
        </p>

        <a href="/" class="back-link">&larr; العودة للرئيسية</a>
    </div>
</body>
</html>
