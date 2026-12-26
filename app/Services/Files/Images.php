<?php

namespace App\Services\Files;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Checks for uploaded pictures and the cleaned copy that is kept. Limits are in config/files.php.
 *
 * Every picture is checked by its content (not its name or the type the browser claims), refused if
 * it is huge in pixels (a small file can open to gigabytes), then decoded and saved again, so EXIF
 * data, scripts or anything else hidden in it never reaches storage.
 */
class Images
{
    /** Validation rules for a picture field, e.g. Images::rules('photo'). */
    public static function rules(string $kind, bool $required = true): array
    {
        $limit = self::limit($kind);

        return [$required ? 'required' : 'nullable', 'file', 'image', 'mimes:' . implode(',', $limit['mimes']), 'max:' . $limit['max_kb']];
    }

    /** @return array<string, string> */
    public static function messages(string $field, string $kind): array
    {
        $limit = self::limit($kind);
        $types = self::typeList($limit['mimes']);

        return [
            "{$field}.image" => "Choose a picture: {$types}.",
            "{$field}.mimes" => "Choose a picture: {$types}.",
            "{$field}.max" => 'The picture must be ' . self::size($limit['max_kb']) . ' or smaller.',
            "{$field}.uploaded" => 'The picture could not be uploaded. It may be larger than ' . self::size($limit['max_kb']) . '.',
        ];
    }

    /** What the upload boxes say and allow, for the front end. */
    public static function limits(): array
    {
        return collect(config('files.limits'))->map(fn (array $limit) => [
            'max_kb' => (int) $limit['max_kb'],
            'types' => array_values(array_unique(array_map(fn ($ext) => $ext === 'jpg' ? 'image/jpeg' : "image/{$ext}", $limit['mimes']))),
        ])->all();
    }

    /** A photo of a person: fits 800 x 800, saved as JPEG. */
    public static function photoJpeg(UploadedFile $file, string $field = 'photo', int $maxSide = 800): string
    {
        self::guardPixels($file, $field);
        try {
            return \App\Support\ResizedJpeg::from($file, $maxSide);
        } catch (\RuntimeException $failure) {
            throw ValidationException::withMessages([$field => $failure->getMessage()]);
        }
    }

    /** The school logo: fits 600 x 600, saved as PNG so a transparent background stays transparent. */
    public static function logoPng(UploadedFile $file, string $field = 'logo', int $maxSide = 600): string
    {
        self::guardPixels($file, $field);
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($image === false) {
            throw ValidationException::withMessages([$field => 'The file is not a picture we can read.']);
        }
        imagepalettetotruecolor($image);
        $scale = min(1, $maxSide / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
        imagedestroy($image);

        ob_start();
        imagepng($canvas, null, 9);
        imagedestroy($canvas);

        return (string) ob_get_clean();
    }

    private static function guardPixels(UploadedFile $file, string $field): void
    {
        $size = @getimagesize($file->getRealPath());
        if ($size === false) {
            throw ValidationException::withMessages([$field => 'The file is not a picture we can read.']);
        }
        if ($size[0] * $size[1] > (int) config('files.max_pixels', 40_000_000)) {
            throw ValidationException::withMessages([$field => 'The picture is too large. Use one under 40 megapixels, e.g. 8000 x 5000.']);
        }
    }

    private static function limit(string $kind): array
    {
        $limit = config("files.limits.{$kind}");
        if (! is_array($limit)) {
            throw new \InvalidArgumentException("No upload limit for {$kind}.");
        }

        return $limit;
    }

    private static function typeList(array $mimes): string
    {
        $names = array_values(array_unique(array_map(fn ($ext) => $ext === 'jpeg' ? 'JPG' : strtoupper($ext === 'webp' ? 'WebP' : $ext), $mimes)));
        $names = array_map(fn ($name) => $name === 'WEBP' ? 'WebP' : $name, $names);
        $last = array_pop($names);

        return $names ? implode(', ', $names) . ' or ' . $last : (string) $last;
    }

    private static function size(int $kb): string
    {
        return $kb >= 1024 && $kb % 1024 === 0 ? ($kb / 1024) . ' MB' : ($kb >= 1024 ? round($kb / 1024, 1) . ' MB' : "{$kb} KB");
    }
}
