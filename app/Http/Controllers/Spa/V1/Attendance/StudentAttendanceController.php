<?php

namespace App\Http\Controllers\Spa\V1\Attendance;

use App\Model\Student;
use App\Model\StudentAttendance;
use App\OpenApi\Spa\AttendanceReportResponse;
use App\OpenApi\Spa\AttendanceSaveInput;
use App\OpenApi\Spa\AttendanceSheetResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Spec as OA;

/** Students: by class (and optionally section) in the user's academic session. */
class StudentAttendanceController extends AttendanceController
{
    protected function recordModel(): string { return StudentAttendance::class; }

    protected function personKey(): string { return 'student_id'; }

    protected function notification(): string { return 'student_attendance'; }

    protected function closedOnWeekends(): bool { return true; }

    protected function rosterRules(): array
    {
        return [
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('class_id', request()->integer('class_id'))],
        ];
    }

    protected function roster(Request $request, string $date, ?string $until = null): Builder
    {
        return Student::withLeaveOn($date)
            ->join('academic_session_history as history', 'students.id', '=', 'history.student_id')
            ->where('history.academic_session_id', $request->user()->academic_session)
            ->where('history.class_id', $request->integer('class_id'))
            ->when($request->filled('section_id'), fn ($query) => $query->where('students.section_id', $request->integer('section_id')))
            ->where('students.date_of_enrolled', '<=', $until ?? $date)
            ->where(fn ($query) => $query->where('students.active', 1)->orWhere('students.date_of_leaving', '>=', $date))
            ->with('Guardian:id,name,email,phone')
            ->select('students.id', 'students.name', 'students.gr_no', 'students.image_dir', 'students.guardian_id')
            ->orderBy('students.name');
    }

    protected function detail(Model $person): ?string { return $person->gr_no ?: null; }

    protected function photoUrl(Model $person): ?string
    {
        return $person->image_dir ? url("spa-api/v1/students/{$person->id}/photo") : null;
    }

    protected function contact(Model $person): array
    {
        return [$person->name, $person->Guardian?->email, $person->Guardian?->phone];
    }

    #[OA\Operation\Get(path: '/attendance/students', operationId: 'studentAttendanceSheet', summary: "A class's attendance for one day", tags: ['Attendance'])]
    #[OA\Parameter\Query(name: 'date', required: true, schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'class_id', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'section_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AttendanceSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function sheet(Request $request): JsonResponse { return parent::sheet($request); }

    #[OA\Operation\Put(path: '/attendance/students', operationId: 'saveStudentAttendance', summary: "Save a class's attendance for one day", description: 'A status of null removes the mark.', tags: ['Attendance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(AttendanceSaveInput::class))]
    #[OA\Response(response: 200, description: 'Saved; the day as it now stands', content: new OA\Schema\Ref(AttendanceSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function save(Request $request): JsonResponse { return parent::save($request); }

    #[OA\Operation\Get(path: '/attendance/students/report', operationId: 'studentAttendanceReport', summary: "A class's attendance for a month", tags: ['Attendance'])]
    #[OA\Parameter\Query(name: 'month', required: true, schema: new OA\Schema(type: 'string', example: '2025-10'))]
    #[OA\Parameter\Query(name: 'class_id', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'section_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AttendanceReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function report(Request $request): JsonResponse { return parent::report($request); }
}
