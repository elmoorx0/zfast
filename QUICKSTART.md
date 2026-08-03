# 🚀 دليل البدء السريع - ZFast Framework

## 1️⃣ التثبيت المحلي

```bash
# استخرج الملف
unzip php-framework.zip
cd php-framework

# (اختياري) تثبيت Composer
composer install --no-dev --optimize-autoloader
```

## 2️⃣ الإعداد

```bash
# نسخ ملف البيئة
cp .env.example .env

# تعديل الإعدادات
nano .env
```

عدّل القيم التالية:
```env
APP_ENV=development
DB_HOST=localhost
DB_NAME=your_db
DB_USER=your_user
DB_PASS=your_pass
```

## 3️⃣ تشغيل خادم التطوير

```bash
php -S localhost:8000 -t public/
```

افتح: **http://localhost:8000**

## 4️⃣ بناء الإنتاج

```bash
php build.php
```

سيتم إنشاء 3 ملفات في `storage/cache/`:
- `routes.php` — المسارات المُجمّعة
- `config.php` — الإعدادات المُجمّعة
- `classmap.php` — خريطة الفئات

## 5️⃣ النشر على InfinityFree

### الطريقة 1: رفع مباشر (الأبسط)

1. ارفع كل الملفات إلى `htdocs/` عبر FTP
2. تأكد أن ملف `.htaccess` في الجذر
3. تأكد أن مجلد `public/` مرفوع بالكامل

### الطريقة 2: نقله إلى VPS (لاحقاً)

لا يحتاج أي تعديل - فقط ارفع الملفات واضبط Apache document root إلى `public/`.

## 6️⃣ اختبار

- الصفحة الرئيسية: `/`
- صفحة About: `/about`
- Health Check: `/health` (JSON)
- API info: `/api/info` (JSON)
- المنشورات: `/posts` (يحتاج قاعدة بيانات)

## 📊 قياس الأداء

```bash
# بعد البناء، قارن:
php build.php --status
```

سيظهر:
```
File         Exists  Size        Modified
Routes       YES     4.2 KB      2024-XX-XX
Config       YES     1.5 KB      2024-XX-XX
ClassMap     YES     8.7 KB      2024-XX-XX
```

## 🆘 استكشاف الأخطاء

| المشكلة | الحل |
|---------|------|
| 404 دائماً | تحقق من `.htaccess` و `mod_rewrite` |
| خطأ 500 | راجع `storage/logs/errors.log` |
| DB connection failed | تحقق من `DB_HOST=localhost` واسم القاعدة |
| "No input file specified" | `RewriteRule ^ index.php [L]` في `.htaccess` |
| CPU limit exceeded | شغّل `php build.php` قبل الرفع |

## 🎯 الخطوات التالية

1. اقرأ `README.md` للتفاصيل الكاملة
2. استكشف `app/Modules/Home/Controllers/` للأمثلة
3. أضف متحكماتك في `app/Modules/`
4. عرّف مساراتك في `config/routes.php`
5. شغّل `php build.php` قبل كل نشر للإنتاج

---

**نصيحة:** استخدم وضع `development` محلياً و`production` على الاستضافة.
