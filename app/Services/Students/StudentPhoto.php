<?php

namespace App\Services\Students;

use App\Model\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Saves a student's photo in the school's storage. Phone photos are large, so the picture is
 * shrunk to fit 800 x 800 and saved as a JPEG; the classic screens read the same file.
 */
class StudentPhoto
{
    public const MAX_SIDE = 800;

    public function save(Student $student, UploadedFile $file): void
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($image === false) {
            throw new RuntimeException('The file is not a picture we can read.');
        }

        $image = $this->upright($image, $file);
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_SIDE / max($width, $height));

        if ($scale < 1) {
            $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale), IMG_BICUBIC);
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
        $jpeg = (string) ob_get_clean();
        imagedestroy($canvas);

        $this->deleteFile($student);
        $path = 'students/' . $student->id . '.jpg';
        Storage::put($path, $jpeg);

        $student->forceFill(['image_dir' => $path, 'image_url' => 'students/image/' . $student->id])->save();
    }

    public function delete(Student $student): void
    {
        $this->deleteFile($student);
        $student->forceFill(['image_dir' => null, 'image_url' => null])->save();
    }

    private function deleteFile(Student $student): void
    {
        if ($student->image_dir && Storage::exists($student->image_dir)) {
            Storage::delete($student->image_dir);
        }
    }

    /** Turns phone photos the right way up, using the camera's orientation tag. */
    private function upright(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        imagedestroy($image);

        return $rotated;
    }
}
