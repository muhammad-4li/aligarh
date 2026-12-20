<?php

namespace App\Http\Controllers\Spa\V1\Attendance;

use App\Model\Teacher;
use App\Model\TeacherAttendance;
use App\OpenApi\Spa\AttendanceReportResponse;
use App\OpenApi\Spa\AttendanceSaveInput;
use App\OpenApi\Spa\AttendanceSheetResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/** Every teacher, on any day of the session (weekends included, as before). */
class TeacherAttendanceController extends AttendanceController
{
    protected function recordModel(): string { return TeacherAttendance::class; }

    protected function personKey(): string { return 'teacher_id'; }

    protected function notification(): string { return 'teacher_attendance'; }

    protected function roster(Request $request, string $date, ?string $until = null): Builder
    {
        return Teacher::withLeaveOn($date)->orderBy('name')->select('id', 'name', 'subject', 'email', 'phone', 'image_dir');
    }

    protected function detail(Model $person): ?string { return $person->subject ?: null; }

    protected function photoUrl(Model $person): ?string { return $person->image_dir ? url("spa-api/v1/teachers/{$person->id}/photo") : null; }

    protected function contact(Model $person): array { return [$person->name, $person->email, $person->phone]; }

    #[OA\Operation\Get(path: '/attendance/teachers', operationId: 'teacherAttendanceSheet', summary: 'Teachers\' attendance for one day', tags: ['Attendance'])]
    #[OA\Parameter\Query(name: 'date', required: true, schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AttendanceSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function sheet(Request $request): JsonResponse { return parent::sheet($request); }

    #[OA\Operation\Put(path: '/attendance/teachers', operationId: 'saveTeacherAttendance', summary: 'Teachers\' attendance for one day', description: 'A status of null removes the mark.', tags: ['Attendance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(AttendanceSaveInput::class))]
    #[OA\Response(response: 200, description: 'Saved; the day as it now stands', content: new OA\Schema\Ref(AttendanceSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function save(Request $request): JsonResponse { return parent::save($request); }

    #[OA\Operation\Get(path: '/attendance/teachers/report', operationId: 'teacherAttendanceReport', summary: 'Teachers\' attendance for a month', tags: ['Attendance'])]
    #[OA\Parameter\Query(name: 'month', required: true, schema: new OA\Schema(type: 'string', example: '2025-10'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AttendanceReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function report(Request $request): JsonResponse { return parent::report($request); }
}
