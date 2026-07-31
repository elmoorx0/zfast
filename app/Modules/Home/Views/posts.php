<?php /** @var array $data */ ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($data['title'] ?? 'المنشورات') ?></title>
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
        .post-card {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: border-color 0.2s;
        }
        .post-card:hover { border-color: #00d4ff; }
        .post-card h3 { margin: 0 0 0.5rem 0; }
        .post-card h3 a { color: #00d4ff; text-decoration: none; }
        .post-card h3 a:hover { text-decoration: underline; }
        .post-meta { color: #888; font-size: 0.85rem; margin-top: 0.5rem; }
        .pagination { display: flex; gap: 0.5rem; justify-content: center; margin-top: 2rem; }
        .pagination a, .pagination span {
            padding: 0.5rem 1rem;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 4px;
            color: #e0e0e0;
            text-decoration: none;
        }
        .pagination .current { background: #00d4ff; color: #0f0f1e; }
        .back-link { display: inline-block; margin-bottom: 1rem; color: #00d4ff; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <a href="/" class="back-link">&larr; العودة للرئيسية</a>
        <h1>المنشورات</h1>

        <?php if (empty($data['posts'])): ?>
            <p>لا توجد منشورات بعد.</p>
        <?php else: ?>
            <?php foreach ($data['posts'] as $post): ?>
                <div class="post-card">
                    <h3>
                        <a href="/posts/<?= $this->e($post['slug']) ?>">
                            <?= $this->e($post['title']) ?>
                        </a>
                    </h3>
                    <div class="post-meta">
                        بواسطة: <?= $this->e($post['author_name'] ?? 'مجهول') ?>
                        | المشاهدات: <?= (int)($post['views'] ?? 0) ?>
                        | <?= $this->e($post['created_at'] ?? '') ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (($data['totalPages'] ?? 1) > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $data['totalPages']; $i++): ?>
                    <?php if ($i == $data['page']): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
