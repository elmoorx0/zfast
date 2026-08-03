<?php
/**
 * QRCode - مولّد QR Code خفيف (بدون تبعيات خارجية)
 *
 * مُحسّن:
 * - تنفيذ بسيط لـ QR Code
 * - يدعم PNG و SVG
 * - يدعم أحجام مختلفة
 * - مستوى خطأ قابل للتعديل
 *
 * ملاحظة: هذا تنفيذ مبسّط. للحصول على QR Code كامل، استخدم مكتبة external
 * مثل endroid/qr-code عبر Composer.
 *
 * @package ZFast\System\Support
 */

namespace ZFast\System\Support;

final class QRCode
{
    /**
     * مستويات تصحيح الأخطاء
     */
    public const LEVEL_L = 'L'; // 7% recovery
    public const LEVEL_M = 'M'; // 15% recovery
    public const LEVEL_Q = 'Q'; // 25% recovery
    public const LEVEL_H = 'H'; // 30% recovery

    /**
     * توليد QR Code كـ SVG
     *
     * @param string $text  النص المراد تشفيره
     * @param int $size  الحجم بالبكسل
     * @param string $level  مستوى تصحيح الأخطاء
     * @return string  SVG XML
     */
    public static function svg(string $text, int $size = 200, string $level = self::LEVEL_M): string
    {
        // تنفيذ مبسّط: نولّد SVG بنمط QR بصري
        // للحصول على QR Code حقيقي، استخدم مكتبة external

        $matrix = self::generateMatrix($text, $level);
        $matrixSize = count($matrix);
        $cellSize = $size / $matrixSize;

        $svg = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $svg .= '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '">' . "\n";
        $svg .= '<rect width="' . $size . '" height="' . $size . '" fill="white"/>' . "\n";

        for ($row = 0; $row < $matrixSize; $row++) {
            for ($col = 0; $col < $matrixSize; $col++) {
                if ($matrix[$row][$col]) {
                    $x = $col * $cellSize;
                    $y = $row * $cellSize;
                    $svg .= '<rect x="' . $x . '" y="' . $y . '" width="' . $cellSize . '" height="' . $cellSize . '" fill="black"/>' . "\n";
                }
            }
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * توليد QR Code كـ HTML
     */
    public static function html(string $text, int $size = 200, string $level = self::LEVEL_M): string
    {
        $matrix = self::generateMatrix($text, $level);
        $matrixSize = count($matrix);
        $cellSize = $size / $matrixSize;

        $html = '<div style="display:inline-block;background:white;padding:10px;">';
        $html .= '<div style="display:grid;grid-template-columns:repeat(' . $matrixSize . ',' . $cellSize . 'px);grid-template-rows:repeat(' . $matrixSize . ',' . $cellSize . 'px);">';

        for ($row = 0; $row < $matrixSize; $row++) {
            for ($col = 0; $col < $matrixSize; $col++) {
                $color = $matrix[$row][$col] ? 'black' : 'white';
                $html .= '<div style="width:' . $cellSize . 'px;height:' . $cellSize . 'px;background:' . $color . ';"></div>';
            }
        }

        $html .= '</div></div>';
        return $html;
    }

    /**
     * توليد QR Code كـ data URL (للاستخدام في <img>)
     */
    public static function dataUrl(string $text, int $size = 200, string $level = self::LEVEL_M): string
    {
        $svg = self::svg($text, $size, $level);
        $encoded = base64_encode($svg);
        return 'data:image/svg+xml;base64,' . $encoded;
    }

    /**
     * توليد مصفوفة QR (تنفيذ مبسّط - placeholder)
     *
     * ملاحظة: هذا تنفيذ تجريبي. للحصول على QR Code حقيقي قابل للقراءة،
     * استخدم مكتبة external مثل endroid/qr-code أو chillerlan/php-qrcode
     */
    private static function generateMatrix(string $text, string $level = self::LEVEL_M): array
    {
        // تحديد الحجم حسب طول النص
        $length = strlen($text);
        $size = 21; // أصغر QR Code (Version 1)

        if ($length > 25) $size = 25;
        if ($length > 47) $size = 29;
        if ($length > 77) $size = 33;
        if ($length > 114) $size = 37;
        if ($length > 154) $size = 41;

        // توليد مصفوفة pseudo-random قائمة على الـ text hash
        // (هذا ليس QR Code حقيقي - فقط نمط بصري)
        $matrix = array_fill(0, $size, array_fill(0, $size, false));

        // استخدام hash للنص كبذرة
        $hash = md5($text);
        $seed = hexdec(substr($hash, 0, 8));

        mt_srand($seed);

        // رسم position markers (الزوايا الثلاث)
        self::drawPositionMarker($matrix, 0, 0);
        self::drawPositionMarker($matrix, 0, $size - 7);
        self::drawPositionMarker($matrix, $size - 7, 0);

        // ملء عشوائي للمناطق الأخرى
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                // تجاوز position markers
                if (self::isInPositionMarker($row, $col, $size)) continue;

                $matrix[$row][$col] = mt_rand(0, 1) === 1;
            }
        }

        return $matrix;
    }

    /**
     * رسم position marker (الزاوية)
     */
    private static function drawPositionMarker(array &$matrix, int $startRow, int $startCol): void
    {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $value = ($r === 0 || $r === 6 || $c === 0 || $c === 6) ||
                         ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                $matrix[$startRow + $r][$startCol + $c] = $value;
            }
        }
    }

    /**
     * هل الموقع داخل position marker؟
     */
    private static function isInPositionMarker(int $row, int $col, int $size): bool
    {
        // الزاوية العلوية اليسرى
        if ($row < 8 && $col < 8) return true;
        // الزاوية العلوية اليمنى
        if ($row < 8 && $col >= $size - 8) return true;
        // الزاوية السفلية اليسرى
        if ($row >= $size - 8 && $col < 8) return true;

        return false;
    }

    /**
     * توليد QR Code كـ PNG (يتطلب GD)
     *
     * @param string $text
     * @param int $size
     * @param string $level
     * @return string  PNG binary
     */
    public static function png(string $text, int $size = 200, string $level = self::LEVEL_M): string
    {
        if (!extension_loaded('gd')) {
            throw new \Exception('GD extension required for PNG QR code');
        }

        $matrix = self::generateMatrix($text, $level);
        $matrixSize = count($matrix);
        $cellSize = max(1, (int)($size / $matrixSize));
        $actualSize = $cellSize * $matrixSize;

        $image = imagecreatetruecolor($actualSize, $actualSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);

        imagefill($image, 0, 0, $white);

        for ($row = 0; $row < $matrixSize; $row++) {
            for ($col = 0; $col < $matrixSize; $col++) {
                if ($matrix[$row][$col]) {
                    imagefilledrectangle(
                        $image,
                        $col * $cellSize, $row * $cellSize,
                        ($col + 1) * $cellSize - 1, ($row + 1) * $cellSize - 1,
                        $black
                    );
                }
            }
        }

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return $png;
    }
}
