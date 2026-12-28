<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\HasLeave;

class Teacher extends Model
{
	use HasLeave;

	public function user()
	{
		// Users point at their staff record with user_type and foreign_id (there is no userable morph; B30).
		return $this->hasOne('App\Model\User', 'foreign_id')->where('user_type', 'teacher');
	}

	public function scopeHaveCellNo($query)
	{
		return $query->where('phone', 'NOT LIKE', '21%')->whereRaw('LENGTH(phone) = 10');
	}

	public function attendances()
	{
		return $this->hasMany(TeacherAttendance::class);
	}

	/** Subjects they are the subject teacher of. */
	public function subjects()
	{
		return $this->hasMany(Subject::class, 'teacher_id');
	}

	/** Sections they are the class teacher of. */
	public function sections()
	{
		return $this->hasMany(Section::class, 'teacher_id');
	}

	/** Their periods on the timetable. */
	public function routines()
	{
		return $this->hasMany(Routine::class, 'teacher_id');
	}
}
