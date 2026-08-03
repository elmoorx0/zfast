<?php
/**
 * Translator - نظام الترجمة متعدد اللغات (i18n)
 *
 * ميزات:
 * - دعم عدة لغات
 * - ملفات ترجمة بـ PHP arrays
 * - fallback للغة الافتراضية
 * - استبدال المتغيرات (:name)
 * - pluralization بسيط
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class Translator
{
    private string $defaultLocale = 'ar';
    private string $fallbackLocale = 'en';
    private ?string $currentLocale = null;
    private string $langPath;
    private array $loaded = [];
    private static ?Translator $instance = null;

    public function __construct(?string $langPath = null, ?string $defaultLocale = null)
    {
        $this->langPath = $langPath ?: dirname(__DIR__, 3) . '/lang';

        if (!is_dir($this->langPath)) {
            @mkdir($this->langPath, 0755, true);
        }

        if ($defaultLocale) {
            $this->defaultLocale = $defaultLocale;
        }

        // كشف اللغة من session أو cookie
        $this->currentLocale = $this->detectLocale();
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * كشف لغة المستخدم
     */
    private function detectLocale(): string
    {
        // 1. من session
        if (isset($_SESSION['locale'])) {
            return $_SESSION['locale'];
        }

        // 2. من cookie
        if (isset($_COOKIE['locale'])) {
            return $_COOKIE['locale'];
        }

        // 3. من Accept-Language header
        $acceptLang = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        if ($acceptLang) {
            $langs = explode(',', $acceptLang);
            foreach ($langs as $lang) {
                $code = substr(trim(explode(';', $lang)[0]), 0, 2);
                if ($this->isAvailable($code)) {
                    return $code;
                }
            }
        }

        return $this->defaultLocale;
    }

    /**
     * الترجمة
     *
     * @param string $key  مثل 'messages.welcome' أو 'validation.required'
     * @param array $replace  ['name' => 'Ali']
     * @param string|null $locale
     * @return string
     */
    public function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        $locale = $locale ?: $this->currentLocale;

        // تحميل ملف الترجمة
        $lines = $this->load($locale);

        // الحصول على القيمة بـ dot notation
        $value = Arr::get($lines, $key, $key);

        // محاولة fallback
        if ($value === $key && $locale !== $this->fallbackLocale) {
            $fallbackLines = $this->load($this->fallbackLocale);
            $value = Arr::get($fallbackLines, $key, $key);
        }

        // استبدال المتغيرات
        if (!empty($replace)) {
            foreach ($replace as $search => $replacement) {
                $value = str_replace(':' . $search, $replacement, $value);
            }
        }

        return $value;
    }

    /**
     * تحميل ملفات الترجمة للغة معينة
     */
    private function load(string $locale): array
    {
        if (isset($this->loaded[$locale])) {
            return $this->loaded[$locale];
        }

        $this->loaded[$locale] = [];
        $localePath = $this->langPath . '/' . $locale;

        if (!is_dir($localePath)) {
            return $this->loaded[$locale];
        }

        $files = glob($localePath . '/*.php');
        if ($files === false) return $this->loaded[$locale];

        foreach ($files as $file) {
            $group = basename($file, '.php');
            $this->loaded[$locale][$group] = require $file;
        }

        return $this->loaded[$locale];
    }

    /**
     * هل اللغة متاحة؟
     */
    public function isAvailable(string $locale): bool
    {
        return is_dir($this->langPath . '/' . $locale);
    }

    /**
     * اللغات المتاحة
     */
    public function availableLocales(): array
    {
        $locales = [];
        $dirs = glob($this->langPath . '/*', GLOB_ONLYDIR);
        if ($dirs === false) return [];

        foreach ($dirs as $dir) {
            $locales[] = basename($dir);
        }

        return $locales;
    }

    /**
     * تعيين اللغة الحالية
     */
    public function setLocale(string $locale): self
    {
        if ($this->isAvailable($locale)) {
            $this->currentLocale = $locale;

            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['locale'] = $locale;
            }

            // حفظ في cookie لمدة 30 يوم
            setcookie('locale', $locale, [
                'expires'  => time() + (30 * 86400),
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        return $this;
    }

    /**
     * اللغة الحالية
     */
    public function getLocale(): string
    {
        return $this->currentLocale ?: $this->defaultLocale;
    }

    /**
     * اللغة الافتراضية
     */
    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    /**
     * pluralization بسيط
     *
     * @param string $key  مثل 'messages.apples'
     * @param int $count
     * @param array $replace
     * @return string
     */
    public function choice(string $key, int $count, array $replace = []): string
    {
        $replace['count'] = $count;

        // محاولة الحصول على النسخة الجمع
        $pluralKey = $key . '_plural';
        $value = $this->trans($pluralKey, $replace);

        // إذا لم توجد نسخة جمع، نستخدم المفرد
        if ($value === $pluralKey) {
            $value = $this->trans($key, $replace);
        }

        return $value;
    }
}

/**
 * Helpers
 */
if (!function_exists('trans')) {
    function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        return Translator::getInstance()->trans($key, $replace, $locale);
    }
}

if (!function_exists('__')) {
    function __(string $key, array $replace = []): string
    {
        return Translator::getInstance()->trans($key, $replace);
    }
}

if (!function_exists('locale')) {
    function locale(): string
    {
        return Translator::getInstance()->getLocale();
    }
}
