<?php

namespace App\Http\Controllers\Spa\V1\Performance;

use App\Http\Controllers\Controller;
use App\OpenApi\Spa\StaffOverviewResponse;
use App\OpenApi\Spa\StaffPerformanceReportResponse;
use App\Services\Performance\Period;
use App\Services\Performance\StaffReports;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/** The teacher and employee performance reports (D38). StaffReports is asked for in each method; see StudentReportController. */
class StaffReportController extends Controller
{
    #[OA\Operation\Get(path: '/performance/teachers', operationId: 'teachersPerformance', summary: 'All teachers side by side', tags: ['Performance'])]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffOverviewResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function teachers(StaffReports $reports, Request $request): JsonResponse
    {
        return response()->json(['data' => $reports->overview('teacher', Period::fromRequest($request))]);
    }

    #[OA\Operation\Get(path: '/performance/teachers/{id}', operationId: 'teacherPerformance', summary: "One teacher's performance report", tags: ['Performance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffPerformanceReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No teacher with this id')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function teacher(StaffReports $reports, Request $request, int $id): JsonResponse
    {
        return $this->person($reports, $request, 'teacher', $id);
    }

    #[OA\Operation\Get(path: '/performance/employees', operationId: 'employeesPerformance', summary: 'All employees side by side', tags: ['Performance'])]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffOverviewResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function employees(StaffReports $reports, Request $request): JsonResponse
    {
        return response()->json(['data' => $reports->overview('employee', Period::fromRequest($request))]);
    }

    #[OA\Operation\Get(path: '/performance/employees/{id}', operationId: 'employeePerformance', summary: "One employee's performance report", tags: ['Performance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'from', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'to', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffPerformanceReportResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No employee with this id')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function employee(StaffReports $reports, Request $request, int $id): JsonResponse
    {
        return $this->person($reports, $request, 'employee', $id);
    }

    private function person(StaffReports $reports, Request $request, string $kind, int $id): JsonResponse
    {
        $report = $reports->person($kind, Period::fromRequest($request), $id);
        abort_if($report === null, 404, "This {$kind} was not found.");

        return response()->json(['data' => $report]);
    }
}
