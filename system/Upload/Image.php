<?php
/**
 * Image - معالجة الصور (resize/crop/thumbnail)
 *
 * مُحسّن:
 * - يستخدم GD (متاح على InfinityFree)
 * - يحافظ على جودة عالية
 * - يدعم JPEG, PNG, GIF, WebP
 * - خفيف بدون تبعيات
 *
 * @package ZFast\System\Upload
 */

namespace ZFast\System\Upload;

use Exception;

final class Image
{
    /**
     * أنواع الصور المدعومة
     */
    private const SUPPORTED_TYPES = [
        IMAGETYPE_JPEG => 'jpeg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];

    private $image;
    private int $width;
    private int $height;
    private int $type;
    private string $mimeType;

    public function __construct(string $filePath)
    {
        if (!extension_loaded('gd')) {
            throw new Exception('GD extension is required for image processing');
        }

        if (!is_file($filePath)) {
            throw new Exception("Image file not found: {$filePath}");
        }

        $info = @getimagesize($filePath);
        if ($info === false) {
            throw new Exception("Invalid image file");
        }

        $this->width    = $info[0];
        $this->height   = $info[1];
        $this->type     = $info[2];
        $this->mimeType = $info['mime'];

        if (!isset(self::SUPPORTED_TYPES[$this->type])) {
            throw new Exception("Unsupported image type: {$this->mimeType}");
        }

        $this->image = match ($this->type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($filePath),
            IMAGETYPE_PNG  => imagecreatefrompng($filePath),
            IMAGETYPE_GIF  => imagecreatefromgif($filePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($filePath) : false,
            default        => false,
        };

        if ($this->image === false) {
            throw new Exception("Failed to load image");
        }

        // الحفاظ على transparency لـ PNG و GIF
        if ($this->type === IMAGETYPE_PNG || $this->type === IMAGETYPE_GIF) {
            imagealphablending($this->image, true);
            imagesavealpha($this->image, true);
        }
    }

    /**
     * تغيير حجم الصورة مع الحفاظ على النسبة
     *
     * @param int|null $width   العرض المطلوب (null = auto)
     * @param int|null $height  الارتفاع المطلوب (null = auto)
     * @return self
     */
    public function resize(?int $width = null, ?int $height = null): self
    {
        if ($width === null && $height === null) {
            return $this;
        }

        // حساب الأبعاد الجديدة مع الحفاظ على النسبة
        if ($width === null) {
            $ratio = $height / $this->height;
            $width = (int)($this->width * $ratio);
        } elseif ($height === null) {
            $ratio = $width / $this->width;
            $height = (int)($this->height * $ratio);
        }

        $newImage = imagecreatetruecolor($width, $height);

        // الحفاظ على transparency
        if ($this->type === IMAGETYPE_PNG || $this->type === IMAGETYPE_GIF) {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
            imagefilledrectangle($newImage, 0, 0, $width, $height, $transparent);
        }

        imagecopyresampled(
            $newImage, $this->image,
            0, 0, 0, 0,
            $width, $height,
            $this->width, $this->height
        );

        imagedestroy($this->image);
        $this->image  = $newImage;
        $this->width  = $width;
        $this->height = $height;

        return $this;
    }

    /**
     * اقتصاص الصورة لأبعاد محددة (من المنتصف)
     *
     * @param int $width
     * @param int $height
     * @return self
     */
    public function crop(int $width, int $height): self
    {
        // حساب موضع الاقتصاص (من المنتصف)
        $srcX = max(0, ($this->width - $width) / 2);
        $srcY = max(0, ($this->height - $height) / 2);

        // إذا كانت الصورة أصغر، نكبرها أولاً
        if ($this->width < $width || $this->height < $height) {
            $ratio = max($width / $this->width, $height / $this->height);
            $newW = (int)($this->width * $ratio);
            $newH = (int)($this->height * $ratio);
            $this->resize($newW, $newH);
            $srcX = max(0, ($this->width - $width) / 2);
            $srcY = max(0, ($this->height - $height) / 2);
        }

        $newImage = imagecreatetruecolor($width, $height);

        if ($this->type === IMAGETYPE_PNG || $this->type === IMAGETYPE_GIF) {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
            imagefilledrectangle($newImage, 0, 0, $width, $height, $transparent);
        }

        imagecopyresampled(
            $newImage, $this->image,
            0, 0, (int)$srcX, (int)$srcY,
            $width, $height,
            min($width, $this->width - (int)$srcX), min($height, $this->height - (int)$srcY)
        );

        imagedestroy($this->image);
        $this->image  = $newImage;
        $this->width  = $width;
        $this->height = $height;

        return $this;
    }

    /**
     * إنشاء thumbnail مربعة
     *
     * @param int $size  حجم Thumbnail (مثل 150)
     * @return self
     */
    public function thumbnail(int $size = 150): self
    {
        return $this->crop($size, $size);
    }

    /**
     * تدوير الصورة
     *
     * @param int $degrees  (90, 180, 270)
     * @return self
     */
    public function rotate(int $degrees): self
    {
        $bg = $this->type === IMAGETYPE_PNG
            ? imagecolorallocatealpha($this->image, 0, 0, 0, 127)
            : imagecolorallocate($this->image, 0, 0, 0);

        $rotated = imagerotate($this->image, $degrees, $bg);

        if ($rotated !== false) {
            imagedestroy($this->image);
            $this->image = $rotated;
            $this->width  = imagesx($rotated);
            $this->height = imagesy($rotated);
        }

        return $this;
    }

    /**
     * تطبيق watermark (نص)
     *
     * @param string $text
     * @param int    $position  position (1=top-left, 2=top-right, 3=bottom-left, 4=bottom-right, 5=center)
     * @param int    $fontSize
     * @param array  $color     [R, G, B]
     * @return self
     */
    public function watermarkText(string $text, int $position = 4, int $fontSize = 3, array $color = [255, 255, 255]): self
    {
        $color = imagecolorallocate($this->image, $color[0], $color[1], $color[2]);
        $textWidth = imagefontwidth($fontSize) * strlen($text);
        $textHeight = imagefontheight($fontSize);

        $x = match ($position) {
            1 => 10,
            2 => $this->width - $textWidth - 10,
            3 => 10,
            4 => $this->width - $textWidth - 10,
            5 => ($this->width - $textWidth) / 2,
            default => 10,
        };

        $y = match ($position) {
            1, 2 => 10,
            3, 4 => $this->height - $textHeight - 10,
            5    => ($this->height - $textHeight) / 2,
            default => 10,
        };

        // إضافة shadow لتحسين القراءة
        $shadow = imagecolorallocate($this->image, 0, 0, 0);
        imagestring($this->image, $fontSize, $x + 1, $y + 1, $text, $shadow);
        imagestring($this->image, $fontSize, $x, $y, $text, $color);

        return $this;
    }

    /**
     * حفظ الصورة
     *
     * @param string $outputPath
     * @param int    $quality  (0-100 لـ JPEG, 0-9 لـ PNG)
     * @param int|null $type   (null = نفس النوع الأصلي)
     * @return bool
     */
    public function save(string $outputPath, int $quality = 85, ?int $type = null): bool
    {
        $type = $type ?? $this->type;

        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return match ($type) {
            IMAGETYPE_JPEG => imagejpeg($this->image, $outputPath, $quality),
            IMAGETYPE_PNG  => imagepng($this->image, $outputPath, (int)(9 - ($quality / 11.25))),
            IMAGETYPE_GIF  => imagegif($this->image, $outputPath),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($this->image, $outputPath, $quality) : false,
            default        => false,
        };
    }

    /**
     * إخراج الصورة مباشرة للمتصفح
     *
     * @param int $quality
     * @param int|null $type
     * @return void
     */
    public function output(int $quality = 85, ?int $type = null): void
    {
        $type = $type ?? $this->type;

        header('Content-Type: ' . image_type_to_mime_type($type));

        match ($type) {
            IMAGETYPE_JPEG => imagejpeg($this->image, null, $quality),
            IMAGETYPE_PNG  => imagepng($this->image, null, (int)(9 - ($quality / 11.25))),
            IMAGETYPE_GIF  => imagegif($this->image),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($this->image, null, $quality) : null,
            default        => null,
        };
    }

    /**
     * الحصول على أبعاد الصورة
     */
    public function getSize(): array
    {
        return ['width' => $this->width, 'height' => $this->height];
    }

    public function getWidth(): int { return $this->width; }
    public function getHeight(): int { return $this->height; }
    public function getType(): int { return $this->type; }
    public function getMimeType(): string { return $this->mimeType; }

    /**
     * تنظيف الموارد
     */
    public function __destruct()
    {
        if ($this->image !== null && is_resource($this->image)) {
            imagedestroy($this->image);
        }
    }

    /**
     * Helper: إنشاء thumbnail من ملف وحفظه
     *
     * @param string $source
     * @param string $destination
     * @param int    $size
     * @return bool
     */
    public static function makeThumbnail(string $source, string $destination, int $size = 150): bool
    {
        try {
            $img = new self($source);
            $img->thumbnail($size);
            return $img->save($destination);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Helper: resize صورة إلى حد أقصى
     *
     * @param string $source
     * @param string $destination
     * @param int    $maxWidth
     * @param int    $maxHeight
     * @return bool
     */
    public static function resizeToFit(string $source, string $destination, int $maxWidth, int $maxHeight): bool
    {
        try {
            $img = new self($source);

            if ($img->getWidth() > $maxWidth || $img->getHeight() > $maxHeight) {
                $ratio = min($maxWidth / $img->getWidth(), $maxHeight / $img->getHeight());
                $newW = (int)($img->getWidth() * $ratio);
                $newH = (int)($img->getHeight() * $ratio);
                $img->resize($newW, $newH);
            }

            return $img->save($destination);
        } catch (Exception $e) {
            return false;
        }
    }
}
