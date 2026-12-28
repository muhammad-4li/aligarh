<?php

namespace App\Model;

use App\Model\Classe;
use App\Model\Section;
use App\Model\Teacher;
use App\Model\AcademicSession;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'title',
        'class_id',
        'section_id',
        'subject_id',
        'academic_session_id',
        'date',
        'teacher_id',
        'total_marks',
    ];

    protected $casts = [
        'total_marks' => 'float',
    ];

    // Automatically generate UUID on creating
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            $model->academic_session_id = auth()->user()->academic_session;
        });

        // Subjects belong to a class: a quiz moved to another class (the classic form can) loses its old subject.
        static::updating(function ($model) {
            if ($model->isDirty('class_id') && ! $model->isDirty('subject_id')) {
                $model->subject_id = null;
            }
        });
    }


    public function class()
    {
        return $this->belongsTo(Classe::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function session()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function scopeSelfSession($query)
    {
        return $query->where('academic_session_id', auth()->user()->academic_session);
    }

    public function quizResults()
    {
        return $this->hasMany(QuizResult::class);
    }
}
