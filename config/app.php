<?php
/**
 * config/app.php - إعدادات التطبيق العامة
 */

return [
    // اسم التطبيق
    'name' => 'ZFast App',

    // البيئة: production أو development
    'env'  => getenv('APP_ENV') ?: 'production',

    // اللغة الافتراضية
    'locale' => 'ar',

    // المنطقة الزمنية
    'timezone' => 'Africa/Cairo',

    // debug mode (في الإنتاج: false)
    'debug' => (getenv('APP_ENV') === 'development'),

    // URL الأساسي (يُستخدم لتوليد روابط مطلقة)
    'url' => '',

    // اسم ملف الـ entry point
    'index' => 'index.php',

    // headers أمنية إضافية
    'security_headers' => true,
];
