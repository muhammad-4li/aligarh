<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Model\Student;
use App\Model\StudentAttendance;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class StudentController extends Controller
{
    use OwnStudents;

    public function getStudents(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                // Kept for older app builds; only the signed-in guardian's own id is accepted.
                'guardian_id' => 'nullable|integer',
            ],
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422);
        }

        if ($request->filled('guardian_id') && (int) $request->input('guardian_id') !== $this->guardianId($request)) {
            return response()->json(['message' => 'Guardian not found.'], 404);
        }

        $students = Student::with('StdClass:id,name')->where('guardian_id', $this->guardianId($request))->get();
        
        // Dynamically append only the attributes you need
        $students->each->append(['current_month_fee', 'attendance_percentage', 'last_exam_grade']);

        // for flatten the nested relationship
        // $students = $students->map(function ($student) {
        //     $data = $student->toArray();
        //     // Flatten class name
        //     $data['class_name'] = $data['std_class']['name'] ?? null;
        //     // Remove nested StdClass
        //     unset($data['std_class']);
        //     return $data;
        // });

        return response()->json([
            'students' => $students,
        ]);
    }
}
