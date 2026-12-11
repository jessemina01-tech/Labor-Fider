<?php

namespace App\Support;

use InvalidArgumentException;
use RuntimeException;

/**
 * Turns ANY uploaded picture into a clean 400x400 JPEG.
 *
 * Why re-encode instead of storing the upload as-is?
 *  - safety: the output is always a real JPEG we generated, so a file that only
 *    pretends to be an image (or hides code in its metadata) cannot be stored;
 *  - privacy: EXIF data (GPS location of the phone, device) is dropped;
 *  - size: a 4 MB phone photo becomes ~30-60 KB.
 * Needs the PHP "gd" extension (and optionally "exif" to fix phone rotation).
 */
final class AvatarProcessor
{
    public const SIZE = 400;
    private const MAX_PIXELS = 40_000_000;   // refuse "decompression bombs"

    /** @return string JPEG bytes */
    public static function process(string $path): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException(__('Photo upload is not available: the PHP "gd" extension is not enabled on this server.'));
        }

        $info = @getimagesize($path);
        if ($info === false) {
            throw new InvalidArgumentException(__('The file is not a valid image.'));
        }
        [$width, $height, $type] = $info;
        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            throw new InvalidArgumentException(__('The image dimensions are not supported.'));
        }

        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
        if (! $src) {
            throw new InvalidArgumentException(__('Only JPG, PNG or WebP pictures can be used.'));
        }

        // Phones store the rotation in EXIF instead of rotating the pixels.
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $angle = match ($exif['Orientation'] ?? 1) {
                3 => 180, 6 => -90, 8 => 90, default => 0,
            };
            if ($angle !== 0 && ($rotated = imagerotate($src, $angle, 0))) {
                $src = $rotated;
                [$width, $height] = [imagesx($src), imagesy($src)];
            }
        }

        // Centre square crop, then scale to SIZE x SIZE.
        $side = min($width, $height);
        $x = intdiv($width - $side, 2);
        $y = intdiv($height - $side, 2);

        $dst = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // PNG transparency -> white
        imagecopyresampled($dst, $src, 0, 0, $x, $y, self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagejpeg($dst, null, 85);
        $bytes = (string) ob_get_clean();

        if ($bytes === '') {
            throw new RuntimeException(__('The picture could not be processed.'));
        }

        return $bytes;
    }
}
