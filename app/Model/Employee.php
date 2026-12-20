<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\HasLeave;

class Employee extends Model
{
	use HasLeave;


	public function user()
	{
		// Users point at their staff record with user_type and foreign_id (there is no userable morph; B30).
		return $this->hasOne('App\Model\User', 'foreign_id')->where('user_type', 'employee');
	}

	public function scopeHaveCellNo($query)
	{
		return $query->where('phone', 'NOT LIKE', '21%')->whereRaw('LENGTH(phone) = 10');
	}

	public function scopeNotDeveloper($query)
	{
		return $query->whereKeyNot(1);
	}

	public function attendances()
	{
		return $this->hasMany(EmployeeAttendance::class);
	}
}
