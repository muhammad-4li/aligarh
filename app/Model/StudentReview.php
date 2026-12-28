<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

/** A teacher's ratings of a student for one month (`month` is its first day). */
class StudentReview extends Model
{
    /** What is rated, 1 (poor) to 5 (excellent). Each is a column. */
    public const POINTS = [
        'participation' => 'Participation',
        'homework' => 'Homework',
        'behaviour' => 'Behaviour',
        'effort' => 'Effort',
        'punctuality' => 'Punctuality',
    ];

    public const LOWEST = 1;

    public const HIGHEST = 5;

    protected $fillable = [
        'student_id', 'academic_session_id', 'class_id', 'section_id', 'month',
        'participation', 'homework', 'behaviour', 'effort', 'punctuality', 'comment',
        'created_by', 'updated_by',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /** @return array<string, int> */
    public function ratings(): array
    {
        return array_map(fn ($point) => (int) $this->{$point}, array_combine(array_keys(self::POINTS), array_keys(self::POINTS)));
    }
}
