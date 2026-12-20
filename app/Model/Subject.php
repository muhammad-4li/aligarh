<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
	protected $casts = [
		'default_attributes' => 'array',
	];

	public function Classe(){
		return $this->belongsTo('App\Model\Classe', 'class_id');
	}

	public function Teacher(){
		return $this->belongsTo('App\Model\Teacher');
	}

	public function scopeExaminable($query){
		$query->where('examinable', 1);
	}

	public function SubjectResultAttribute()
	{
		return $this->hasMany('App\Model\SubjectResultAttribute');
	}

}
