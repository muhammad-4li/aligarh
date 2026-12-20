<?php

namespace App\Http\Controllers\Spa\V1\Attendance;

use App\Model\Employee;
use App\Model\EmployeeAttendance;
use App\OpenApi\Spa\AttendanceReportResponse;
use App\OpenApi\Spa\AttendanceSaveInput;
use App\OpenApi\Spa\AttendanceSheetResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/** Every employee, on any day of the session (weekends included, as before). */
class EmployeeAttendanceController extends AttendanceController
{
    protected function recordModel(): string { return EmployeeAttendance::class; }

    protected function personKey(): string { return 'employee_id'; }

    protected function notification(): string { return 'employee_attendance'; }

    protected function roster(Request $request, string $date, ?string $until = null): Builder
    {
        return Employee::withLeaveOn($date)->notDeveloper()->orderBy('name')->select('id', 'name', 'role', 'email', 'phone', 'img_dir');
    }

    protected function detail(Model $person): ?string { return $person->role ?: null; }

    protected function photoUrl(Model $person): ?string { return $person->img_dir ? url("spa-api/v1/employees/{$person->id}/photo") : null; }

    protected function contact(Model $person): array { return [$person->name, $person->email, $person->phone]; }

    #[OA\Operation\Get(path: '/attendance/employees', operationId: 'employeeAttendanceSheet', summary: 'Employees\' attendance for one day', tags: ['Attendance'])]
    #[OA\Parameter\Query(name: 'date', required: true, schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AttendanceSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function sheet(Request $request): JsonResponse { return parent::sheet($request); }

    #[OA\Operation\Put(path: '/attendance/employees', operationId: 'saveEmployeeAttendance', summary: 'Employees\' attendance for one day', description: 'A status of null removes the mark.', tags: ['Attendance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(AttendanceSaveInput::class))]
    #[OA\Response(response: 200, description: 'Saved; the day as it now stands', content: new OA\Schema\Ref(AttendanceSheetResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function save(Request $request): JsonResponse { return parent::save($request); }

    #[OA\Operation\Get(path: '/attendance/employees/report', operationId: 'employeeAttendanceReport', summary: 'Employees\' attendance for a month', tags: ['Attendance'])]
    #[OA\Parameter\Query(name: 'month', required: true, schema: new OA\Schema(type: 'string', example: '2025-10'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AttendanceReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function report(Request $request): JsonResponse { return parent::report($request); }
}
