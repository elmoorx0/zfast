# Contributing to ZFast Framework

شكراً لاهتمامك بالمساهمة في ZFast Framework! 🎉

## 🤝 كيف تساهم

### 1. الإبلاغ عن الأخطاء (Bug Reports)

قبل الإبلاغ عن خطأ، يرجى:
- البحث في [Issues الحالية](../../issues) لتجنب التكرار
- التأكد من أن الخطأ قابل للتكرار
- استخدام [Bug Report Template](/.github/ISSUE_TEMPLATE/bug_report.md)

### 2. اقتراح ميزات (Feature Requests)

- استخدم [Feature Request Template](/.github/ISSUE_TEMPLATE/feature_request.md)
- اشرح المشكلة التي تحلها الميزة
- قدم أمثلة على الاستخدام المتوقع

### 3. Pull Requests

#### قبل البدء:
1. افتح issue لمناقشة التغيير المقترح
2. انتظر الموافقة من المُ maintainer
3. Fork الـ repository

#### خطوات الـ PR:
```bash
# Fork و clone
git clone https://github.com/YOUR_USERNAME/zfast.git
cd zfast

# إنشاء branch للميزة
git checkout -b feature/amazing-feature

# كتابة الكود + الاختبارات
# ... 

# Commit باتباع conventional commits
git commit -m "feat: add amazing feature"

# Push لـ fork
git push origin feature/amazing-feature

# فتح Pull Request
```

## 📝 معايير الكود

### نمط الكود:
- **PHP 8.1+** متوافق
- **PSR-4** autoloading
- **PSR-12** coding standard
- Type hints لكل الدوال
- DocBlocks بالعربية أو الإنجليزية

### مثال:
```php
<?php

namespace ZFast\System\Example;

/**
 * Example class - وصف مختصر
 *
 * وصف تفصيلي إن لزم
 *
 * @package ZFast\System\Example
 */
final class Example
{
    /**
     * تنفيذ العملية
     *
     * @param string $input  المدخل
     * @return string  المخرج
     * @throws \Exception  عند الفشل
     */
    public function process(string $input): string
    {
        if (empty($input)) {
            throw new \Exception('Input cannot be empty');
        }
        
        return strtoupper($input);
    }
}
```

## 🧪 الاختبارات

كل PR يجب أن يشمل:
- اختبارات للأكواد الجديدة
- جميع الاختبارات الحالية تنجح

```bash
# تشغيل الاختبارات
php zfast test

# تشغيل اختبار محدد
php zfast test StrTest
```

## 🏗️ بنية المشروع

```
system/          # نواة الإطار (لا تعدل بدون مناقشة)
  Core/         # Application, Container, ClassLoader
  Http/         # Request, Response, Middleware
  Routing/      # Router, RouteCompiler
  Database/     # QueryBuilder, Model, Migration
  ...
app/             # كود التطبيق
  Modules/      # وحدات التطبيق
  Middleware/   # middlewares التطبيق
  Jobs/         # queue jobs
config/          # الإعدادات
database/        # migrations + seeders
tests/           # الاختبارات
lang/            # ملفات الترجمة
```

## 📋 Conventional Commits

نستخدم [Conventional Commits](https://www.conventionalcommits.org/):

- `feat:` ميزة جديدة
- `fix:` إصلاح خطأ
- `docs:` توثيق
- `style:` تنسيق فقط (لا تغيير في الكود)
- `refactor:` إعادة هيكلة
- `test:` إضافة اختبارات
- `chore:` مهام صيانة
- `perf:` تحسين الأداء

### أمثلة:
```
feat: add Redis cache driver
fix: resolve session path issue on FPM
docs: add API documentation
test: add Collection tests
perf: optimize route matching with hash lookup
```

## 🔒 الأمان

- لا ترفع **أي** بيانات حساسة (كلمات مرور، tokens، API keys)
- استخدم `.env.example` للقيم الافتراضية فقط
- أبلغ عن الثغرات الأمنية عبر email مباشرة (لا تفتح issue عام)

## ✅ قائمة التحقق للـ PR

- [ ] الكود يتبع PSR-12
- [ ] تم إضافة/تحديث الاختبارات
- [ ] جميع الاختبارات تنجح
- [ ] تم تحديث التوثيق إن لزم
- [ ] لا توجد ملفات unnecessary
- [ ] الـ commit messages تتبع conventional commits
- [ ] تم إضافة type hints
- [ ] تم إضافة DocBlocks

## 🚀 الأولويات

### مجالات تحتاج مساهمة:
1. **Redis driver** اختياري لـ Cache و Queue
2. **Blade-like** templating engine (اختياري)
3. **GraphQL** support
4. **WebSocket** support
5. **OpenAPI** schema validation
6. **Performance** optimizations
7. **Tests** coverage improvement
8. **Documentation** translations

## 📞 التواصل

- **Issues**: للأسئلة والأخطاء
- **Discussions**: للنقاشات العامة
- **Email**: للأمان فقط

---

شكراً لمساهمتك في جعل ZFast Framework أفضل! 🚀
