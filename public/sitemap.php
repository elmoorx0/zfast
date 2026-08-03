<?php
/**
 * sitemap.xml.php - Dynamic XML Sitemap
 * Generates sitemap from database content
 */

header('Content-Type: application/xml; charset=UTF-8');

define('ZFAST_BASE_PATH', dirname(__FILE__, 3));
require_once ZFAST_BASE_PATH . '/system/Support/DotEnv.php';
\ZFast\System\Support\DotEnv::load(ZFAST_BASE_PATH . '/.env');

$baseUrl = 'http://' . ($_SERVER['HTTP_HOST'] ?? '47.251.182.87');

// Static pages
$staticPages = [
    ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => '/about', 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => '/contact', 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => '/services', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => '/templates', 'priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => '/rental', 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['loc' => '/blog', 'priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => '/stack', 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => '/auth', 'priority' => '0.6', 'changefreq' => 'yearly'],
    ['loc' => '/legal', 'priority' => '0.5', 'changefreq' => 'yearly'],
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// Static pages
foreach ($staticPages as $page) {
    echo "  <url>\n";
    echo "    <loc>{$baseUrl}{$page['loc']}</loc>\n";
    echo "    <priority>{$page['priority']}</priority>\n";
    echo "    <changefreq>{$page['changefreq']}</changefreq>\n";
    echo "    <lastmod>" . date('Y-m-d') . "</lastmod>\n";
    echo "  </url>\n";
}

// Dynamic templates
try {
    $pdo = new PDO(
        'mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4',
        getenv('DB_USER'),
        getenv('DB_PASS'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Templates
    $templates = $pdo->query("SELECT slug, updated_at FROM templates WHERE status = 'active'")->fetchAll(PDO::FETCH_OBJ);
    foreach ($templates as $t) {
        echo "  <url>\n";
        echo "    <loc>{$baseUrl}/templates/{$t->slug}</loc>\n";
        echo "    <priority>0.7</priority>\n";
        echo "    <changefreq>weekly</changefreq>\n";
        echo "    <lastmod>" . substr($t->updated_at, 0, 10) . "</lastmod>\n";
        echo "  </url>\n";
    }

    // Blog posts
    $posts = $pdo->query("SELECT slug, created_at FROM posts WHERE published = 1")->fetchAll(PDO::FETCH_OBJ);
    foreach ($posts as $p) {
        echo "  <url>\n";
        echo "    <loc>{$baseUrl}/blog/{$p->slug}</loc>\n";
        echo "    <priority>0.7</priority>\n";
        echo "    <changefreq>monthly</changefreq>\n";
        echo "    <lastmod>" . substr($p->created_at, 0, 10) . "</lastmod>\n";
        echo "  </url>\n";
    }
} catch (Exception $e) {
    // Silently fail - static pages are still served
}

echo '</urlset>';
