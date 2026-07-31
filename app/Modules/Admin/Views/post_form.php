<?php /** @var array $data */ ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($data['title'] ?? 'منشور') ?> | ZFast Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f0f2f5; color: #333; line-height: 1.6; }
        .container { max-width: 800px; margin: 2rem auto; padding: 0 1rem; }
        h1 { color: #16213e; margin-bottom: 1.5rem; }
        a { color: #007bff; text-decoration: none; }
        .nav { margin-bottom: 1.5rem; }
        .form-container {
            background: #fff;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; margin-bottom: 0.4rem; font-weight: bold; color: #16213e; }
        .form-group input[type="text"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.6rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
            font-size: 1rem;
        }
        .form-group textarea { min-height: 250px; resize: vertical; }
        .form-group .error { color: #dc3545; font-size: 0.85rem; margin-top: 0.25rem; }
        .form-group.has-error input,
        .form-group.has-error select,
        .form-group.has-error textarea {
            border-color: #dc3545;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn {
            display: inline-block;
            padding: 0.6rem 1.5rem;
            background: #007bff;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            text-decoration: none;
        }
        .btn:hover { background: #0056b3; }
        .btn-secondary { background: #6c757d; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="/admin/posts">&larr; رجوع للمنشورات</a>
        </div>
        <h1><?= $this->e($data['title']) ?></h1>

        <div class="form-container">
            <form method="POST" action="/admin/posts">
                <input type="hidden" name="_token" value="<?= \ZFast\System\Security\Csrf::token() ?>">

                <div class="form-group <?= isset($data['errors']['title']) ? 'has-error' : '' ?>">
                    <label for="title">العنوان *</label>
                    <input type="text" id="title" name="title" required
                           value="<?= $this->e($data['post']['title'] ?? '') ?>">
                    <?php if (isset($data['errors']['title'])): ?>
                        <div class="error"><?= $this->e($data['errors']['title']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group <?= isset($data['errors']['user_id']) ? 'has-error' : '' ?>">
                    <label for="user_id">الكاتب *</label>
                    <select id="user_id" name="user_id" required>
                        <option value="">-- اختر الكاتب --</option>
                        <?php foreach (($data['users'] ?? []) as $user): ?>
                            <option value="<?= (int)$user['id'] ?>"
                                <?= (($data['post']['user_id'] ?? 0) == $user['id']) ? 'selected' : '' ?>>
                                <?= $this->e($user['name']) ?> (<?= $this->e($user['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($data['errors']['user_id'])): ?>
                        <div class="error"><?= $this->e($data['errors']['user_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group <?= isset($data['errors']['content']) ? 'has-error' : '' ?>">
                    <label for="content">المحتوى *</label>
                    <textarea id="content" name="content" required><?= $this->e($data['post']['content'] ?? '') ?></textarea>
                    <?php if (isset($data['errors']['content'])): ?>
                        <div class="error"><?= $this->e($data['errors']['content']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>الحالة</label>
                    <div class="checkbox-group">
                        <input type="checkbox" id="published" name="published" value="1"
                            <?= (($data['post']['published'] ?? 0) ? 'checked' : '') ?>>
                        <label for="published" style="font-weight: normal; margin: 0;">نشر فوراً</label>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" class="btn">حفظ المنشور</button>
                    <a href="/admin/posts" class="btn btn-secondary">إلغاء</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
