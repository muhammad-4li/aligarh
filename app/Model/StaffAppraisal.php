<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

/** A dated appraisal of a teacher or an employee, with a rating from 1 (poor) to 5 (excellent) on each point. */
class StaffAppraisal extends Model
{
    /** What is rated, by the kind of staff. */
    public const POINTS = [
        'teacher' => [
            'teaching' => 'Teaching',
            'class_control' => 'Class control',
            'planning' => 'Planning',
            'teamwork' => 'Teamwork',
            'punctuality' => 'Punctuality',
        ],
        'employee' => [
            'quality' => 'Quality of work',
            'responsibility' => 'Responsibility',
            'teamwork' => 'Teamwork',
            'conduct' => 'Conduct',
            'punctuality' => 'Punctuality',
        ],
    ];

    public const LOWEST = 1;

    public const HIGHEST = 5;

    protected $fillable = ['person_type', 'person_id', 'academic_session_id', 'date', 'ratings', 'comment', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['ratings' => 'array', 'person_id' => 'integer'];
    }

    public function person()
    {
        return $this->morphTo();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The average over the points, 1 to 5. */
    public function average(): float
    {
        return array_sum($this->ratings) / max(1, count($this->ratings));
    }

    /** True when the user is the person appraised. */
    public static function isAbout(User $user, string $kind, int $personId): bool
    {
        return $user->user_type === $kind && (int) $user->foreign_id === $personId;
    }
}
