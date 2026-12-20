<?php

namespace App\Services\Students;

use App\Model\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Support\ResizedJpeg;

/**
 * Saves a student's photo in the school's storage. Phone photos are large, so the picture is
 * shrunk to fit 800 x 800 and saved as a JPEG; the classic screens read the same file.
 */
class StudentPhoto
{
    public const MAX_SIDE = 800;

    public function save(Student $student, UploadedFile $file): void
    {
        $jpeg = ResizedJpeg::from($file, self::MAX_SIDE);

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
}
