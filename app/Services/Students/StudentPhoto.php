<?php

namespace App\Services\Students;

use App\Model\Student;
use App\Services\Files\Photos;
use Illuminate\Http\UploadedFile;

/**
 * Saves a student's photo in the file store (App\Services\Files). Phone photos are large, so the
 * picture is shrunk to fit 800 x 800 and saved as a JPEG; the classic screens read the same file.
 */
class StudentPhoto
{
    public const MAX_SIDE = 800;

    public function __construct(private Photos $photos) {}

    public function save(Student $student, UploadedFile $file): void
    {
        $this->photos->replace($student, 'image_dir', 'image_url', 'students/image/' . $student->id, $file, 'students');
    }

    public function delete(Student $student): void
    {
        $old = $student->image_dir;
        $student->forceFill(['image_dir' => null, 'image_url' => null])->save();
        $this->photos->delete($old);
    }
}
