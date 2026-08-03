<?php /** @var array $data */ ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($data['title'] ?? 'ZFast') ?></title>
    <meta name="description" content="إطار عمل PHP خفيف وسريع مُحسّن للاستضافات المشتركة">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= $this->e($data['canonical'] ?? '/') ?>">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: #e0e0e0;
            min-height: 100vh;
            line-height: 1.6;
        }
        .container { max-width: 1100px; margin: 0 auto; padding: 2rem 1rem; }
        header { text-align: center; margin-bottom: 3rem; padding: 2rem 0; }
        header h1 {
            font-size: 2.8rem;
            background: linear-gradient(90deg, #00d4ff, #7b2ff7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }
        header p { color: #b0b0b0; font-size: 1.1rem; }
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        .feature-card {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 1.5rem;
            border-radius: 12px;
            transition: transform 0.2s, border-color 0.2s;
        }
        .feature-card:hover { transform: translateY(-4px); border-color: #00d4ff; }
        .feature-card h3 { color: #00d4ff; margin-bottom: 0.5rem; font-size: 1.15rem; }
        .feature-card p { color: #c0c0c0; font-size: 0.95rem; }
        .stats {
            background: rgba(0,0,0,0.3);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .stats h2 { color: #00d4ff; margin-bottom: 1rem; font-size: 1.3rem; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }
        .stat { text-align: center; }
        .stat-value { font-size: 1.4rem; font-weight: bold; color: #00d4ff; }
        .stat-label { color: #888; font-size: 0.85rem; }
        nav { text-align: center; padding: 1rem; }
        nav a { color: #00d4ff; margin: 0 1rem; text-decoration: none; }
        nav a:hover { text-decoration: underline; }
        footer { text-align: center; padding: 2rem; color: #666; border-top: 1px solid rgba(255,255,255,0.05); }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>ZFast Framework</h1>
            <p><?= $this->e($data['message'] ?? '') ?></p>
        </header>

        <div class="features">
            <?php foreach (($data['features'] ?? []) as $feature): ?>
                <div class="feature-card">
                    <h3><?= $this->e($feature['title']) ?></h3>
                    <p><?= $this->e($feature['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="stats">
            <h2>إحصائيات الأداء الحيّة</h2>
            <div class="stats-grid">
                <div class="stat">
                    <div class="stat-value"><?= $this->e($data['stats']['memory'] ?? '-') ?></div>
                    <div class="stat-label">استهلاك الذاكرة</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?= $this->e($data['stats']['peak'] ?? '-') ?></div>
                    <div class="stat-label">ذروة الذاكرة</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?= $this->e($data['stats']['time'] ?? '-') ?></div>
                    <div class="stat-label">زمن الاستجابة</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?= $this->e($data['stats']['php_ver'] ?? '-') ?></div>
                    <div class="stat-label">إصدار PHP</div>
                </div>
            </div>
        </div>

        <nav>
            <a href="/">الرئيسية</a>
            <a href="/about">من نحن</a>
            <a href="/api/info">API Info</a>
            <a href="/health">Health Check</a>
        </nav>
    </div>

    <footer>
        <p>تعمل بفضل ZFast Framework &mdash; Compile First, Fast by Default</p>
    </footer>
</body>
</html>
