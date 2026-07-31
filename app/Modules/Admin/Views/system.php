<?php /** @var array $data */ ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>معلومات النظام | ZFast Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f0f2f5; color: #333; line-height: 1.6; }
        .container { max-width: 900px; margin: 2rem auto; padding: 0 1rem; }
        h1 { color: #16213e; margin-bottom: 1.5rem; }
        a { color: #007bff; text-decoration: none; }
        .nav { margin-bottom: 1.5rem; }
        .section {
            background: #fff;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
        }
        .section h2 { color: #16213e; font-size: 1.2rem; margin-bottom: 1rem; border-bottom: 2px solid #00d4ff; padding-bottom: 0.5rem; }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.6rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .info-row:last-child { border-bottom: none; }
        .info-row .key { font-weight: bold; color: #555; }
        .info-row .value { color: #333; font-family: 'Courier New', monospace; }
        .badge {
            display: inline-block;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
            color: #fff;
        }
        .badge.ok { background: #28a745; }
        .badge.no { background: #dc3545; }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.75rem;
        }
        .grid-item {
            background: #f8f9fa;
            padding: 0.75rem;
            border-radius: 4px;
            text-align: center;
        }
        .grid-item .name { font-size: 0.85rem; color: #555; margin-bottom: 0.25rem; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="/admin">&larr; رجوع للوحة التحكم</a>
        </div>
        <h1>معلومات النظام</h1>

        <div class="section">
            <h2>البيئة الحالية</h2>
            <div class="info-row"><span class="key">PHP Version</span><span class="value"><?= $this->e($data['info']['php']) ?></span></div>
            <div class="info-row"><span class="key">SAPI</span><span class="value"><?= $this->e($data['info']['sapi']) ?></span></div>
            <div class="info-row"><span class="key">Operating System</span><span class="value"><?= $this->e($data['info']['os']) ?></span></div>
            <div class="info-row"><span class="key">Server Software</span><span class="value"><?= $this->e($data['info']['server']) ?></span></div>
            <div class="info-row"><span class="key">Memory Limit</span><span class="value"><?= $this->e($data['info']['memory_limit']) ?></span></div>
            <div class="info-row"><span class="key">Max Execution Time</span><span class="value"><?= $this->e($data['info']['max_exec']) ?> ثانية</span></div>
            <div class="info-row"><span class="key">Upload Max Filesize</span><span class="value"><?= $this->e($data['info']['upload_max']) ?></span></div>
            <div class="info-row"><span class="key">Post Max Size</span><span class="value"><?= $this->e($data['info']['post_max']) ?></span></div>
        </div>

        <div class="section">
            <h2>استهلاك الموارد الحالي</h2>
            <div class="info-row"><span class="key">الذاكرة الحالية</span><span class="value"><?= $this->e($data['info']['current_usage']['memory_mb']) ?> MB</span></div>
            <div class="info-row"><span class="key">ذروة الذاكرة</span><span class="value"><?= $this->e($data['info']['current_usage']['peak_mb']) ?> MB</span></div>
            <div class="info-row"><span class="key">زمن التحميل</span><span class="value"><?= $this->e($data['info']['current_usage']['load_time_ms']) ?> ms</span></div>
            <div class="info-row"><span class="key">عدد الاستعلامات</span><span class="value"><?= (int)$data['info']['current_usage']['query_count'] ?></span></div>
        </div>

        <div class="section">
            <h2>الامتدادات المثبتة</h2>
            <div class="grid">
                <?php foreach ($data['info']['extensions'] as $ext => $enabled): ?>
                    <div class="grid-item">
                        <div class="name"><?= $this->e($ext) ?></div>
                        <span class="badge <?= $enabled ? 'ok' : 'no' ?>"><?= $enabled ? 'متاح' : 'غير متاح' ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="section">
            <h2>حالة الكاش</h2>
            <div class="grid">
                <?php foreach ($data['info']['cache_status'] as $type => $enabled): ?>
                    <div class="grid-item">
                        <div class="name"><?= $this->e(ucfirst($type)) ?></div>
                        <span class="badge <?= $enabled ? 'ok' : 'no' ?>"><?= $enabled ? 'مُجمّع' : 'غير مُجمّع' ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="section">
            <h2>OPcache</h2>
            <div class="info-row">
                <span class="key">الحالة</span>
                <span class="value">
                    <span class="badge <?= $data['info']['opcache'] ? 'ok' : 'no' ?>">
                        <?= $data['info']['opcache'] ? 'مُفعّل' : 'غير مُفعّل' ?>
                    </span>
                </span>
            </div>
        </div>
    </div>
</body>
</html>
