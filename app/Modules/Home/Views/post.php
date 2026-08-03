<?php /** @var array $data */ ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($data['post']['title'] ?? 'منشور') ?></title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #0f0f1e;
            color: #e0e0e0;
            margin: 0;
            padding: 2rem;
            line-height: 1.8;
        }
        .container { max-width: 800px; margin: 0 auto; }
        h1 { color: #00d4ff; }
        .meta { color: #888; font-size: 0.9rem; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 1rem; margin-bottom: 1.5rem; }
        .content { font-size: 1.05rem; }
        .back-link { display: inline-block; margin-bottom: 1rem; color: #00d4ff; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <a href="/posts" class="back-link">&larr; كل المنشورات</a>

        <h1><?= $this->e($data['post']['title'] ?? '') ?></h1>

        <div class="meta">
            بواسطة: <?= $this->e($data['post']['author_name'] ?? 'مجهول') ?> |
            المشاهدات: <?= (int)($data['post']['views'] ?? 0) ?> |
            <?= $this->e($data['post']['created_at'] ?? '') ?>
        </div>

        <div class="content">
            <?= $this->nl2br($data['post']['content'] ?? '') ?>
        </div>
    </div>
</body>
</html>
