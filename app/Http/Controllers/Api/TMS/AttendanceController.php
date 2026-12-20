<?php

namespace App\Http\Controllers\Api\TMS;

use Validator;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

use App\Model\Student;
use App\Model\StudentAttendance;
use App\Model\Teacher;
use App\Model\TeacherAttendance;
use App\Model\Employee;
use App\Model\EmployeeAttendance;

class AttendanceController extends Controller
{

    Public function Attendance(Request $request){

        Validator::make($request->all(), [
            'type' => ['required', 'in:student,teacher,employee'],
//            'id' => 'required|max:255',
        ])->validate();

        Validator::make($request->all(), [
		    'id' => 'required|integer|exists:'.$request->input('type').'s,id',
        ])->validate();

        switch ($request->input('type')) {
            case 'student':
				return	$this->StudentAttendance($request->input('id'));
                break;
				
			case 'teacher':
				return	$this->TeacherAttendance($request->input('id'));
                break;
				
			case 'employee':
				return	$this->EmployeeAttendance($request->input('id'));
                break;
        }

	}
	
	Public function CacheData(Request $request){

        Validator::make($request->all(), [
            'data' => 'required|array',
        ])->validate();

		// Each item is a JSON string (older app builds) or an object: {"type": "student", "id": 1}.
		// Items that are not readable are skipped instead of failing the whole sync.
		$saved = 0;
		$skipped = 0;
		foreach ($request->input('data') as $key => $value) {
			$value = is_string($value) ? json_decode($value) : (is_array($value) ? (object) $value : null);
			if (! is_object($value) || ! isset($value->type, $value->id) || ! in_array($value->type, ['student', 'teacher', 'employee'], true) || ! is_numeric($value->id)) {
				$skipped++;
				continue;
			}
			$saved++;
			switch ($value->type) {
				case 'student':
					$this->StudentAttendance($value->id);
					break;
					
				case 'teacher':
					$this->TeacherAttendance($value->id);
					break;
					
				case 'employee':
					$this->EmployeeAttendance($value->id);
					break;
			}
		}

        return response()->json(['msg' => 'Sync Successfull', 'saved' => $saved, 'skipped' => $skipped]);

	}

    protected function StudentAttendance($id){
		$student = Student::where('id', $id)->Active()->first();
		if($student){
			StudentAttendance::updateOrCreate(
				[
					'date'		 => Carbon::now()->toDateString(),
					'student_id' => $student->id,
				],
				[
					'status'	=>	1,
					]
				);
				
				if($student->image_dir && Storage::exists($student->image_dir)){
					$image = Storage::get($student->image_dir);
					$type = pathinfo($student->image_dir, PATHINFO_EXTENSION);
				}
			return [
				'data'	=>	$student,
				'time_stamp'	=>	Carbon::now()->toDateTimeString(),
				'image_base64' => isset($image)? 'data:image/' . $type . ';base64,' . base64_encode($image) : '',
			];
		} else {
            return response()->json(['msg' => ['Inactive Student/Data Not Found!']], 422);
		}
	}

    protected function TeacherAttendance($id){
		$teacher = Teacher::where('id', $id)->first();
		if($teacher){
			TeacherAttendance::updateOrCreate(
				[
					'date'		 => Carbon::now()->toDateString(),
					'teacher_id' => $teacher->id,
				],
				[
					'status'	=>	1,
					]
				);
				if($teacher->image_dir && Storage::exists($teacher->image_dir)){
					$image = Storage::get($teacher->image_dir);
					$type = pathinfo($teacher->image_dir, PATHINFO_EXTENSION);
				}
			return [
					'data'	=>	$teacher,
					'time_stamp'	=>	Carbon::now()->toDateTimeString(),
					'image_base64' => isset($image)? 'data:image/' . $type . ';base64,' . base64_encode($image) : '',
				];
		} else {
            return response()->json(['msg' => ['Inactive Teacher/Data Not Found!']], 422);
		}
    }

    protected function EmployeeAttendance($id){
		$employee = Employee::where('id', $id)->first();
		if($employee){
			EmployeeAttendance::updateOrCreate(
				[
					'date'		 => Carbon::now()->toDateString(),
					'employee_id' => $employee->id,
				],
				[
					'status'	=>	1,
				]
			);
			if($employee->image_dir && Storage::exists($employee->image_dir)){
				$image = Storage::get($employee->image_dir);
				$type = pathinfo($employee->image_dir, PATHINFO_EXTENSION);
			}
			return [
					'data'	=>	$employee,
					'time_stamp'	=>	Carbon::now()->toDateTimeString(),
					'image_base64' => isset($image)? 'data:image/' . $type . ';base64,' . base64_encode($image) : '',
				];
		} else {
            return response()->json(['msg' => ['Inactive Employee/Data Not Found!']], 422);
		}
    }

}
