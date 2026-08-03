<?php
/**
 * config/database.php - إعدادات قاعدة البيانات
 *
 * على InfinityFree، يمكن استخدام متغيرات البيئة أو إدخال القيم مباشرة.
 */

return [
    'default' => 'mysql',

    'connections' => [
        'mysql' => [
            // على InfinityFree، استخدم localhost
            'host'      => getenv('DB_HOST') ?: 'localhost',
            'port'      => (int)(getenv('DB_PORT') ?: 3306),
            'database'  => getenv('DB_NAME') ?: 'your_database_name',
            'username'  => getenv('DB_USER') ?: 'root',
            'password'  => getenv('DB_PASS') ?: '',
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',

            // إعدادات الأداء
            'fetch_mode' => PDO::FETCH_ASSOC,
            'options' => [
                // تفعيل Prepared Statements الحقيقية (لا emulation)
                PDO::ATTR_EMULATE_PREPARES => false,
                // معالجة الأخطاء بالاستثناءات
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                // اتصال غير دائم (مهم للاستضافة المشتركة)
                PDO::ATTR_PERSISTENT => false,
            ],
        ],
    ],
];
