<?php /** @var array $data */ ?>
<?php
// layout مشترك للوحة التحكم
$currentUser = $_SESSION['user_name'] ?? 'زائر';
$currentPage = $data['title'] ?? '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($data['title'] ?? 'لوحة التحكم') ?> | ZFast Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #f0f2f5;
            color: #333;
            line-height: 1.6;
        }
        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            bottom: 0;
            width: 250px;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            color: #fff;
            padding: 2rem 1rem;
        }
        .sidebar h2 {
            color: #00d4ff;
            font-size: 1.3rem;
            margin-bottom: 2rem;
            text-align: center;
        }
        .sidebar a {
            display: block;
            color: #e0e0e0;
            text-decoration: none;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            margin-bottom: 0.25rem;
            transition: background 0.2s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(0, 212, 255, 0.2);
            color: #00d4ff;
        }
        .main {
            margin-right: 250px;
            padding: 2rem;
            min-height: 100vh;
        }
        .header {
            background: #fff;
            padding: 1rem 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { color: #16213e; font-size: 1.5rem; }
        .header .user { color: #666; font-size: 0.9rem; }
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .card {
            background: #fff;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-right: 4px solid #00d4ff;
        }
        .card.warning { border-color: #ffc107; }
        .card.success { border-color: #28a745; }
        .card.danger { border-color: #dc3545; }
        .card .value { font-size: 2rem; font-weight: bold; color: #16213e; }
        .card .label { color: #666; font-size: 0.85rem; margin-top: 0.25rem; }
        .table-container {
            background: #fff;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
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
        }
        .badge.admin { background: #dc3545; color: #fff; }
        .badge.user { background: #007bff; color: #fff; }
        .badge.published { background: #28a745; color: #fff; }
        .badge.draft { background: #ffc107; color: #333; }
        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: #007bff;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .btn:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #bd2130; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #1e7e34; }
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
        }
        .pagination { margin-top: 1rem; }
        .pagination a, .pagination span {
            display: inline-block;
            padding: 0.4rem 0.75rem;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #333;
            margin: 0 0.1rem;
            border-radius: 4px;
        }
        .pagination .active { background: #007bff; color: #fff; border-color: #007bff; }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 0.75rem 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.25rem; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
        }
        .form-group textarea { min-height: 200px; resize: vertical; }
        .stats-mini {
            background: #fff;
            border-radius: 8px;
            padding: 1rem 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-top: 1rem;
            font-size: 0.85rem;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>ZFast Admin</h2>
        <a href="/admin" class="<?= $currentPage === 'لوحة التحكم' ? 'active' : '' ?>">📊 لوحة التحكم</a>
        <a href="/admin/users" class="<?= $currentPage === 'المستخدمون' ? 'active' : '' ?>">👥 المستخدمون</a>
        <a href="/admin/posts" class="<?= $currentPage === 'المنشورات' ? 'active' : '' ?>">📝 المنشورات</a>
        <a href="/admin/posts/create" class="<?= $currentPage === 'إنشاء منشور' ? 'active' : '' ?>">➕ منشور جديد</a>
        <a href="/admin/system" class="<?= $currentPage === 'معلومات النظام' ? 'active' : '' ?>">⚙️ النظام</a>
        <hr style="margin: 1rem 0; border-color: rgba(255,255,255,0.1);">
        <a href="/">🏠 الموقع</a>
    </div>

    <div class="main">
        <div class="header">
            <h1><?= $this->e($data['title'] ?? 'لوحة التحكم') ?></h1>
            <div class="user">مرحباً، <?= $this->e($currentUser) ?></div>
        </div>

        <?php $this->partialIfExists('Admin/Views/_content', $data); ?>

        <?php if (isset($data['stats'])): ?>
            <div class="cards">
                <div class="card">
                    <div class="value"><?= number_format($data['stats']['users_count'] ?? 0) ?></div>
                    <div class="label">المستخدمون</div>
                </div>
                <div class="card success">
                    <div class="value"><?= number_format($data['stats']['posts_count'] ?? 0) ?></div>
                    <div class="label">إجمالي المنشورات</div>
                </div>
                <div class="card warning">
                    <div class="value"><?= number_format($data['stats']['published'] ?? 0) ?></div>
                    <div class="label">منشورات منشورة</div>
                </div>
                <div class="card danger">
                    <div class="value"><?= number_format($data['stats']['total_views'] ?? 0) ?></div>
                    <div class="label">إجمالي المشاهدات</div>
                </div>
            </div>

            <div class="table-container">
                <h3 style="margin-bottom: 1rem; color: #16213e;">آخر المستخدمين</h3>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>البريد</th>
                            <th>الدور</th>
                            <th>تاريخ التسجيل</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($data['stats']['recent_users'] ?? []) as $user): ?>
                            <tr>
                                <td><?= (int)$user['id'] ?></td>
                                <td><?= $this->e($user['name']) ?></td>
                                <td><?= $this->e($user['email']) ?></td>
                                <td>
                                    <span class="badge <?= $user['role'] === 'admin' ? 'admin' : 'user' ?>">
                                        <?= $user['role'] === 'admin' ? 'مدير' : 'مستخدم' ?>
                                    </span>
                                </td>
                                <td><?= $this->e($user['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-container">
                <h3 style="margin-bottom: 1rem; color: #16213e;">الأكثر مشاهدة</h3>
                <table>
                    <thead>
                        <tr>
                            <th>العنوان</th>
                            <th>المشاهدات</th>
                            <th>تاريخ الإنشاء</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($data['stats']['top_posts'] ?? []) as $post): ?>
                            <tr>
                                <td>
                                    <a href="/posts/<?= $this->e($post['slug']) ?>" target="_blank">
                                        <?= $this->e($post['title']) ?>
                                    </a>
                                </td>
                                <td><?= number_format($post['views']) ?></td>
                                <td><?= $this->e($post['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="stats-mini">
                استهلاك الموارد الحالي: ذاكرة <?= $this->e($data['stats']['memory_mb']) ?> MB |
                ذروة <?= $this->e($data['stats']['peak_memory']) ?> MB |
                استعلامات: <?= (int)$data['stats']['query_count'] ?> |
                زمن التحميل: <?= $this->e($data['stats']['load_time_ms']) ?> ms |
                PHP <?= $this->e($data['stats']['php_version']) ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
