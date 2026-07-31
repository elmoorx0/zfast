<?php /** @var array $data */ ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($data['title'] ?? 'المستخدمون') ?> | ZFast Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f0f2f5; color: #333; line-height: 1.6; }
        .container { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        h1 { color: #16213e; margin-bottom: 1.5rem; }
        a { color: #007bff; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .nav { margin-bottom: 1.5rem; }
        .nav a { color: #007bff; }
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
        .badge.admin { background: #dc3545; }
        .badge.user { background: #007bff; }
        .search-form {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .search-form input {
            flex: 1;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
        }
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
        .pagination .disabled { color: #ccc; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="/admin">&larr; رجوع للوحة التحكم</a>
        </div>
        <h1>المستخدمون</h1>

        <div class="table-container">
            <form method="GET" action="/admin/users" class="search-form">
                <input type="text" name="search" value="<?= $this->e($data['search'] ?? '') ?>" placeholder="بحث بالاسم أو البريد...">
                <button type="submit" class="btn">بحث</button>
                <?php if (!empty($data['search'])): ?>
                    <a href="/admin/users" class="btn" style="background: #6c757d;">إلغاء</a>
                <?php endif; ?>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>الدور</th>
                        <th>الحالة</th>
                        <th>تاريخ التسجيل</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data['users'])): ?>
                        <tr><td colspan="6" style="text-align: center; padding: 2rem;">لا يوجد مستخدمون</td></tr>
                    <?php else: ?>
                        <?php foreach ($data['users'] as $user): ?>
                            <tr>
                                <td><?= (int)$user['id'] ?></td>
                                <td><?= $this->e($user['name']) ?></td>
                                <td><?= $this->e($user['email']) ?></td>
                                <td>
                                    <span class="badge <?= $user['role'] === 'admin' ? 'admin' : 'user' ?>">
                                        <?= $user['role'] === 'admin' ? 'مدير' : 'مستخدم' ?>
                                    </span>
                                </td>
                                <td><?= $user['active'] ? '✅ نشط' : '❌ معطّل' ?></td>
                                <td><?= $this->e($user['created_at']) ?></td>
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
