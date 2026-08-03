<?php /** @var array $data */ ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($data['title'] ?? 'المنشورات') ?> | ZFast Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f0f2f5; color: #333; line-height: 1.6; }
        .container { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        h1 { color: #16213e; margin-bottom: 1.5rem; }
        a { color: #007bff; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .table-container {
            background: #fff;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem; text-align: right; border-bottom: 1px solid #e0e0e0; }
        th { color: #666; font-size: 0.85rem; text-transform: uppercase; }
        tr:hover { background: #f8f9fa; }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.6rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: bold;
            color: #fff;
        }
        .badge.published { background: #28a745; }
        .badge.draft { background: #ffc107; color: #333; }
        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: #007bff;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            text-decoration: none;
        }
        .btn-success { background: #28a745; }
        .btn-danger { background: #dc3545; padding: 0.25rem 0.5rem; font-size: 0.8rem; }
        .pagination { margin-top: 1.5rem; text-align: center; }
        .pagination a, .pagination span {
            display: inline-block;
            padding: 0.4rem 0.75rem;
            border: 1px solid #ddd;
            color: #333;
            margin: 0 0.1rem;
            border-radius: 4px;
        }
        .pagination .active { background: #007bff; color: #fff; border-color: #007bff; }
        .actions { display: flex; gap: 0.5rem; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="/admin">&larr; رجوع للوحة التحكم</a>
            <a href="/admin/posts/create" class="btn btn-success">+ منشور جديد</a>
        </div>
        <h1>المنشورات</h1>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>العنوان</th>
                        <th>الكاتب</th>
                        <th>الحالة</th>
                        <th>المشاهدات</th>
                        <th>التاريخ</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data['posts'])): ?>
                        <tr><td colspan="7" style="text-align: center; padding: 2rem;">لا توجد منشورات</td></tr>
                    <?php else: ?>
                        <?php foreach ($data['posts'] as $post): ?>
                            <tr>
                                <td><?= (int)$post['id'] ?></td>
                                <td>
                                    <a href="/posts/<?= $this->e($post['slug']) ?>" target="_blank">
                                        <?= $this->e($post['title']) ?>
                                    </a>
                                </td>
                                <td><?= $this->e($post['author_name'] ?? 'مجهول') ?></td>
                                <td>
                                    <span class="badge <?= $post['published'] ? 'published' : 'draft' ?>">
                                        <?= $post['published'] ? 'منشور' : 'مسودة' ?>
                                    </span>
                                </td>
                                <td><?= number_format($post['views']) ?></td>
                                <td><?= $this->e($post['created_at']) ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="/posts/<?= $this->e($post['slug']) ?>" target="_blank" class="btn">عرض</a>
                                        <form method="POST" action="/admin/posts/<?= (int)$post['id'] ?>/delete" onsubmit="return confirm('حذف هذا المنشور؟');" style="display: inline;">
                                            <button type="submit" class="btn btn-danger">حذف</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if (isset($data['paginator'])): ?>
                <?= $data['paginator']->render() ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
