<?php
/**
 * FileUploader - رفع الملفات بأمان
 *
 * ميزات:
 * - التحقق من MIME type الحقيقي (لا يثق بـ $_FILES['type'])
 * - التحقق من الامتداد
 * - منع الـ executable files
 * - توليد اسم عشوائي آمن
 * - دعم تخصيص max size
 * - دعم image dimension validation (اختياري)
 *
 * @package ZFast\System\Upload
 */

namespace ZFast\System\Upload;

use Exception;

final class FileUploader
{
    /**
     * أنواع MIME المسموح بها افتراضياً (آمنة)
     */
    private const SAFE_MIME_TYPES = [
        // Images
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/gif'  => ['gif'],
        'image/webp' => ['webp'],
        'image/svg+xml' => ['svg'],

        // Documents
        'application/pdf' => ['pdf'],
        'text/plain'      => ['txt'],
        'text/csv'        => ['csv'],

        // Archives
        'application/zip' => ['zip'],
    ];

    /**
     * امتدادات خطيرة - ممنوعة دائماً
     */
    private const DANGEROUS_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht',
        'phar', 'phps', 'cgi', 'exe', 'bat', 'cmd', 'sh', 'bash',
        'js', 'jsp', 'asp', 'aspx', 'html', 'htm', 'htaccess',
        'sql', 'py', 'rb', 'pl', 'pyc',
    ];

    private string $uploadPath;
    private int    $maxSize;
    private array  $allowedMimes;

    public function __construct(string $uploadPath, int $maxSize = 5_242_880, array $allowedMimes = [])
    {
        $this->uploadPath   = rtrim($uploadPath, '/\\');
        $this->maxSize      = $maxSize;
        $this->allowedMimes = empty($allowedMimes) ? array_keys(self::SAFE_MIME_TYPES) : $allowedMimes;

        if (!is_dir($this->uploadPath)) {
            @mkdir($this->uploadPath, 0755, true);
        }
    }

    /**
     * رفع ملف واحد
     *
     * @param array  $file  $_FILES['name']
     * @param string|null $customName  اسم مخصص (بدون امتداد)
     * @return array{path: string, name: string, mime: string, size: int, extension: string}
     * @throws Exception
     */
    public function upload(array $file, ?string $customName = null): array
    {
        // 1. فحص أخطاء الرفع
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new Exception('Invalid file structure');
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                throw new Exception('لم يتم رفع أي ملف');
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new Exception('حجم الملف يتجاوز الحد المسموح');
            case UPLOAD_ERR_PARTIAL:
                throw new Exception('تم رفع الملف جزئياً فقط');
            case UPLOAD_ERR_NO_TMP_DIR:
                throw new Exception('مجلد مؤقت مفقود');
            case UPLOAD_ERR_CANT_WRITE:
                throw new Exception('تعذر كتابة الملف على القرص');
            case UPLOAD_ERR_EXTENSION:
                throw new Exception('امتداد PHP منع الرفع');
            default:
                throw new Exception('خطأ غير معروف في الرفع');
        }

        // 2. فحص الحجم
        if ($file['size'] > $this->maxSize) {
            throw new Exception('حجم الملف يتجاوز الحد المسموح (' . formatBytes($this->maxSize) . ')');
        }

        // 3. التحقق من المسار المؤقت
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new Exception('ملف غير صالح (مهاجمة محتملة)');
        }

        // 4. كشف MIME type الحقيقي
        $realMime = $this->detectRealMime($file['tmp_name']);
        if ($realMime === false) {
            throw new Exception('تعذر تحديد نوع الملف');
        }

        if (!in_array($realMime, $this->allowedMimes, true)) {
            throw new Exception("نوع الملف '{$realMime}' غير مسموح");
        }

        // 5. استخراج الامتداد
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        // 6. فحص الامتداد الخطير
        if (in_array($extension, self::DANGEROUS_EXTENSIONS, true)) {
            throw new Exception("امتداد '{$extension}' ممنوع لأسباب أمنية");
        }

        // 7. مطابقة الامتداد مع MIME type
        $validExtensions = self::SAFE_MIME_TYPES[$realMime] ?? [];
        if (!empty($validExtensions) && !in_array($extension, $validExtensions, true)) {
            // استخدم الامتداد الصحيح من MIME type
            $extension = $validExtensions[0];
        }

        // 8. توليد اسم آمن
        $safeName = $customName ?: $this->generateSafeName();
        $filename = $safeName . '.' . $extension;
        $destination = $this->uploadPath . '/' . $filename;

        // 9. التأكد من عدم وجود تعارض
        if (is_file($destination)) {
            $filename = $safeName . '_' . substr(md5(uniqid('', true)), 0, 8) . '.' . $extension;
            $destination = $this->uploadPath . '/' . $filename;
        }

        // 10. نقل الملف
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception('تعذر حفظ الملف');
        }

        // 11. ضبط الصلاحيات (لا تسمح بتنفيذ)
        @chmod($destination, 0644);

        return [
            'path'      => $destination,
            'name'      => $filename,
            'mime'      => $realMime,
            'size'      => $file['size'],
            'extension' => $extension,
        ];
    }

    /**
     * رفع عدة ملفات
     *
     * @param array $files  $_FILES['name'] بصيغة متعددة
     * @return array
     */
    public function uploadMultiple(array $files, ?callable $nameGenerator = null): array
    {
        $results = [];
        $count = is_array($files['name'] ?? null) ? count($files['name']) : 0;

        for ($i = 0; $i < $count; $i++) {
            $file = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            ];

            try {
                $customName = $nameGenerator ? $nameGenerator($file, $i) : null;
                $results[] = ['success' => true, 'data' => $this->upload($file, $customName)];
            } catch (Exception $e) {
                $results[] = ['success' => false, 'error' => $e->getMessage(), 'name' => $file['name']];
            }
        }

        return $results;
    }

    /**
     * كشف MIME type الحقيقي (لا يثق بمعلومات المتصفح)
     */
    private function detectRealMime(string $tmpFile): string|false
    {
        // الطريقة المفضلة: fileinfo
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $tmpFile);
                finfo_close($finfo);
                if ($mime !== false) return $mime;
            }
        }

        // fallback: mime_content_type (deprecated لكنه يعمل)
        if (function_exists('mime_content_type')) {
            return mime_content_type($tmpFile);
        }

        // fallback أخير: التخمين من الامتداد (غير آمن)
        return false;
    }

    /**
     * توليد اسم آمن عشوائي
     */
    private function generateSafeName(): string
    {
        return date('Y-m-d') . '_' . bin2hex(random_bytes(8));
    }

    /**
     * حذف ملف
     */
    public function delete(string $filename): bool
    {
        $path = $this->uploadPath . '/' . basename($filename);

        if (!is_file($path)) {
            return false;
        }

        // التحقق من أن الملف داخل uploadPath (security)
        $realPath = realpath($path);
        $realBase = realpath($this->uploadPath);

        if ($realPath === false || $realBase === false || strpos($realPath, $realBase) !== 0) {
            return false; // محاولة تجاوز المجلد
        }

        return @unlink($realPath);
    }
}

/**
 * Helper: تنسيق حجم البايتات
 */
function formatBytes(int $bytes, int $precision = 2): string
{
    if ($bytes <= 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB'];
    $pow   = floor(log($bytes, 1024));
    $pow   = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}
