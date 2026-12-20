<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;

/** Turns an uploaded photo into a JPEG that fits a square, the right way up. */
class ResizedJpeg
{
    public static function from(UploadedFile $file, int $maxSide = 800): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($image === false) {
            throw new RuntimeException('The file is not a picture we can read.');
        }

        if (function_exists('exif_read_data') && in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            $angle = match ((int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1)) {
                3 => 180, 6 => -90, 8 => 90, default => 0,
            };
            if ($angle !== 0) {
                $rotated = imagerotate($image, $angle, 0);
                imagedestroy($image);
                $image = $rotated;
            }
        }

        $scale = min(1, $maxSide / max(imagesx($image), imagesy($image)));
        if ($scale < 1) {
            $resized = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale), IMG_BICUBIC);
            imagedestroy($image);
            $image = $resized;
        }

        // Transparent PNGs get a white background instead of black.
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imagedestroy($image);

        ob_start();
        imagejpeg($canvas, null, 85);
        imagedestroy($canvas);

        return (string) ob_get_clean();
    }
}
