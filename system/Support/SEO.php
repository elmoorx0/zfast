<?php
/**
 * SEO - Helper لمحركات البحث
 *
 * ميزات:
 * - Meta tags ديناميكية
 * - Open Graph (Facebook)
 * - Twitter Cards
 * - Schema.org JSON-LD
 * - Sitemap.xml generator
 * - robots.txt
 * - Canonical URLs
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class SEO
{
    private array $meta = [];
    private array $openGraph = [];
    private array $twitter = [];
    private array $schema = [];
    private ?string $canonical = null;
    private array $alternate = [];

    /**
     * تعيين عنوان الصفحة
     */
    public function title(string $title, bool $withSuffix = true): self
    {
        $suffix = getenv('APP_NAME') ?: 'ZFast';
        $this->meta['title'] = $withSuffix ? "{$title} | {$suffix}" : $title;
        return $this;
    }

    /**
     * تعيين وصف
     */
    public function description(string $description): self
    {
        $this->meta['description'] = $description;
        return $this;
    }

    /**
     * تعيين keywords
     */
    public function keywords(string|array $keywords): self
    {
        $this->meta['keywords'] = is_array($keywords) ? implode(', ', $keywords) : $keywords;
        return $this;
    }

    /**
     * تعيين author
     */
    public function author(string $author): self
    {
        $this->meta['author'] = $author;
        return $this;
    }

    /**
     * تعيين robots
     *
     * @param string $value  (مثل: 'index, follow' أو 'noindex, nofollow')
     */
    public function robots(string $value = 'index, follow'): self
    {
        $this->meta['robots'] = $value;
        return $this;
    }

    /**
     * تعيين canonical URL
     */
    public function canonical(string $url): self
    {
        $this->canonical = $url;
        return $this;
    }

    /**
     * تعيين لغات بديلة
     *
     * @param array $alternate  ['en' => 'https://example.com/en', 'ar' => 'https://example.com/ar']
     */
    public function alternateLanguages(array $alternate): self
    {
        $this->alternate = $alternate;
        return $this;
    }

    /**
     * تعيين Open Graph
     */
    public function openGraph(array $og): self
    {
        $this->openGraph = array_merge($this->openGraph, $og);
        return $this;
    }

    /**
     * تعيين Twitter Card
     */
    public function twitter(array $twitter): self
    {
        $this->twitter = array_merge($this->twitter, $twitter);
        return $this;
    }

    /**
     * تعيين Schema.org JSON-LD
     */
    public function schema(array $schema): self
    {
        $this->schema[] = $schema;
        return $this;
    }

    /**
     * توليد كل meta tags كـ HTML
     */
    public function render(): string
    {
        $html = '';

        // Title
        if (isset($this->meta['title'])) {
            $html .= '<title>' . htmlspecialchars($this->meta['title']) . '</title>' . "\n";
        }

        // Meta tags
        foreach ($this->meta as $name => $content) {
            if ($name === 'title') continue;
            $html .= '<meta name="' . htmlspecialchars($name) . '" content="' . htmlspecialchars($content) . '">' . "\n";
        }

        // Canonical
        if ($this->canonical) {
            $html .= '<link rel="canonical" href="' . htmlspecialchars($this->canonical) . '">' . "\n";
        }

        // Alternate languages
        foreach ($this->alternate as $lang => $url) {
            $html .= '<link rel="alternate" hreflang="' . htmlspecialchars($lang) . '" href="' . htmlspecialchars($url) . '">' . "\n";
        }

        // Open Graph
        foreach ($this->openGraph as $property => $content) {
            $html .= '<meta property="og:' . htmlspecialchars($property) . '" content="' . htmlspecialchars($content) . '">' . "\n";
        }

        // Twitter
        foreach ($this->twitter as $name => $content) {
            $html .= '<meta name="twitter:' . htmlspecialchars($name) . '" content="' . htmlspecialchars($content) . '">' . "\n";
        }

        // Schema.org JSON-LD
        foreach ($this->schema as $schema) {
            $json = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $html .= '<script type="application/ld+json">' . $json . '</script>' . "\n";
        }

        return $html;
    }

    /**
     * توليد sitemap.xml
     *
     * @param array $urls  [['url' => '/page', 'lastmod' => '2024-01-01', 'priority' => 0.8, 'changefreq' => 'daily']]
     * @return string  XML
     */
    public static function sitemap(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $url) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($url['url']) . "</loc>\n";

            if (isset($url['lastmod'])) {
                $xml .= '    <lastmod>' . $url['lastmod'] . "</lastmod>\n";
            }
            if (isset($url['changefreq'])) {
                $xml .= '    <changefreq>' . $url['changefreq'] . "</changefreq>\n";
            }
            if (isset($url['priority'])) {
                $xml .= '    <priority>' . number_format($url['priority'], 1) . "</priority>\n";
            }

            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';
        return $xml;
    }

    /**
     * توليد robots.txt
     *
     * @param array $config  ['disallow' => ['/admin', '/api'], 'allow' => ['/'], 'sitemap' => '/sitemap.xml']
     * @return string
     */
    public static function robotsTxt(array $config = []): string
    {
        $txt = "User-agent: *\n";

        $disallow = $config['disallow'] ?? ['/admin', '/storage', '/config'];
        $allow = $config['allow'] ?? ['/'];

        foreach ($allow as $path) {
            $txt .= "Allow: {$path}\n";
        }

        foreach ($disallow as $path) {
            $txt .= "Disallow: {$path}\n";
        }

        if (isset($config['sitemap'])) {
            $txt .= "\nSitemap: {$config['sitemap']}\n";
        }

        return $txt;
    }

    /**
     * توليد slug صديق لمحركات البحث
     */
    public static function slug(string $title, string $separator = '-'): string
    {
        return Str::slug($title, $separator);
    }

    /**
     * توليد meta tags مختصرة
     *
     * @param string $title
     * @param string $description
     * @param string $url
     * @param string $image
     * @return self
     */
    public function basic(string $title, string $description, string $url = '', string $image = ''): self
    {
        $this->title($title)
             ->description($description)
             ->robots('index, follow');

        if ($url) {
            $this->canonical($url);
            $this->openGraph([
                'url' => $url,
            ]);
        }

        $this->openGraph([
            'type'        => 'website',
            'title'       => $title,
            'description' => $description,
        ]);

        $this->twitter([
            'card'        => 'summary_large_image',
            'title'       => $title,
            'description' => $description,
        ]);

        if ($image) {
            $this->openGraph(['image' => $image]);
            $this->twitter(['image' => $image]);
        }

        return $this;
    }

    /**
     * إعادة تعيين كل الإعدادات
     */
    public function reset(): self
    {
        $this->meta = [];
        $this->openGraph = [];
        $this->twitter = [];
        $this->schema = [];
        $this->canonical = null;
        $this->alternate = [];
        return $this;
    }
}

/**
 * Helper
 */
if (!function_exists('seo')) {
    function seo(): SEO
    {
        return new SEO();
    }
}
